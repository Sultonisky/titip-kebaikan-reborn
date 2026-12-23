<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lpya\StoreLpyaManualRequest;
use App\Http\Requests\Lpya\UpdateLpyaStudentRequest;
use App\Http\Requests\Lpya\UpdateLpyaStudentStatusRequest;
use App\Http\Resources\Lpya\LpyaStudentResource;
use App\Models\LpyaReportCard;
use App\Models\LpyaStudent;
use App\Services\Lpya\LpyaSawCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class LpyaController extends Controller
{
    public function __construct(
        private readonly LpyaSawCalculator $calculator,
    ) {}

    public function students(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('lpya.students.view');

        $status = $request->string('status')->toString();
        $search = trim($request->string('search')->toString());
        $sortBy = $request->string('sort_by')->toString();
        $sortDirection = $request->string('sort_direction')->toString() === 'desc' ? 'desc' : 'asc';

        $query = LpyaStudent::query()
            ->with(['reportCards' => fn ($query) => $query->orderByDesc('academic_year')->orderByDesc('semester')])
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('nis', "%{$search}%")
                        ->orWhereLike('school_name', "%{$search}%");
                });
            });

        match ($sortBy) {
            'name' => $query->orderBy('name', $sortDirection),
            'nis' => $query->orderBy('nis', $sortDirection),
            'jenjang' => $query->orderBy('jenjang', $sortDirection),
            'school_name' => $query->orderBy('school_name', $sortDirection),
            'academic_year' => $query->orderBy('academic_year', $sortDirection),
            'is_active' => $query->orderBy('is_active', $sortDirection),
            default => $query->orderBy('id', $sortDirection),
        };

        return LpyaStudentResource::collection($query->paginate($request->integer('per_page', 15)));
    }

    public function student(LpyaStudent $student): LpyaStudentResource
    {
        Gate::authorize('lpya.students.view');

        return new LpyaStudentResource(
            $student->load(['reportCards' => fn ($query) => $query->orderByDesc('academic_year')->orderByDesc('semester')]),
        );
    }

    public function updateStudent(UpdateLpyaStudentRequest $request, LpyaStudent $student): LpyaStudentResource
    {
        Gate::authorize('lpya.students.update');
        $validated = $request->validated();
        $max = LpyaStudent::maxKelas($validated['jenjang']);

        if ((int) $validated['kelas'] > $max) {
            throw ValidationException::withMessages([
                'kelas' => "Kelas untuk {$validated['jenjang']} maksimal {$max}.",
            ]);
        }

        $student->update($validated);

        return new LpyaStudentResource($student->load('reportCards'));
    }

    public function updateStudentStatus(
        UpdateLpyaStudentStatusRequest $request,
        LpyaStudent $student,
    ): LpyaStudentResource {
        Gate::authorize('lpya.students.update_status');
        $student->update(['is_active' => $request->boolean('is_active')]);

        return new LpyaStudentResource($student);
    }

    public function manual(StoreLpyaManualRequest $request): JsonResponse
    {
        Gate::authorize('lpya.saw.create');
        $validated = $request->validated();
        $errors = [];
        $seen = [];

        foreach ($validated['rows'] as $index => $row) {
            $max = LpyaStudent::maxKelas($row['jenjang']);
            if ((int) $row['kelas'] > $max) {
                $errors["rows.{$index}.kelas"] = "Kelas untuk {$row['jenjang']} maksimal {$max}.";
            }

            $key = mb_strtolower(trim($row['name']));
            if (isset($seen[$key])) {
                $errors["rows.{$index}.name"] = "Nama \"{$row['name']}\" muncul lebih dari sekali.";
            }
            $seen[$key] = true;

            $exists = LpyaStudent::query()
                ->where('academic_year', $validated['academic_year'])
                ->whereRaw('LOWER(name) = ?', [$key])
                ->exists();
            if ($exists) {
                $errors["rows.{$index}.name"] = "Nama \"{$row['name']}\" sudah ada pada tahun ajaran {$validated['academic_year']}.";
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($validated): void {
            foreach ($validated['rows'] as $row) {
                $student = LpyaStudent::create([
                    'name' => trim($row['name']),
                    'gender' => $row['gender'],
                    'nis' => $row['nis'] ?: null,
                    'jenjang' => $row['jenjang'],
                    'kelas' => (int) $row['kelas'],
                    'school_name' => $row['school_name'] ?: null,
                    'academic_year' => $validated['academic_year'],
                    'is_active' => true,
                ]);

                $student->reportCards()->create([
                    'semester' => (int) $validated['semester'],
                    'academic_year' => $validated['academic_year'],
                    'avg_score' => (float) $row['avg_score'],
                    'ekskul_count' => (int) $row['ekskul_count'],
                    'attendance_count' => (int) $row['attendance_count'],
                    'parent_income' => (int) $row['parent_income'],
                    'final_score' => 0,
                    'notes' => $row['notes'] ?? 'Input manual SAW.',
                ]);
            }
        });

        $count = $this->calculator->recalculatePeriod(
            $validated['academic_year'],
            (int) $validated['semester'],
        );

        return response()->json(['ok' => true, 'count' => $count]);
    }

    public function saw(Request $request): JsonResponse
    {
        Gate::authorize('lpya.saw.view');

        $academicYear = trim($request->string('academic_year')->toString());
        $semester = (int) $request->integer('semester');

        $cards = LpyaReportCard::with('student')
            ->when($academicYear !== '', fn ($query) => $query->where('academic_year', $academicYear))
            ->when($semester !== 0, fn ($query) => $query->where('semester', $semester))
            ->whereNotNull('avg_score')
            ->whereNotNull('ekskul_count')
            ->whereNotNull('attendance_count')
            ->whereNotNull('parent_income')
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->get();

        $items = $cards->map(fn (LpyaReportCard $card) => [
            'id' => $card->id,
            'student_id' => $card->student_id,
            'name' => $card->student->name,
            'jenjang' => $card->student->jenjang,
            'kelas' => $card->student->kelas,
            'avg_score' => (float) $card->avg_score,
            'ekskul_count' => (int) $card->ekskul_count,
            'attendance_count' => (int) $card->attendance_count,
            'parent_income' => (int) $card->parent_income,
        ])->all();

        $result = $this->calculator->evaluate($items);

        return response()->json([
            'weights' => $this->calculator::WEIGHTS,
            'extrema' => $result['extrema'],
            'rows' => $result['rows'],
        ]);
    }

    public function recalculate(Request $request): JsonResponse
    {
        Gate::authorize('lpya.saw.update');

        $academicYear = trim($request->string('academic_year')->toString());
        $semester = (int) $request->integer('semester');
        $count = 0;

        $periods = LpyaReportCard::query()
            ->when($academicYear !== '', fn ($query) => $query->where('academic_year', $academicYear))
            ->when($semester !== 0, fn ($query) => $query->where('semester', $semester))
            ->select('academic_year', 'semester')
            ->distinct()
            ->get();

        foreach ($periods as $period) {
            $count += $this->calculator->recalculatePeriod(
                $period->academic_year,
                (int) $period->semester,
            );
        }

        return response()->json(['ok' => true, 'count' => $count]);
    }
}

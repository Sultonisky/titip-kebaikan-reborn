<?php

namespace App\Services\Lpya;

use App\Models\LpyaReportCard;
use Illuminate\Support\Facades\DB;

class LpyaSawCalculator
{
    public const WEIGHTS = [
        'c1' => 0.35,
        'c2' => 0.15,
        'c3' => 0.15,
        'c4' => 0.25,
        'c5' => 0.10,
    ];

    public function scoreC1(float $avgScore): int
    {
        if ($avgScore <= 60) {
            return 1;
        }
        if ($avgScore < 71) {
            return 2;
        }
        if ($avgScore < 81) {
            return 3;
        }
        if ($avgScore <= 90) {
            return 4;
        }

        return 5;
    }

    public function scoreC2(int $count): int
    {
        if ($count <= 0) {
            return 1;
        }
        if ($count === 1) {
            return 2;
        }
        if ($count === 2) {
            return 3;
        }

        return 4;
    }

    public function scoreC3(int $count): int
    {
        if ($count <= 4) {
            return 1;
        }
        if ($count <= 8) {
            return 2;
        }
        if ($count <= 12) {
            return 3;
        }

        return 4;
    }

    public function scoreC4(int $income): int
    {
        if ($income < 500000) {
            return 1;
        }
        if ($income < 1500000) {
            return 2;
        }
        if ($income < 2500000) {
            return 3;
        }
        if ($income < 3500000) {
            return 4;
        }

        return 5;
    }

    public function scoreC5(string $jenjang): int
    {
        return match (strtoupper(trim($jenjang))) {
            'SMP' => 2,
            'SMA' => 3,
            default => 1,
        };
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    public function evaluate(array $items): array
    {
        if ($items === []) {
            return [
                'extrema' => ['max_c1' => 5, 'max_c2' => 4, 'max_c3' => 4, 'min_c4' => 1, 'max_c5' => 3],
                'rows' => [],
            ];
        }

        $scored = [];
        foreach ($items as $item) {
            $scored[] = array_merge($item, [
                'c1' => $this->scoreC1((float) $item['avg_score']),
                'c2' => $this->scoreC2((int) $item['ekskul_count']),
                'c3' => $this->scoreC3((int) $item['attendance_count']),
                'c4' => $this->scoreC4((int) $item['parent_income']),
                'c5' => $this->scoreC5((string) $item['jenjang']),
            ]);
        }

        $extrema = [
            'max_c1' => max(array_column($scored, 'c1')),
            'max_c2' => max(array_column($scored, 'c2')),
            'max_c3' => max(array_column($scored, 'c3')),
            'min_c4' => min(array_column($scored, 'c4')),
            'max_c5' => max(array_column($scored, 'c5')),
        ];

        $rows = [];
        foreach ($scored as $row) {
            $n1 = $extrema['max_c1'] > 0 ? $row['c1'] / $extrema['max_c1'] : 0.0;
            $n2 = $extrema['max_c2'] > 0 ? $row['c2'] / $extrema['max_c2'] : 0.0;
            $n3 = $extrema['max_c3'] > 0 ? $row['c3'] / $extrema['max_c3'] : 0.0;
            $n4 = $row['c4'] > 0 ? $extrema['min_c4'] / $row['c4'] : 0.0;
            $n5 = $extrema['max_c5'] > 0 ? $row['c5'] / $extrema['max_c5'] : 0.0;

            $w = ($n1 * self::WEIGHTS['c1'])
                + ($n2 * self::WEIGHTS['c2'])
                + ($n3 * self::WEIGHTS['c3'])
                + ($n4 * self::WEIGHTS['c4'])
                + ($n5 * self::WEIGHTS['c5']);

            $rows[] = array_merge($row, [
                'n_c1' => round($n1, 4), 'n_c2' => round($n2, 4),
                'n_c3' => round($n3, 4), 'n_c4' => round($n4, 4), 'n_c5' => round($n5, 4),
                'p_c1' => round($n1 * self::WEIGHTS['c1'], 4),
                'p_c2' => round($n2 * self::WEIGHTS['c2'], 4),
                'p_c3' => round($n3 * self::WEIGHTS['c3'], 4),
                'p_c4' => round($n4 * self::WEIGHTS['c4'], 4),
                'p_c5' => round($n5 * self::WEIGHTS['c5'], 4),
                'w' => round($w, 4),
                'final_score' => round($w * 100, 2),
            ]);
        }

        usort($rows, fn (array $a, array $b) => $b['final_score'] <=> $a['final_score']);
        foreach ($rows as $index => &$row) {
            $row['ranking'] = $index + 1;
        }
        unset($row);

        return ['extrema' => $extrema, 'rows' => $rows];
    }

    public function recalculatePeriod(string $academicYear, int $semester): int
    {
        $cards = LpyaReportCard::with('student')
            ->where('academic_year', $academicYear)
            ->where('semester', $semester)
            ->whereNotNull('avg_score')
            ->whereNotNull('ekskul_count')
            ->whereNotNull('attendance_count')
            ->whereNotNull('parent_income')
            ->whereHas('student', fn ($query) => $query->where('is_active', true))
            ->get();

        if ($cards->isEmpty()) {
            return 0;
        }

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

        $scores = [];
        foreach ($this->evaluate($items)['rows'] as $row) {
            $scores[$row['id']] = $row['final_score'];
        }

        DB::transaction(function () use ($cards, $scores): void {
            foreach ($cards as $card) {
                if (isset($scores[$card->id])) {
                    $card->update(['final_score' => $scores[$card->id]]);
                }
            }
        });

        return count($scores);
    }
}

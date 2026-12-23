<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LpyaReportCard;
use App\Models\LpyaStudent;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LpyaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::SUPER_ADMIN->value]);

        return $user;
    }

    private function adminWithPermission(string $permission): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::ADMIN->value]);
        $user->givePermissionTo($permission);

        return $user;
    }

    public function test_manual_input_creates_students_and_calculates_saw(): void
    {
        Sanctum::actingAs($this->adminWithPermission('lpya.saw.create'));

        $this->postJson('/api/v1/operator/lpya/saw/manual', [
            'academic_year' => '2026/2027',
            'semester' => 1,
            'rows' => [
                [
                    'name' => 'Sample Murid Satu',
                    'gender' => 'L',
                    'jenjang' => 'SMA',
                    'kelas' => 1,
                    'school_name' => 'Sample School',
                    'nis' => 'TST-001',
                    'avg_score' => 90,
                    'ekskul_count' => 3,
                    'attendance_count' => 15,
                    'parent_income' => 1000000,
                ],
                [
                    'name' => 'Sample Murid Dua',
                    'gender' => 'P',
                    'jenjang' => 'SD',
                    'kelas' => 6,
                    'school_name' => 'Sample School',
                    'nis' => 'TST-002',
                    'avg_score' => 70,
                    'ekskul_count' => 1,
                    'attendance_count' => 6,
                    'parent_income' => 3000000,
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('count', 2);

        $this->assertDatabaseCount('lpya_students', 2);
        $this->assertDatabaseCount('lpya_report_cards', 2);
        $this->assertGreaterThan(
            0,
            (float) LpyaReportCard::query()->min('final_score'),
        );
    }

    public function test_student_status_permission_is_separate_from_update_permission(): void
    {
        $student = LpyaStudent::create([
            'name' => 'Sample Murid',
            'gender' => 'L',
            'nis' => 'TST-003',
            'jenjang' => 'SMP',
            'kelas' => 2,
            'school_name' => 'Sample School',
            'academic_year' => '2026/2027',
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->adminWithPermission('lpya.students.update'));
        $this->patchJson('/api/v1/operator/lpya/students/'.$student->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();

        Sanctum::actingAs($this->adminWithPermission('lpya.students.update_status'));
        $this->patchJson('/api/v1/operator/lpya/students/'.$student->id.'/status', [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }
}

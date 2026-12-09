<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CertificationCoachAssignment;
use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;
use Illuminate\Database\Seeder;

final class EnrollmentNoteSeeder extends Seeder
{
    public function run(): void
    {
        $assignmentsByCertification = CertificationCoachAssignment::query()
            ->get()
            ->groupBy('certification_id');

        $coachIds = $assignmentsByCertification
            ->flatten()
            ->pluck('user_id')
            ->unique();

        $coaches = User::query()
            ->whereIn('id', $coachIds)
            ->get()
            ->keyBy('id');

        $enrollments = Enrollment::query()
            ->with('certification')
            ->get();

        foreach ($enrollments as $enrollment) {
            $assignments = $assignmentsByCertification->get(
                $enrollment->certification_id,
                collect()
            );

            foreach ($assignments as $assignment) {
                $coach = $coaches->get($assignment->user_id);

                if ($coach === null) {
                    continue;
                }

                EnrollmentNote::query()->firstOrCreate(
                    [
                        'enrollment_id' => $enrollment->id,
                        'author_id' => $coach->id,
                    ],
                    [
                        'body' => '学習の進捗を確認しました。現在の理解度を踏まえて、次回までの学習内容を共有しました。',
                    ],
                );
            }
        }

        $this->seedAdminNote();
    }

    private function seedAdminNote(): void
    {
        $admin = User::query()
            ->where('email', 'admin@certify-lms.test')
            ->first();

        $student = User::query()
            ->where('email', 'student@certify-lms.test')
            ->first();

        if ($admin === null || $student === null) {
            return;
        }

        $enrollment = Enrollment::query()
            ->where('user_id', $student->id)
            ->orderBy('created_at')
            ->first();

        if ($enrollment === null) {
            return;
        }

        EnrollmentNote::query()->firstOrCreate(
            [
                'enrollment_id' => $enrollment->id,
                'author_id' => $admin->id,
            ],
            [
                'body' => '管理者による受講状況の確認メモです。',
            ],
        );
    }
}

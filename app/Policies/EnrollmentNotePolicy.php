<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\Models\User;

/**
 * 受講生メモに対する認可ポリシー。
 *
 * - viewAny: admin / coach
 * - view: admin / 当該資格の担当コーチ
 * - create: admin / 当該資格の担当コーチ
 * - update / delete: admin / 当該資格の担当コーチかつ投稿者本人
 *
 * coach の判定は enrollment.certification.coaches リレーションで行う。
 */
class EnrollmentNotePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::Admin,
            UserRole::Coach,
        ], true);
    }

    public function view(User $user, EnrollmentNote $enrollmentNote): bool
    {
        return $user->role === UserRole::Admin
            || (
                $user->role === UserRole::Coach
                && $this->isAssignedCoach($enrollmentNote, $user)
            );
    }

    public function create(User $user, Enrollment $enrollment): bool
    {
        return $user->role === UserRole::Admin
            || (
                $user->role === UserRole::Coach
                && $this->isAssignedCoachForEnrollment($enrollment, $user)
            );
    }

    public function update(User $user, EnrollmentNote $enrollmentNote): bool
    {
        return $user->role === UserRole::Admin
            || (
                $user->role === UserRole::Coach
                && $enrollmentNote->author_id === $user->id
                && $this->isAssignedCoach($enrollmentNote, $user)
            );
    }

    public function delete(User $user, EnrollmentNote $enrollmentNote): bool
    {
        return $this->update($user, $enrollmentNote);
    }

    private function isAssignedCoach(
        EnrollmentNote $enrollmentNote,
        User $coach,
    ): bool {
        $enrollmentNote->loadMissing('enrollment.certification.coaches');

        return $enrollmentNote->enrollment
            ?->certification
            ?->coaches
            ->contains('id', $coach->id) ?? false;
    }

    private function isAssignedCoachForEnrollment(
        Enrollment $enrollment,
        User $coach,
    ): bool {
        $enrollment->loadMissing('certification.coaches');

        return $enrollment->certification
            ?->coaches
            ->contains('id', $coach->id) ?? false;
    }
}

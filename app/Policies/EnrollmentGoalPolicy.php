<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\Models\User;

/**
 * 個人学習目標に対する認可ポリシー。
 *
 * - viewAny: admin / coach / student は一覧取得可能
 * - view: 受講生本人 / 当該資格の担当コーチ / admin
 * - create: 受講生本人のみ
 * - update / delete: 受講生本人のみ
 *
 * coach の判定は enrollment.certification.coaches リレーションで行う。
 */
class EnrollmentGoalPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [
            UserRole::Admin,
            UserRole::Coach,
            UserRole::Student,
        ], true);
    }

    public function view(User $user, EnrollmentGoal $enrollmentGoal): bool
    {
        return match ($user->role) {
            UserRole::Admin => true,
            UserRole::Student => $this->isOwner($enrollmentGoal, $user),
            UserRole::Coach => $this->isAssignedCoach($enrollmentGoal, $user),
        };
    }

    public function create(User $user, Enrollment $enrollment): bool
    {
        return $user->role === UserRole::Student
            && $enrollment->user_id === $user->id;
    }

    public function update(User $user, EnrollmentGoal $enrollmentGoal): bool
    {
        return $user->role === UserRole::Student
            && $this->isOwner($enrollmentGoal, $user);
    }

    public function delete(User $user, EnrollmentGoal $enrollmentGoal): bool
    {
        return $user->role === UserRole::Student
            && $this->isOwner($enrollmentGoal, $user);
    }

    public function markAchieved(User $user, EnrollmentGoal $enrollmentGoal): bool
    {
        return $this->update($user, $enrollmentGoal);
    }

    public function unmarkAchieved(User $user, EnrollmentGoal $enrollmentGoal): bool
    {
        return $this->update($user, $enrollmentGoal);
    }

    private function isOwner(EnrollmentGoal $enrollmentGoal, User $user): bool
    {
        $enrollmentGoal->loadMissing('enrollment');

        return $enrollmentGoal->enrollment?->user_id === $user->id;
    }

    private function isAssignedCoach(
        EnrollmentGoal $enrollmentGoal,
        User $coach,
    ): bool {
        $enrollmentGoal->loadMissing('enrollment.certification.coaches');

        return $enrollmentGoal->enrollment
            ?->certification
            ?->coaches
            ->contains('id', $coach->id) ?? false;
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\EnrollmentGoal\StoreRequest;
use App\Http\Requests\EnrollmentGoal\UpdateAchievementRequest;
use App\Http\Requests\EnrollmentGoal\UpdateRequest;
use App\Models\Enrollment;
use App\Models\EnrollmentGoal;
use App\UseCases\EnrollmentGoal\DestroyAction;
use App\UseCases\EnrollmentGoal\MarkAchievedAction;
use App\UseCases\EnrollmentGoal\StoreAction;
use App\UseCases\EnrollmentGoal\UnmarkAchievedAction;
use App\UseCases\EnrollmentGoal\UpdateAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * 個人学習目標の管理 Controller。
 *
 * - 受講生本人による目標の登録・編集・削除
 * - 受講生本人による達成・未達成の切り替え
 * - 編集画面の表示
 *
 * 認可は FormRequest および Policy に委譲する。
 */
class EnrollmentGoalController extends Controller
{
    public function store(
        Enrollment $enrollment,
        StoreRequest $request,
        StoreAction $action,
    ): RedirectResponse {
        $action($enrollment, $request->validated());

        return redirect()
            ->route('enrollments.show', $enrollment)
            ->with('success', '学習目標を登録しました。');
    }

    public function edit(EnrollmentGoal $enrollmentGoal): View
    {
        $this->authorize('update', $enrollmentGoal);

        return view('enrollment-goal.edit', [
            'goal' => $enrollmentGoal,
        ]);
    }

    public function update(
        EnrollmentGoal $enrollmentGoal,
        UpdateRequest $request,
        UpdateAction $action,
    ): RedirectResponse {
        $action($enrollmentGoal, $request->validated());

        return redirect()
            ->route('enrollments.show', $enrollmentGoal->enrollment)
            ->with('success', '学習目標を更新しました。');
    }

    public function destroy(
        EnrollmentGoal $enrollmentGoal,
        DestroyAction $action,
    ): RedirectResponse {
        $this->authorize('delete', $enrollmentGoal);

        $enrollment = $enrollmentGoal->enrollment;

        $action($enrollmentGoal);

        return redirect()
            ->route('enrollments.show', $enrollment)
            ->with('success', '学習目標を削除しました。');
    }

    public function markAchieved(
        EnrollmentGoal $enrollmentGoal,
        UpdateAchievementRequest $request,
        MarkAchievedAction $action,
    ): RedirectResponse {
        $action($enrollmentGoal);

        return redirect()
            ->route('enrollments.show', $enrollmentGoal->enrollment)
            ->with('success', '学習目標を達成済みにしました。');
    }

    public function unmarkAchieved(
        EnrollmentGoal $enrollmentGoal,
        UpdateAchievementRequest $request,
        UnmarkAchievedAction $action,
    ): RedirectResponse {
        $action($enrollmentGoal);

        return redirect()
            ->route('enrollments.show', $enrollmentGoal->enrollment)
            ->with('success', '学習目標を未達成に戻しました。');
    }
}
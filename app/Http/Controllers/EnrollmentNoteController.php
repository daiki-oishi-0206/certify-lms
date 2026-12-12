<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\EnrollmentNote\StoreRequest;
use App\Http\Requests\EnrollmentNote\UpdateRequest;
use App\Models\Enrollment;
use App\Models\EnrollmentNote;
use App\UseCases\EnrollmentNote\DeleteAction;
use App\UseCases\EnrollmentNote\StoreAction;
use App\UseCases\EnrollmentNote\UpdateAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * 受講生メモ管理 Controller。
 */
class EnrollmentNoteController extends Controller
{
    public function store(
        Enrollment $enrollment,
        StoreRequest $request,
        StoreAction $action,
    ): RedirectResponse {
        $action(
            $enrollment,
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route('enrollments.show', $enrollment)
            ->with('success', 'メモを追加しました。');
    }

    public function edit(EnrollmentNote $enrollmentNote): View
    {
        $this->authorize('update', $enrollmentNote);

        return view('enrollment-note.edit', [
            'note' => $enrollmentNote,
        ]);
    }

    public function update(
        EnrollmentNote $enrollmentNote,
        UpdateRequest $request,
        UpdateAction $action,
    ): RedirectResponse {
        $action(
            $enrollmentNote,
            $request->validated(),
        );

        return redirect()
            ->route('enrollments.show', $enrollmentNote->enrollment)
            ->with('success', 'メモを更新しました。');
    }

    public function destroy(
        EnrollmentNote $enrollmentNote,
        DeleteAction $action,
    ): RedirectResponse {
        $this->authorize('delete', $enrollmentNote);

        $enrollment = $enrollmentNote->enrollment;

        $action($enrollmentNote);

        return redirect()
            ->route('enrollments.show', $enrollment)
            ->with('success', 'メモを削除しました。');
    }
}

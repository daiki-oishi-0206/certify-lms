<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Requests\Announcement\StoreRequest;
use App\Models\Announcement;
use App\Models\Certification;
use App\Models\User;
use App\UseCases\Announcement\IndexAction;
use App\UseCases\Announcement\ShowAction;
use App\UseCases\Announcement\StoreAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * admin 用のお知らせ配信管理 Controller。
 * お知らせ一覧・詳細・新規配信を提供する。
 */
class AnnouncementController extends Controller
{
    public function index(IndexAction $action): View
    {
        return view('announcement.management.index', [
            'announcements' => $action(),
        ]);
    }

    public function show(Announcement $announcement, ShowAction $action): View
    {
        $this->authorize('view', $announcement);

        $announcement = $action($announcement);

        if ($announcement->targetCertification) {
            $certification = $announcement->targetCertification;
            $certification->name = $certification->name
                . '（' . $certification->category->name . '）';
        }

        return view('announcement.management.show', [
            'announcement' => $announcement,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Announcement::class);

        $certifications = Certification::query()
            ->with('category')
            ->orderBy('name')
            ->get()
            ->map(function ($certification) {
                $certification->name = $certification->name
                    . '（' . $certification->category->name . '）';

                return $certification;
            });

        $students = User::query()
            ->where('role', UserRole::Student->value)
            ->where('status', UserStatus::InProgress->value)
            ->orderBy('name')
            ->get();

        return view('announcement.management.create', [
            'certifications' => $certifications,
            'students' => $students,
        ]);
    }

    public function store(StoreRequest $request, StoreAction $action): RedirectResponse
    {
        $announcement = $action(
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route('admin.announcements.show', $announcement)
            ->with('success', "お知らせを配信しました。({$announcement->dispatched_count}件)");
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Announcement\StoreRequest;
use App\Models\Announcement;
use App\UseCases\Announcement\IndexAction;
use App\UseCases\Announcement\ShowAction;
use App\UseCases\Announcement\StoreAction;
use App\Exceptions\Announcement\AnnouncementRecipientsEmptyException;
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

        return view('announcement.management.show', [
            'announcement' => $action($announcement),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Announcement::class);

        return view('announcement.management.create');
    }

    public function store(StoreRequest $request, StoreAction $action): RedirectResponse
    {
        try {
            $announcement = $action(
                $request->user(),
                $request->validated(),
            );
        } catch (AnnouncementRecipientsEmptyException $exception) {
            return back()
                ->withInput()
                ->withErrors([
                    'target_type' => $exception->getMessage(),
                ]);
        }

        return redirect()
            ->route('admin.announcements.show', $announcement)
            ->with('success', 'お知らせを配信しました。');
    }
}

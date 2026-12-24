<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\UseCases\GoogleCalendar\CallbackAction;
use App\UseCases\GoogleCalendar\RedirectAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleCalendarController extends Controller
{
    /**
     * Google認証画面へ遷移する。
     */
    public function redirect(
        Request $request,
        RedirectAction $action,
    ): RedirectResponse {
        return $action($request);
    }

    /**
     * Google認証後のコールバックを処理する。
     */
    public function callback(
        Request $request,
        CallbackAction $action,
    ): RedirectResponse {
        return $action($request);
    }
}

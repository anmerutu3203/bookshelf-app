<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * 自分宛ての通知を新しい順に表示する。
     */
    public function index(Request $request): View
    {
        // ponytail: 画面にページネーションがないため全件表示。件数が増えたら paginate と Blade の links() を追加する
        $notifications = $request->user()->notifications()->get();

        return view('notifications.index', compact('notifications'));
    }

    /**
     * 通知を既読にする（宛先のユーザーのみ）。他人の通知は 403、存在しない通知は 404 になる。
     */
    public function read(string $id): RedirectResponse
    {
        $notification = DatabaseNotification::findOrFail($id);
        $this->authorize('update', $notification);

        $notification->markAsRead();

        return redirect()->route('notifications.index')->with('success', '通知を既読にしました。');
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $notifications = DB::table('notifications')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();
        $unread = DB::table('notifications')->where('user_id', $userId)->where('is_read', 0)->count();
        return view('notifications.index', compact('notifications', 'unread'));
    }

    public function unreadCount(Request $request)
    {
        $count = DB::table('notifications')->where('user_id', $request->user()->id)->where('is_read', 0)->count();
        return response()->json(['count' => $count]);
    }

    public function recent(Request $request)
    {
        $items = DB::table('notifications')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(['id', 'title', 'body', 'link', 'type', 'is_read', 'created_at']);
        $unread = DB::table('notifications')->where('user_id', $request->user()->id)->where('is_read', 0)->count();
        return response()->json(['count' => $unread, 'items' => $items]);
    }

    public function markRead(Request $request, $id)
    {
        DB::table('notifications')->where('id', (int) $id)->where('user_id', $request->user()->id)
            ->update(['is_read' => 1, 'read_at' => now(), 'updated_at' => now()]);
        return back();
    }

    public function markAllRead(Request $request)
    {
        DB::table('notifications')->where('user_id', $request->user()->id)->where('is_read', 0)
            ->update(['is_read' => 1, 'read_at' => now(), 'updated_at' => now()]);
        return back();
    }
}

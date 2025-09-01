<?php

namespace App\Http\Controllers\api;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        return response()->json([
            'data' => $user->notifications
        ]);
    }

    public function unRead()
    {
        $user = Auth::user();
        return response()->json([
            'data' => $user->unreadNotifications
        ]);
    }

    public function read($id)
    {
        $user = Auth::user();
        $read = $user->unreadNotifications->where('id', $id)->markAsRead();
        return response()->json([
            'data' => $read
        ]);
    }

    public function readAll()
    {
        $user = Auth::user();
        $read = $user->unreadNotifications->markAsRead();
        return response()->json([
            'data' => $read
        ]);
    }

    public function delete($id)
    {
        $user = Auth::user();
        $notification = $user->notifications->where('id', $id)->first();
        if ($notification->read_at == null) {
            return response()->json([
                'message' => 'Notification belum dibaca'
            ], 400);
        }
        $delete = $notification->delete();
        return response()->json([
            'message' => 'Notification berhasil dihapus',
            'data' => $delete
        ]);
    }

    public function deleteAll()
    {
        $user = Auth::user();
        $notifications = $user->notifications->where('read_at', '!=', null);

        foreach ($notifications as $notification) {
            $delete = $notification->delete();
        }

        return response()->json([
            'message' => 'Notification berhasil dihapus',
            'data' => $delete
        ]);
    }
}

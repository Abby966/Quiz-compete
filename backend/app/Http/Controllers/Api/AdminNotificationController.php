<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    private function ensureAdmin(Request $request)
    {
        abort_unless(
            $request->user()?->role === 'admin',
            403,
            'Admin access required.'
        );
    }

    // Send notification to one user or all users
    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
            'type' => 'nullable|string|max:50',
            'data' => 'nullable|array',
        ]);

        if (!empty($data['user_id'])) {
            $userIds = [(int) $data['user_id']];
        } else {
            $userIds = User::where('role', 'user')->pluck('id')->all();
        }

        $now = now();

        $notifications = [];

        foreach ($userIds as $userId) {
            $notifications[] = [
                'user_id' => $userId,
                'title' => $data['title'],
                'message' => $data['message'],
                'type' => $data['type'] ?? 'general',
                'data' => isset($data['data'])
                    ? json_encode($data['data'])
                    : null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($notifications, 500) as $chunk) {
            Notification::insert($chunk);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifications sent successfully.',
            'recipients' => count($userIds),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    private function ensureAdmin(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admin access required.');
    }

    // List and search users
    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $users = User::where('role', 'user')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->search;

                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withCount([
                'payments as approved_payments_count' => function ($query) {
                    $query->where('status', 'approved');
                },
                'quizAttempts'
            ])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'users' => $users,
        ]);
    }

    // View one user
    public function show(Request $request, $id)
    {
        $this->ensureAdmin($request);

        $user = User::where('role', 'user')
            ->with([
                'payments.competition:id,title',
                'quizAttempts.competition:id,title',
            ])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'user' => $user,
        ]);
    }
}

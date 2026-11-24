<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(
            $request->user()?->role === 'admin',
            403,
            'Admin access required.'
        );

        return response()->json([
            'success' => true,

            'statistics' => [
                'total_users' => DB::table('users')
                    ->where('role', 'user')
                    ->count(),

                'total_categories' => DB::table('categories')
                    ->count(),

                'active_competitions' => DB::table('competitions')
                    ->where('status', 'active')
                    ->count(),

                'scheduled_competitions' => DB::table('competitions')
                    ->where('status', 'scheduled')
                    ->count(),

                'pending_payments' => DB::table('payments')
                    ->where('status', 'pending')
                    ->count(),

                'approved_payments' => DB::table('payments')
                    ->where('status', 'approved')
                    ->count(),

                'total_quiz_attempts' => DB::table('quiz_attempts')
                    ->count(),

                'completed_quizzes' => DB::table('quiz_attempts')
                    ->where('status', 'completed')
                    ->count(),

                'total_winners' => DB::table('winners')
                    ->count(),
            ],

            'recent_payments' => DB::table('payments')
                ->join('users', 'payments.user_id', '=', 'users.id')
                ->join('competitions', 'payments.competition_id', '=', 'competitions.id')
                ->select(
                    'payments.id',
                    'users.name as user_name',
                    'users.phone',
                    'competitions.title as competition',
                    'payments.amount',
                    'payments.status',
                    'payments.created_at'
                )
                ->latest('payments.created_at')
                ->limit(5)
                ->get(),

            'recent_users' => DB::table('users')
                ->where('role', 'user')
                ->select('id', 'name', 'phone', 'created_at')
                ->latest()
                ->limit(5)
                ->get(),
        ]);
    }
}

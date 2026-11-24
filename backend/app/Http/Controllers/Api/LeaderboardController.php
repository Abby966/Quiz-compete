<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use Illuminate\Support\Facades\DB;

class LeaderboardController extends Controller
{
    public function index($competitionId)
    {
        $competition = Competition::findOrFail($competitionId);

        $rankings = DB::table('quiz_attempts')
            ->join('users', 'quiz_attempts.user_id', '=', 'users.id')
            ->where('quiz_attempts.competition_id', $competition->id)
            ->where('quiz_attempts.is_official', true)
            ->where('quiz_attempts.status', 'completed')
            ->select(
                'users.id as user_id',
                'users.name',
                'quiz_attempts.score',
                'quiz_attempts.correct_answers',
                'quiz_attempts.wrong_answers',
                'quiz_attempts.unanswered',
                'quiz_attempts.duration_seconds',
                'quiz_attempts.submitted_at'
            )
            ->orderByDesc('quiz_attempts.score')
            ->orderBy('quiz_attempts.duration_seconds')
            ->orderBy('quiz_attempts.submitted_at')
            ->limit(100)
            ->get();

        $rankings = $rankings->values()->map(function ($item, $index) {
            return [
                'rank' => $index + 1,
                'user_id' => $item->user_id,
                'name' => $item->name,
                'score' => $item->score,
                'correct_answers' => $item->correct_answers,
                'wrong_answers' => $item->wrong_answers,
                'unanswered' => $item->unanswered,
                'duration_seconds' => $item->duration_seconds,
                'submitted_at' => $item->submitted_at,
            ];
        });

        return response()->json([
            'success' => true,
            'competition' => [
                'id' => $competition->id,
                'title' => $competition->title,
            ],
            'leaderboard' => $rankings,
        ]);
    }
}

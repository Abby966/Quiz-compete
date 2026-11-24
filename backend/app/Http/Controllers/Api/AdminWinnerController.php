<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Winner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminWinnerController extends Controller
{
    private function ensureAdmin(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admin access required.');
    }

    // List winners
    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $winners = Winner::with([
            'user:id,name,phone',
            'competition:id,title,category_id'
        ])
        ->latest()
        ->paginate(20);

        return response()->json([
            'success' => true,
            'winners' => $winners
        ]);
    }

    // Select winners automatically based on leaderboard
    public function select(Request $request, $competitionId)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'number_of_winners' => 'required|integer|min:1|max:100',
            'prize_descriptions' => 'nullable|array',
            'prize_descriptions.*' => 'nullable|string|max:255',
            'prize_values' => 'nullable|array',
            'prize_values.*' => 'nullable|numeric|min:0',
        ]);

        $competition = Competition::findOrFail($competitionId);

        $winners = DB::transaction(function () use ($competition, $data) {

            // Do not select winners before the competition ends
            if (now()->lt($competition->ends_at)) {
                abort(422, 'This competition has not ended yet.');
            }

            $alreadySelected = Winner::where('competition_id', $competition->id)
                ->exists();

            if ($alreadySelected) {
                abort(422, 'Winners have already been selected for this competition.');
            }

            $attempts = DB::table('quiz_attempts')
                ->join('users', 'quiz_attempts.user_id', '=', 'users.id')
                ->where('quiz_attempts.competition_id', $competition->id)
                ->where('quiz_attempts.is_official', true)
                ->where('quiz_attempts.status', 'completed')
                ->select(
                    'quiz_attempts.id as attempt_id',
                    'quiz_attempts.user_id',
                    'quiz_attempts.score',
                    'quiz_attempts.duration_seconds'
                )
                ->orderByDesc('quiz_attempts.score')
                ->orderBy('quiz_attempts.duration_seconds')
                ->orderBy('quiz_attempts.submitted_at')
                ->limit($data['number_of_winners'])
                ->get();

            if ($attempts->isEmpty()) {
                abort(422, 'No eligible official attempts were found.');
            }

            $created = [];

            foreach ($attempts as $index => $attempt) {
                $position = $index + 1;

                $created[] = Winner::create([
                    'competition_id' => $competition->id,
                    'user_id' => $attempt->user_id,
                    'quiz_attempt_id' => $attempt->attempt_id,
                    'position' => $position,
                    'final_score' => $attempt->score,
                    'prize_description' => $data['prize_descriptions'][$position - 1] ?? null,
                    'prize_value' => $data['prize_values'][$position - 1] ?? null,
                ]);
            }

            $competition->update(['status' => 'completed']);

            return $created;
        });

        return response()->json([
            'success' => true,
            'message' => 'Competition winners selected successfully.',
            'winners' => $winners,
        ]);
    }

    // Public winner history
    public function publicIndex($competitionId)
    {
        $competition = Competition::findOrFail($competitionId);

        $winners = Winner::with('user:id,name')
            ->where('competition_id', $competition->id)
            ->orderBy('position')
            ->get();

        return response()->json([
            'success' => true,
            'competition' => $competition->title,
            'winners' => $winners,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    // Start a quiz
    public function start(Request $request, $competitionId)
    {
        $user = $request->user();

        $result = DB::transaction(function () use ($user, $competitionId) {

            // Lock the user to prevent simultaneous official attempts
            DB::table('users')
                ->where('id', $user->id)
                ->lockForUpdate()
                ->first();

            $competition = Competition::findOrFail($competitionId);

            $now = now();

if ($competition->status === 'cancelled') {
    abort(422, 'This competition has been cancelled.');
}

if ($now->lt(\Carbon\Carbon::parse($competition->starts_at))) {
    abort(422, 'This competition has not started yet.');
}

if ($now->gt(\Carbon\Carbon::parse($competition->ends_at))) {
    if ($competition->status !== 'completed') {
        $competition->update(['status' => 'completed']);
    }

    abort(422, 'This competition has ended.');
}

// Automatically activate published or scheduled competitions
if (in_array($competition->status, ['published', 'scheduled'])) {
    $competition->update(['status' => 'active']);
} elseif ($competition->status !== 'active') {
    abort(422, 'This competition is not available.');
}

            $paymentApproved = DB::table('payments')
                ->where('user_id', $user->id)
                ->where('competition_id', $competition->id)
                ->where('status', 'approved')
                ->exists();

            if (!$paymentApproved) {
                abort(403, 'Payment approval is required to enter this competition.');
            }

            $existing = QuizAttempt::where('user_id', $user->id)
                ->where('competition_id', $competition->id)
                ->where('status', 'in_progress')
                ->first();

            if ($existing) {
                return [
                    'attempt' => $existing,
                    'resumed' => true
                ];
            }

            // Check whether an official attempt has been completed
            $officialCompleted = QuizAttempt::where('user_id', $user->id)
                ->where('competition_id', $competition->id)
                ->where('is_official', true)
                ->where('status', 'completed')
                ->exists();

            // Allow a fresh official attempt if the previous one expired
            if (!$officialCompleted) {
                QuizAttempt::where('user_id', $user->id)
                    ->where('competition_id', $competition->id)
                    ->where('is_official', true)
                    ->whereIn('status', ['expired', 'in_progress'])
                    ->update(['is_official' => false]);
            }

            $attemptNumber = QuizAttempt::where('user_id', $user->id)
                ->where('competition_id', $competition->id)
                ->count() + 1;

            $attempt = QuizAttempt::create([
                'user_id' => $user->id,
                'competition_id' => $competition->id,
                'attempt_number' => $attemptNumber,
                'is_official' => !$officialCompleted,
                'status' => 'in_progress',
                'started_at' => now(),
            ]);

            return [
                'attempt' => $attempt,
                'resumed' => false
            ];
        });

        $attempt = $result['attempt'];

        $questionIds = DB::table('competition_questions')
            ->where('competition_id', $attempt->competition_id)
            ->orderBy('position')
            ->limit($attempt->competition->total_questions ?: 500)
            ->pluck('question_id');

        if ($questionIds->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No questions have been assigned to this competition.'
            ], 422);
        }

        $questions = DB::table('questions')
            ->whereIn('id', $questionIds)
            ->where('is_active', true)
            ->get()
            ->map(function ($question) {
                $question->options = DB::table('question_options')
                    ->where('question_id', $question->id)
                    ->orderBy('position')
                    ->get(['id', 'option_text', 'position']);

                return $question;
            });

        return response()->json([
            'success' => true,
            'message' => $result['resumed']
                ? 'Resuming your quiz.'
                : 'Quiz started.',
            'attempt_id' => $attempt->id,
            'attempt_type' => $attempt->is_official
                ? 'official'
                : 'practice',
            'duration_minutes' => $attempt->competition->duration_minutes,
            'started_at' => $attempt->started_at,
            'questions' => $questions,
        ]);
    }

    // Submit answers and calculate score
    public function submit(Request $request, $attemptId)
    {
        $data = $request->validate([
            'answers' => 'present|array',
            'answers.*.question_id' => 'required|integer|distinct',
            'answers.*.selected_option_id' => 'nullable|integer',
        ]);

        $result = DB::transaction(function () use ($request, $attemptId, $data) {

            $attempt = QuizAttempt::where('id', $attemptId)
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($attempt->status !== 'in_progress') {
                abort(422, 'This attempt has already been submitted or expired.');
            }

            $competition = Competition::findOrFail($attempt->competition_id);

            $deadline = $attempt->started_at->copy()
                ->addMinutes($competition->duration_minutes);

            // Check whether the quiz time has expired
            if (now()->greaterThan($deadline)) {

                $attempt->update([
                    'status' => 'expired',
                    'is_official' => false,
                ]);

                return ['expired' => true];
            }

            $assigned = DB::table('competition_questions')
                ->where('competition_id', $competition->id)
                ->get()
                ->keyBy('question_id');

            $correct = 0;
            $wrong = 0;
            $score = 0;
            $answered = [];

            foreach ($data['answers'] as $answer) {

                $questionId = $answer['question_id'];

                if (!$assigned->has($questionId)) {
                    abort(422, 'An answer contains a question outside this competition.');
                }

                $selectedId = $answer['selected_option_id'] ?? null;
                $isCorrect = false;
                $points = 0;

                if ($selectedId !== null) {

                    $option = DB::table('question_options')
                        ->where('id', $selectedId)
                        ->where('question_id', $questionId)
                        ->first();

                    if (!$option) {
                        abort(422, 'An answer contains an invalid option.');
                    }

                    $isCorrect = (bool) $option->is_correct;

                    if ($isCorrect) {
                        $correct++;
                        $points = (int) $assigned[$questionId]->points;
                        $score += $points;
                    } else {
                        $wrong++;
                    }
                }

                $answered[] = [
                    'quiz_attempt_id' => $attempt->id,
                    'question_id' => $questionId,
                    'selected_option_id' => $selectedId,
                    'is_correct' => $isCorrect,
                    'points_awarded' => $points,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if (count($answered)) {
                DB::table('user_answers')->insert($answered);
            }

            $totalQuestions = $assigned->count();
$unanswered = max(0, $totalQuestions - count($answered));
// Count unanswered questions as incorrect
$wrong += $unanswered;

            $attempt->update([
                'status' => 'completed',
                'score' => $score,
                'correct_answers' => $correct,
                'wrong_answers' => $wrong,
                'unanswered' => $unanswered,
                'submitted_at' => now(),
                'duration_seconds' => $attempt->started_at->diffInSeconds(now()),
            ]);

            // Return the calculated results
            return [
                'score' => $score,
                'correct' => $correct,
                'wrong' => $wrong,
                'unanswered' => $unanswered,
                'is_official' => $attempt->is_official,
            ];
        });

        // Handle expired quiz outside the transaction
        if (!empty($result['expired'])) {
            return response()->json([
                'success' => false,
                'message' => 'Your quiz time has expired.'
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Quiz submitted successfully.',
            'results' => $result,
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminQuestionController extends Controller
{
    private function ensureAdmin(Request $request)
    {
        abort_unless(
            $request->user()?->role === 'admin',
            403,
            'Admin access required.'
        );
    }

    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $questions = Question::with('options')
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->latest()
            ->paginate(30);

        return response()->json([
            'success' => true,
            'questions' => $questions,
        ]);
    }

    public function store(Request $request)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'question_text' => 'required|string',
            'explanation' => 'nullable|string',
            'difficulty' => 'required|in:easy,medium,hard',
            'options' => 'required|array|size:4',
            'options.*.option_text' => 'required|string',
            'options.*.is_correct' => 'required|boolean',
        ]);

        if (collect($data['options'])->where('is_correct', true)->count() !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'Exactly one option must be correct.',
            ], 422);
        }

        $question = DB::transaction(function () use ($data) {
            $question = Question::create([
                'category_id' => $data['category_id'],
                'question_text' => $data['question_text'],
                'explanation' => $data['explanation'] ?? null,
                'difficulty' => $data['difficulty'],
                'is_active' => true,
            ]);

            foreach ($data['options'] as $index => $option) {
                QuestionOption::create([
                    'question_id' => $question->id,
                    'option_text' => $option['option_text'],
                    'is_correct' => $option['is_correct'],
                    'position' => $index + 1,
                ]);
            }

            return $question->load('options');
        });

        return response()->json([
            'success' => true,
            'question' => $question,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $this->ensureAdmin($request);

        $question = Question::findOrFail($id);

        $data = $request->validate([
            'category_id' => 'sometimes|required|exists:categories,id',
            'question_text' => 'sometimes|required|string',
            'explanation' => 'nullable|string',
            'difficulty' => 'sometimes|required|in:easy,medium,hard',
            'is_active' => 'sometimes|boolean',
        ]);

        $question->update($data);

        return response()->json([
            'success' => true,
            'question' => $question->load('options'),
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $this->ensureAdmin($request);

        $question = Question::findOrFail($id);
        $question->delete();

        return response()->json([
            'success' => true,
            'message' => 'Question deleted.',
        ]);
    }

    public function assignToCompetition(Request $request)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'competition_id' => 'required|exists:competitions,id',
            'question_id' => 'required|exists:questions,id',
            'points' => 'required|integer|min:1',
            'position' => 'required|integer|min:1',
        ]);

        $competition = \App\Models\Competition::findOrFail($data['competition_id']);
        $question = Question::findOrFail($data['question_id']);

        if ($competition->category_id !== $question->category_id) {
            return response()->json([
                'success' => false,
                'message' => 'Question and competition must belong to the same category.',
            ], 422);
        }

        DB::table('competition_questions')->insert([
            'competition_id' => $data['competition_id'],
            'question_id' => $data['question_id'],
            'points' => $data['points'],
            'position' => $data['position'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Question assigned to competition.',
        ]);
    }
}

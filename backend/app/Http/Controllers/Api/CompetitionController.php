<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompetitionController extends Controller
{
    // Public: show published, scheduled and active competitions
    public function index()
    {
        $competitions = Competition::with('category')
            ->whereIn('status', ['published', 'scheduled', 'active'])
            ->orderBy('starts_at')
            ->get();

        return response()->json([
            'success' => true,
            'competitions' => $competitions
        ]);
    }

    // Admin: create competition and assign random questions
    public function store(Request $request)
    {
        $data = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'required|date|after:starts_at',
            'duration_minutes' => 'required|integer|min:1',
            'total_questions' => 'required|integer|min:1',
        ]);

        $availableCount = DB::table('questions')
            ->where('category_id', $data['category_id'])
            ->where('is_active', 1)
            ->count();

        if ($availableCount < $data['total_questions']) {
            return response()->json([
                'success' => false,
                'message' => 'Not enough active questions in this category.',
                'requested_questions' => (int) $data['total_questions'],
                'available_questions' => $availableCount,
                'category_id' => (int) $data['category_id'],
            ], 422);
        }

        $questions = DB::table('questions')
            ->where('category_id', $data['category_id'])
            ->where('is_active', 1)
            ->inRandomOrder()
            ->limit($data['total_questions'])
            ->pluck('id');

        if ($questions->count() < $data['total_questions']) {
            return response()->json([
                'success' => false,
                'message' => 'Question selection failed. Please try again.',
                'available_questions' => $questions->count(),
            ], 422);
        }

        $competition = DB::transaction(function () use ($data, $questions) {
            $competition = Competition::create([
                ...$data,
                'entry_fee' => 100,
                'status' => 'published',
            ]);

            $assignments = [];

            foreach ($questions->values() as $index => $questionId) {
                $assignments[$questionId] = [
                    'points' => 1,
                    'position' => $index + 1,
                ];
            }

            $competition->questions()->attach($assignments);

            return $competition;
        });

        return response()->json([
            'success' => true,
            'message' => 'Competition created as draft with questions assigned.',
            'competition' => $competition->load('category', 'questions'),
        ], 201);
    }

    // Admin: update competition
    public function update(Request $request, $id)
    {
        $competition = Competition::findOrFail($id);

        $data = $request->validate([
            'category_id' => 'sometimes|exists:categories,id',
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'starts_at' => 'sometimes|date',
            'ends_at' => 'sometimes|date',
            'duration_minutes' => 'sometimes|integer|min:1',
            'total_questions' => 'sometimes|integer|min:1',
            'entry_fee' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:draft,published,scheduled,active,completed,cancelled',
        ]);

        $competition->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Competition updated successfully.',
            'competition' => $competition->load('category', 'questions')
        ]);
    }

    // Admin: delete competition
    public function destroy($id)
    {
        $competition = Competition::findOrFail($id);
        $competition->delete();

        return response()->json([
            'success' => true,
            'message' => 'Competition deleted successfully.'
        ]);
    }

    // Admin: list all competitions, including drafts
    public function adminIndex()
    {
        return response()->json([
            'success' => true,
            'competitions' => Competition::with('category', 'questions')
                ->latest()
                ->get()
        ]);
    }
}

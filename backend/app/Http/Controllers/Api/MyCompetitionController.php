<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MyCompetitionController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $competitions = DB::table('competitions')
            ->join('categories', 'competitions.category_id', '=', 'categories.id')
            ->leftJoin('payments', function ($join) use ($userId) {
                $join->on('payments.competition_id', '=', 'competitions.id')
                    ->where('payments.user_id', '=', $userId);
            })
            ->whereIn('competitions.status', ['scheduled', 'active'])
            ->select(
                'competitions.id',
                'competitions.title',
                'competitions.description',
                'competitions.starts_at',
                'competitions.ends_at',
                'competitions.duration_minutes',
                'competitions.total_questions',
                'competitions.entry_fee',
                'competitions.status',
                'categories.name as category_name',
                'categories.slug as category_slug',
                'payments.status as payment_status'
            )
            ->orderBy('competitions.starts_at')
            ->get()
            ->map(function ($competition) {

                $now = now();

                $isActive = $competition->status === 'active'
                    && $now->between(
                        \Carbon\Carbon::parse($competition->starts_at),
                        \Carbon\Carbon::parse($competition->ends_at)
                    );

                return [
                    'id' => $competition->id,
                    'title' => $competition->title,
                    'description' => $competition->description,
                    'category_name' => $competition->category_name,
                    'category_slug' => $competition->category_slug,
                    'starts_at' => $competition->starts_at,
                    'ends_at' => $competition->ends_at,
                    'duration_minutes' => $competition->duration_minutes,
                    'total_questions' => $competition->total_questions,
                    'entry_fee' => $competition->entry_fee,
                    'competition_status' => $competition->status,
                    'payment_status' => $competition->payment_status ?? 'not_submitted',
                    'can_enter' => $isActive && $competition->payment_status === 'approved',
                ];
            });

        return response()->json([
            'success' => true,
            'competitions' => $competitions,
        ]);
    }
}

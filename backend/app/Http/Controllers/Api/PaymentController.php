<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Payment;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // Get payment instructions
    public function instructions($competitionId)
    {
        $competition = Competition::findOrFail($competitionId);

        return response()->json([
            'success' => true,
            'competition' => $competition->title,
            'amount' => $competition->entry_fee,
            'currency' => 'ETB',
            'telebirr_number' => config('services.telebirr.phone'),
            'telegram_username' => config('services.telebirr.telegram'),
            'instructions' => [
                'Pay the competition entry fee using Telebirr.',
                'Send your payment receipt to our Telegram account.',
                'Enter your Telebirr transaction reference below.',
                'Wait for admin approval before starting the competition.',
            ],
        ]);
    }

    // Submit payment reference
    public function store(Request $request)
    {
        $data = $request->validate([
            'competition_id' => 'required|integer|exists:competitions,id',
            'reference' => 'required|string|max:100',
        ]);

        $user = $request->user();

        $competition = Competition::findOrFail($data['competition_id']);

        if ($competition->status === 'completed' ||
            $competition->status === 'cancelled') {
            return response()->json([
                'success' => false,
                'message' => 'This competition is no longer accepting payments.',
            ], 422);
        }

        $existing = Payment::where('user_id', $user->id)
            ->where('competition_id', $competition->id)
            ->whereIn('status', ['pending', 'approved'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'You already have a pending or approved payment for this competition.',
                'payment' => $existing,
            ], 422);
        }

        $payment = Payment::create([
            'user_id' => $user->id,
            'competition_id' => $competition->id,
            'reference' => $data['reference'],
            'amount' => $competition->entry_fee,
            'method' => 'telebirr',
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment reference submitted. Awaiting admin approval.',
            'payment' => $payment,
        ], 201);
    }

    // View the logged-in user's payment history
    public function history(Request $request)
    {
        $payments = Payment::with('competition:id,title')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'payments' => $payments,
        ]);
    }
}

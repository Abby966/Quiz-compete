<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    private function ensureAdmin(Request $request)
    {
        abort_unless($request->user()?->role === 'admin', 403, 'Admin access required.');
    }

    // View payments
    public function index(Request $request)
    {
        $this->ensureAdmin($request);

        $status = $request->query('status', 'pending');

        if (!in_array($status, ['pending', 'approved', 'rejected', 'revoked', 'all'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payment status.'
            ], 422);
        }

        $payments = Payment::with(['user:id,name,phone', 'competition:id,title,entry_fee'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'payments' => $payments
        ]);
    }

    // Approve payment
    public function approve(Request $request, $id)
{
    $this->ensureAdmin($request);

    DB::transaction(function () use ($request, $id) {
        $payment = Payment::whereKey($id)->lockForUpdate()->firstOrFail();

        if ($payment->status !== 'pending') {
            abort(422, 'Only pending payments can be approved.');
        }

        $payment->update([
            'status' => 'approved',
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
        ]);

        Notification::create([
            'user_id' => $payment->user_id,
            'title' => 'Payment Approved!',
            'message' => 'Your payment for ' . $payment->competition->title . ' has been approved. You can enter the competition when it becomes active.',
            'type' => 'payment_approved',
            'data' => [
                'payment_id' => $payment->id,
                'competition_id' => $payment->competition_id,
                'status' => 'approved',
            ],
        ]);
    });

    return response()->json([
        'success' => true,
        'message' => 'Payment approved and user notified.',
    ]);
}

    // Reject payment
    public function reject(Request $request, $id)
{
    $this->ensureAdmin($request);

    $data = $request->validate([
        'admin_notes' => 'nullable|string|max:1000',
    ]);

    DB::transaction(function () use ($request, $id, $data) {
        $payment = Payment::whereKey($id)->lockForUpdate()->firstOrFail();

        if ($payment->status !== 'pending') {
            abort(422, 'Only pending payments can be rejected.');
        }

        $payment->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);

        Notification::create([
            'user_id' => $payment->user_id,
            'title' => 'Payment Rejected',
            'message' => 'Your payment for ' . $payment->competition->title . ' was rejected. Please contact the administrator or submit a valid payment reference.',
            'type' => 'payment_rejected',
            'data' => [
                'payment_id' => $payment->id,
                'competition_id' => $payment->competition_id,
                'status' => 'rejected',
            ],
        ]);
    });

    return response()->json([
        'success' => true,
        'message' => 'Payment rejected and user notified.',
    ]);
}
}

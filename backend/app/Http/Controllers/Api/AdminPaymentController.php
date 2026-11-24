<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        $payment = DB::transaction(function () use ($request, $id) {
            $payment = Payment::whereKey($id)->lockForUpdate()->firstOrFail();

            if ($payment->status !== 'pending') {
                abort(422, 'Only pending payments can be approved.');
            }

            $payment->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'approved_at' => now(),
            ]);

            return $payment;
        });

        return response()->json([
            'success' => true,
            'message' => 'Payment approved. Competition access can now be granted.',
            'payment' => $payment
        ]);
    }

    // Reject payment
    public function reject(Request $request, $id)
    {
        $this->ensureAdmin($request);

        $data = $request->validate([
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $payment = Payment::findOrFail($id);

        if ($payment->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Only pending payments can be rejected.'
            ], 422);
        }

        $payment->update([
            'status' => 'rejected',
            'admin_notes' => $data['admin_notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Payment rejected.',
            'payment' => $payment
        ]);
    }
}

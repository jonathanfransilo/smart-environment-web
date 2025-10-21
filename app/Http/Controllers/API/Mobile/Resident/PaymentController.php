<?php

namespace App\Http\Controllers\API\Mobile\Resident;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaymentController extends Controller
{
    protected MidtransService $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    /**
     * Create payment for selected invoices
     * 
     * POST /api/v1/mobile/resident/payments/create
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function createPayment(Request $request)
    {
        $request->validate([
            'invoice_ids' => 'required|array',
            'invoice_ids.*' => 'required|exists:invoices,id',
            'payment_type' => 'required|in:va,qris,ewallet',
            'payment_channel' => 'required|string',
        ]);

        $user = Auth::user();
        $invoiceIds = $request->invoice_ids;
        $paymentType = $request->payment_type;
        $paymentChannel = $request->payment_channel;

        try {
            // Get all invoices
            $invoices = Invoice::whereIn('id', $invoiceIds)
                ->where('status', 'unpaid')
                ->whereHas('serviceAccount', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->get();

            if ($invoices->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No unpaid invoices found'
                ], 404);
            }

            // Calculate total amount
            $totalAmount = $invoices->sum('total_amount');

            // Generate unique order ID
            $orderId = 'INV-' . time() . '-' . $user->id;

            // Prepare items for Midtrans
            $items = [];
            foreach ($invoices as $invoice) {
                $items[] = [
                    'id' => $invoice->id,
                    'price' => (int) $invoice->total_amount,
                    'quantity' => 1,
                    'name' => 'Invoice #' . $invoice->invoice_number,
                ];
            }

            // Create transaction via Midtrans
            $midtransParams = [
                'order_id' => $orderId,
                'gross_amount' => (int) $totalAmount,
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => $user->phone ?? '',
                'items' => $items,
                'payment_type' => $paymentType,
                'payment_channel' => $paymentChannel,
            ];

            $transactionResult = $this->midtransService->createTransaction($midtransParams);

            if (!$transactionResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create payment: ' . $transactionResult['message']
                ], 500);
            }

            // Start database transaction
            DB::beginTransaction();

            // Create payment record
            $payment = Payment::create([
                'invoice_id' => $invoices->first()->id, // Main invoice
                'amount' => $totalAmount,
                'payment_method' => 'midtrans',
                'payment_type' => $paymentType,
                'payment_channel' => $paymentChannel,
                'order_id' => $orderId,
                'status' => 'pending',
                'snap_token' => $transactionResult['snap_token'] ?? null,
                'payment_url' => $transactionResult['payment_url'] ?? null,
                'qr_string' => $transactionResult['qr_string'] ?? null,
                'va_number' => $transactionResult['va_number'] ?? null,
                'provider_transaction_id' => $transactionResult['transaction_id'] ?? null,
                'expired_at' => isset($transactionResult['expired_at']) 
                    ? Carbon::parse($transactionResult['expired_at'])
                    : now()->addMinutes($this->getExpiryMinutes($paymentType)),
                'midtrans_response' => json_encode($transactionResult),
            ]);

            // Update invoices with payment info
            foreach ($invoices as $invoice) {
                $invoice->update([
                    'payment_type' => $paymentType,
                    'payment_channel' => $paymentChannel,
                ]);
            }

            DB::commit();

            // Prepare response
            $response = [
                'success' => true,
                'message' => 'Payment created successfully',
                'payment' => [
                    'id' => $payment->id,
                    'order_id' => $orderId,
                    'amount' => $totalAmount,
                    'payment_type' => $paymentType,
                    'payment_channel' => $paymentChannel,
                    'status' => 'pending',
                    'expired_at' => $payment->expired_at->toIso8601String(),
                ],
                'invoices' => $invoices->map(function ($inv) {
                    return [
                        'id' => $inv->id,
                        'invoice_number' => $inv->invoice_number,
                        'amount' => $inv->total_amount,
                    ];
                }),
            ];

            // Add payment-specific data
            if ($paymentType === 'va' && isset($transactionResult['va_number'])) {
                $response['payment']['va_number'] = $transactionResult['va_number'];
                $response['payment']['bank'] = $transactionResult['bank'] ?? str_replace('_va', '', $paymentChannel);
            }

            if ($paymentType === 'qris' && isset($transactionResult['qr_string'])) {
                $response['payment']['qr_string'] = $transactionResult['qr_string'];
            }

            if ($paymentType === 'ewallet' && isset($transactionResult['payment_url'])) {
                $response['payment']['payment_url'] = $transactionResult['payment_url'];
            }

            return response()->json($response, 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Payment Creation Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while creating payment'
            ], 500);
        }
    }

    /**
     * Check payment status
     * 
     * GET /api/v1/mobile/resident/payments/{orderId}/status
     * 
     * @param string $orderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkPaymentStatus(string $orderId)
    {
        $user = Auth::user();

        try {
            // Get payment record
            $payment = Payment::where('order_id', $orderId)
                ->whereHas('invoice.serviceAccount', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not found'
                ], 404);
            }

            // If already success or failed, return current status
            if (in_array($payment->status, ['success', 'failed'])) {
                return response()->json([
                    'success' => true,
                    'payment' => [
                        'order_id' => $payment->order_id,
                        'status' => $payment->status,
                        'amount' => $payment->amount,
                        'payment_type' => $payment->payment_type,
                        'payment_channel' => $payment->payment_channel,
                        'updated_at' => $payment->updated_at->toIso8601String(),
                    ]
                ]);
            }

            // Check status from Midtrans
            $statusResult = $this->midtransService->getTransactionStatus($orderId);

            if (!$statusResult['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to check payment status'
                ], 500);
            }

            // Update payment status based on Midtrans response
            $newStatus = $this->mapMidtransStatus($statusResult['transaction_status']);
            
            if ($newStatus !== $payment->status) {
                $payment->update(['status' => $newStatus]);

                // If payment success, mark invoices as paid
                if ($newStatus === 'success') {
                    $this->markInvoicesAsPaid($payment);
                }
            }

            return response()->json([
                'success' => true,
                'payment' => [
                    'order_id' => $payment->order_id,
                    'status' => $newStatus,
                    'amount' => $payment->amount,
                    'payment_type' => $payment->payment_type,
                    'payment_channel' => $payment->payment_channel,
                    'transaction_status' => $statusResult['transaction_status'],
                    'updated_at' => $payment->updated_at->toIso8601String(),
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Payment Status Check Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while checking payment status'
            ], 500);
        }
    }

    /**
     * Get payment details
     * 
     * GET /api/v1/mobile/resident/payments/{orderId}
     * 
     * @param string $orderId
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPaymentDetail(string $orderId)
    {
        $user = Auth::user();

        try {
            $payment = Payment::where('order_id', $orderId)
                ->with(['invoice.serviceAccount'])
                ->whereHas('invoice.serviceAccount', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->first();

            if (!$payment) {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not found'
                ], 404);
            }

            $response = [
                'success' => true,
                'payment' => [
                    'id' => $payment->id,
                    'order_id' => $payment->order_id,
                    'amount' => $payment->amount,
                    'payment_type' => $payment->payment_type,
                    'payment_channel' => $payment->payment_channel,
                    'status' => $payment->status,
                    'expired_at' => $payment->expired_at?->toIso8601String(),
                    'created_at' => $payment->created_at->toIso8601String(),
                ]
            ];

            // Add payment-specific data
            if ($payment->payment_type === 'va' && $payment->va_number) {
                $response['payment']['va_number'] = $payment->va_number;
                $response['payment']['bank'] = str_replace('_va', '', strtoupper($payment->payment_channel));
            }

            if ($payment->payment_type === 'qris' && $payment->qr_string) {
                $response['payment']['qr_string'] = $payment->qr_string;
            }

            if ($payment->payment_type === 'ewallet' && $payment->payment_url) {
                $response['payment']['payment_url'] = $payment->payment_url;
            }

            return response()->json($response);

        } catch (\Exception $e) {
            Log::error('Get Payment Detail Error: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while getting payment details'
            ], 500);
        }
    }

    /**
     * Map Midtrans status to our status
     * 
     * @param string $midtransStatus
     * @return string
     */
    private function mapMidtransStatus(string $midtransStatus): string
    {
        return match ($midtransStatus) {
            'capture', 'settlement' => 'success',
            'pending' => 'pending',
            'deny', 'cancel', 'refund' => 'failed',
            'expire' => 'expired',
            default => 'pending',
        };
    }

    /**
     * Mark invoices as paid
     * 
     * @param Payment $payment
     * @return void
     */
    private function markInvoicesAsPaid(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            // Get invoice and related invoices with same order
            $invoice = $payment->invoice;
            
            // Mark as paid
            $invoice->update([
                'status' => 'paid',
                'paid_at' => now(),
            ]);

            // Also mark other invoices with same payment_type and created around same time
            Invoice::where('status', 'unpaid')
                ->where('payment_type', $payment->payment_type)
                ->where('payment_channel', $payment->payment_channel)
                ->whereHas('serviceAccount', function ($query) use ($invoice) {
                    $query->where('user_id', $invoice->serviceAccount->user_id);
                })
                ->whereBetween('created_at', [
                    $payment->created_at->subMinutes(5),
                    $payment->created_at->addMinutes(5)
                ])
                ->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                ]);
        });
    }

    /**
     * Get expiry minutes based on payment type
     * 
     * @param string $paymentType
     * @return int
     */
    private function getExpiryMinutes(string $paymentType): int
    {
        return match ($paymentType) {
            'va' => 1440, // 24 hours
            'qris' => 30,
            'ewallet' => 15,
            default => 1440,
        };
    }
}

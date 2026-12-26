<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $serverKey = env('MIDTRANS_SERVER_KEY');
        \Midtrans\Config::$serverKey = $serverKey;
        \Midtrans\Config::$isProduction = env('MIDTRANS_IS_PRODUCTION', false);

        try {
            $notification = app()->bound('midtrans.notification')
                ? app('midtrans.notification')
                : new \Midtrans\Notification();

            $transaction = $notification->transaction_status;
            $type = $notification->payment_type;
            $order_id = $notification->order_id;
            $fraud = $notification->fraud_status;

            if (isset($notification->signature_key, $notification->status_code, $notification->gross_amount)) {
                $expectedSignature = hash('sha512', $order_id . $notification->status_code . $notification->gross_amount . $serverKey);
                if (! hash_equals($expectedSignature, (string) $notification->signature_key)) {
                    return response()->json(['message' => 'Invalid signature'], 403);
                }
            }

            $trx = \App\Models\Transaction::where('order_id', $order_id)->first();
            if (!$trx) {
                return response()->json(['message' => 'Transaction not found'], 404);
            }

            if ($transaction == 'capture') {
                if ($type == 'credit_card') {
                    if ($fraud == 'challenge') {
                        $trx->update(['status' => 'pending']);
                    } else {
                        $this->markTransactionSuccess($trx);
                    }
                }
            } else if ($transaction == 'settlement') {
                $this->markTransactionSuccess($trx);
            } else if ($transaction == 'pending') {
                $trx->update(['status' => 'pending']);
            } else if ($transaction == 'deny') {
                $trx->update(['status' => 'failed']);
            } else if ($transaction == 'expire') {
                $trx->update(['status' => 'failed']);
            } else if ($transaction == 'cancel') {
                $trx->update(['status' => 'failed']);
            }

            return response()->json(['message' => 'OK']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    private function markTransactionSuccess(\App\Models\Transaction $trx): void
    {
        $becameSuccess = DB::transaction(function () use ($trx) {
            $locked = \App\Models\Transaction::whereKey($trx->id)->lockForUpdate()->first();
            if (! $locked || $locked->status === 'success') {
                return false;
            }

            $locked->update(['status' => 'success']);
            $this->processSubscription($locked);

            return true;
        });

        if ($becameSuccess) {
            $trx->refresh();
            try {
                \Illuminate\Support\Facades\Mail::to($trx->customer_email)->send(new \App\Mail\PaymentSuccessMail($trx));
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Failed to send payment success email via webhook: ' . $e->getMessage());
            }
        }
    }

    private function processSubscription($trx)
    {
        if ($trx->user_id) {
            $user = \App\Models\User::find($trx->user_id);
            if ($user) {
                $currentValidUntil = $user->package_valid_until;
                $newValidUntil = now()->addYears($trx->duration_years ?? 1);
                
                // If they already have an active package that hasn't expired, extend it
                if ($currentValidUntil && $currentValidUntil->isFuture()) {
                    $newValidUntil = $currentValidUntil->addYears($trx->duration_years ?? 1);
                }

                $user->update([
                    'active_package' => $trx->package_name,
                    'package_valid_until' => $newValidUntil,
                ]);
                
                // Mark transaction as registered so the token is consumed
                $trx->update(['is_registered' => true]);
            }
        }
    }
}

<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Invoice;
use App\Models\ServiceAccount;
use App\Models\User;
use App\Models\WasteDelivery;
use App\Models\WastePricing;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OffSchedulePickupService
{
    /**
     * Create new off-schedule pickup request for resident
     */
    public function createRequest(User $resident, array $payload): WasteDelivery
    {
        return DB::transaction(function () use ($resident, $payload) {
            $serviceAccount = ServiceAccount::query()
                ->where('id', $payload['service_account_id'])
                ->where('user_id', $resident->id)
                ->firstOrFail();

            $this->assertNoOutstandingRequest($serviceAccount->id);

            $requestedPickupDate = Carbon::parse($payload['requested_pickup_date'])->startOfDay();
            $requestedPickupTime = isset($payload['requested_pickup_time'])
                ? Carbon::parse($payload['requested_pickup_time'])->format('H:i:s')
                : null;

            $bagCount = (int) $payload['bag_count'];
            if ($bagCount <= 0) {
                throw ValidationException::withMessages([
                    'bag_count' => 'Jumlah kantong harus lebih dari 0',
                ]);
            }

            $pricing = $this->resolveActivePricing($payload['waste_id'] ?? null, $payload['pocket_size_id'] ?? null);
            $unitPrice = (float) $pricing->price;
            $baseAmount = $bagCount * $unitPrice;
            $extraFee = $this->resolveExtraFee($payload['extra_fee'] ?? null);
            $totalAmount = $baseAmount + $extraFee;

            $delivery = WasteDelivery::create([
                'service_account_id' => $serviceAccount->id,
                'schedule_id' => null,
                'pickup_date' => $requestedPickupDate,
                'pickup_type' => 'request',
                'request_status' => 'sent',
                'requested_at' => now(),
                'requested_pickup_date' => $requestedPickupDate,
                'requested_pickup_time' => $requestedPickupTime,
                'requested_by' => $resident->id,
                'bag_count' => $bagCount,
                'unit_price_snapshot' => $unitPrice,
                'base_amount' => $baseAmount,
                'extra_fee' => $extraFee,
                'scheduled_at' => $this->buildScheduledAt($requestedPickupDate, $requestedPickupTime),
                'status' => 'pending',
                'confirmation_status' => 'pending',
                'resident_note' => $payload['resident_note'] ?? null,
                'total_amount' => $totalAmount,
            ]);

            return $delivery->fresh();
        });
    }

    public function assignCollector(WasteDelivery $delivery, User $collector, ?int $bagCount = null, ?float $extraFee = null): WasteDelivery
    {
        if (!$collector->hasRole('collector')) {
            throw ValidationException::withMessages([
                'collector_id' => 'Pengguna terpilih bukan kolektor',
            ]);
        }

        return DB::transaction(function () use ($delivery, $collector, $bagCount, $extraFee) {
            if ($bagCount !== null) {
                $delivery->bag_count = max(0, (int) $bagCount);
            }

            if ($extraFee !== null) {
                $delivery->extra_fee = max(0, (float) $extraFee);
            }

            $this->recalculateTotals($delivery);

            $delivery->assigned_collector_id = $collector->id;
            $delivery->request_status = 'processing';
            $delivery->save();

            return $delivery->fresh();
        });
    }

    public function collectorSubmit(WasteDelivery $delivery, array $payload): WasteDelivery
    {
        return DB::transaction(function () use ($delivery, $payload) {
            if (isset($payload['bag_count'])) {
                $delivery->bag_count = max(0, (int) $payload['bag_count']);
            }

            if (array_key_exists('extra_fee', $payload)) {
                $delivery->extra_fee = max(0, (float) $payload['extra_fee']);
            }

            if (!empty($payload['photo_path'])) {
                $delivery->photo_url = $payload['photo_path'];
            }

            $delivery->collected_at = now();
            $delivery->status = 'collected';
            $delivery->request_status = 'pending';
            $delivery->collector_notes = $payload['collector_notes'] ?? $delivery->collector_notes;

            $this->recalculateTotals($delivery);

            $delivery->save();

            return $delivery->fresh();
        });
    }

    public function markResidentConfirmation(WasteDelivery $delivery): array
    {
        return DB::transaction(function () use ($delivery) {
            $delivery->request_status = 'completed';
            $delivery->status = 'completed';
            $delivery->completed_at = now();
            $delivery->confirmation_status = 'confirmed';
            $delivery->save();

            $invoice = $delivery->invoice;

            if (!$invoice) {
                $invoice = $delivery->invoice()->create([
                    'service_account_id' => $delivery->service_account_id,
                    'invoice_number' => $this->generateInvoiceNumber(),
                    'issued_at' => now(),
                    'total_amount' => $delivery->total_amount,
                    'status' => 'not_paid',
                ]);
            }

            return [$delivery->fresh(), $invoice];
        });
    }

    public function markPaid(WasteDelivery $delivery): WasteDelivery
    {
        $delivery->request_status = 'paid';
        $delivery->status = 'completed';
        $delivery->save();

        return $delivery->fresh();
    }

    public function reject(WasteDelivery $delivery, string $reason): WasteDelivery
    {
        $delivery->request_status = 'rejected';
        $delivery->status = 'cancelled';
        $delivery->rejection_reason = $reason;
        $delivery->save();

        return $delivery->fresh();
    }

    public function updateCosts(WasteDelivery $delivery, int $bagCount, ?float $extraFee = null): WasteDelivery
    {
        $delivery->bag_count = max(0, $bagCount);

        if ($extraFee !== null) {
            $delivery->extra_fee = max(0, (float) $extraFee);
        }

        $this->recalculateTotals($delivery);
        $delivery->save();

        return $delivery->fresh();
    }

    protected function assertNoOutstandingRequest(int $serviceAccountId): void
    {
        $exists = WasteDelivery::query()
            ->where('service_account_id', $serviceAccountId)
            ->where('pickup_type', 'request')
            ->where(function ($q) {
                $q->whereNull('request_status')
                  ->orWhereNotIn('request_status', ['paid', 'rejected']);
            })
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'service_account_id' => 'Masih ada pengajuan pickup di luar jadwal yang belum selesai atau dibayar.',
            ]);
        }
    }

    protected function resolveExtraFee(?float $override): float
    {
        if ($override !== null) {
            return max(0, (float) $override);
        }

        $settings = AppSetting::first();

        return (float) ($settings?->off_schedule_surcharge ?? 0);
    }

    protected function resolveActivePricing(?int $wasteId, ?int $pocketSizeId): WastePricing
    {
        $today = today();

        $query = WastePricing::query()
            ->where('effective_from', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('effective_to')
                    ->orWhere('effective_to', '>=', $today);
            });

        if ($wasteId) {
            $query->where('waste_id', $wasteId);
        }

        if ($pocketSizeId) {
            $query->where('pocket_size_id', $pocketSizeId);
        }

        $pricing = $query->orderBy('price')->first();

        if (!$pricing) {
            throw ValidationException::withMessages([
                'pricing' => 'Harga kantong belum tersedia, silakan hubungi admin.',
            ]);
        }

        return $pricing;
    }

    protected function recalculateTotals(WasteDelivery $delivery): void
    {
        if (!$delivery->unit_price_snapshot) {
            throw ValidationException::withMessages([
                'unit_price_snapshot' => 'Harga kantong belum ditetapkan untuk request ini.',
            ]);
        }

        $delivery->base_amount = $delivery->bag_count * $delivery->unit_price_snapshot;
        $delivery->total_amount = $delivery->base_amount + $delivery->extra_fee;
    }

    protected function buildScheduledAt(Carbon $date, ?string $time): ?Carbon
    {
        if (!$time) {
            return $date->copy()->setTime(8, 0);
        }

        [$hour, $minute, $second] = array_pad(explode(':', $time), 3, '00');

        return $date->copy()->setTime((int) $hour, (int) $minute, (int) $second);
    }

    protected function generateInvoiceNumber(): string
    {
        $prefix = 'INV';
        $date = now()->format('Ymd');
        $lastInvoice = Invoice::whereDate('created_at', today())->latest()->first();
        $sequence = $lastInvoice
            ? (intval(substr($lastInvoice->invoice_number, -4)) + 1)
            : 1;

        return $prefix . '-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
}

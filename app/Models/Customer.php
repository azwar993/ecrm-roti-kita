<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_code',
        'full_name',
        'contact_email',
        'phone',
        'address',
        'notes',
        'email_marketing_consent',
        'consent_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'email_marketing_consent' => 'boolean',
            'consent_updated_at' => 'datetime',
        ];
    }

    /**
     * Akun login milik pelanggan, jika tersedia.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Semua pesanan milik pelanggan.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function qualifyingCompletedOrders(): HasMany
    {
        return $this->orders()
            ->where('status', Order::STATUS_COMPLETED)
            ->whereDoesntHave('payment', function (Builder $payment): void {
                $payment->where('status', Payment::STATUS_REFUNDED)
                    ->orWhereHas('ledgerEntries', function (Builder $refund): void {
                        $refund->where('entry_type', PaymentLedgerEntry::TYPE_REFUND)
                            ->whereRaw('(select coalesce(sum(refunds.amount), 0) from payment_ledger_entries as refunds where refunds.payment_id = payments.id and refunds.entry_type = ?) >= payments.amount', [PaymentLedgerEntry::TYPE_REFUND]);
                    });
            });
    }

    public function getSegmentAttribute(): string
    {
        $count = (int) ($this->qualifying_completed_orders_count ?? $this->qualifyingCompletedOrders()->count());

        return match (true) {
            $count >= 5 => 'setia',
            $count >= 2 => 'reguler',
            default => 'baru',
        };
    }

    /**
     * @return array{baru: int, reguler: int, setia: int}
     */
    public static function segmentCounts(): array
    {
        $customerSegments = self::query()
            ->select('customers.id')
            ->withCount('qualifyingCompletedOrders');
        $counts = DB::query()
            ->fromSub($customerSegments, 'customer_segments')
            ->selectRaw('SUM(CASE WHEN qualifying_completed_orders_count < ? THEN 1 ELSE 0 END) AS baru', [2])
            ->selectRaw('SUM(CASE WHEN qualifying_completed_orders_count >= ? AND qualifying_completed_orders_count < ? THEN 1 ELSE 0 END) AS reguler', [2, 5])
            ->selectRaw('SUM(CASE WHEN qualifying_completed_orders_count >= ? THEN 1 ELSE 0 END) AS setia', [5])
            ->first();

        return [
            'baru' => (int) $counts->baru,
            'reguler' => (int) $counts->reguler,
            'setia' => (int) $counts->setia,
        ];
    }

    /**
     * Semua feedback yang dikirim pelanggan.
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(Feedback::class);
    }

    public function prospects(): HasMany
    {
        return $this->hasMany(Prospect::class, 'converted_customer_id');
    }
}

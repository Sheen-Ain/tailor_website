<?php

namespace App\Models;

use App\Support\Phone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'status',
        'delivery_date',
        'total',
        'advance',
        'paid_later',
        'note',
        'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
            'delivered_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    // Finds orders by customer name or phone, receipt number (GS-0007 or 7) or order date (05-12-2026)
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $inner) use ($term) {
            $inner->whereHas('customer', fn ($customer) => $customer->search($term));

            if (preg_match('/^(?:gs[\s-]*)?0*(\d+)$/i', $term, $match)) {
                $inner->orWhere('id', (int) $match[1]);
            }

            if (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})$/', $term, $match)
                && checkdate((int) $match[2], (int) $match[1], (int) $match[3])) {
                $inner->orWhereDate('created_at', sprintf('%04d-%02d-%02d', $match[3], $match[2], $match[1]));
            }
        });
    }

    public function getBalanceAttribute(): int
    {
        return $this->total - $this->advance - $this->paid_later;
    }

    public function scopeWorkFilter(Builder $query, string $filter): Builder
    {
        $query->where('status', '!=', 'delivered');
        return match ($filter) {
            'today' => $query->whereDate('delivery_date', today()),
            'late' => $query->whereDate('delivery_date', '<', today()),
            'attention' => $query->whereDate('delivery_date', '<=', today()),
            default => $query,
        };
    }

    public function scopeOwed(Builder $query): Builder
    {
        return $query->where('status', 'delivered')->whereRaw('(total - advance - paid_later) > 0');
    }

    public function getReceiptNumberAttribute(): string
    {
        return 'GS-' . str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function getOverdueAttribute(): bool
    {
        return $this->status !== 'delivered' && $this->delivery_date->lt(today());
    }

    // WhatsApp message in Roman Urdu: 'ready' or 'owes'
    public function whatsappUrl(string $message): ?string
    {
        $number = Phone::whatsapp($this->customer->phone);

        if (! $number) {
            return null;
        }

        $text = __("whatsapp.{$message}", [
            'name' => $this->customer->name,
            'number' => $this->receipt_number,
            'balance' => number_format($this->balance),
            'date' => $this->delivery_date->format('d-m-Y'),
        ], 'en');

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }
}

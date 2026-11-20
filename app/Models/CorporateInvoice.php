<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CorporateInvoiceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CorporateInvoice extends Model
{
    protected $fillable = [
        'corporate_account_id',
        'invoice_number',
        'billing_period_start',
        'billing_period_end',
        'due_date',
        'subtotal',
        'tax_amount',
        'total_amount',
        'paid_amount',
        'status',
        'issued_at',
        'paid_at',
        'transaction_id',
        'notes',
    ];

    protected $casts = [
        'status' => CorporateInvoiceStatus::class,
        'billing_period_start' => 'date',
        'billing_period_end' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'issued_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function corporateAccount(): BelongsTo
    {
        return $this->belongsTo(CorporateAccount::class, 'corporate_account_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CorporateInvoiceItem::class, 'corporate_invoice_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    protected static function booted(): void
    {
        static::creating(static function (self $invoice): void {
            if (empty($invoice->invoice_number)) {
                $invoice->invoice_number = 'INV-'.now()->format('Ym').'-'.Str::upper(Str::random(5));
            }
        });
    }
}

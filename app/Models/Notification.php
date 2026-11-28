<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'user_id', 'type', 'title', 'body', 'data', 'related_id', 'related_type', 'is_read', 'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public static function send(
        int $userId,
        string $type,
        string $title,
        string $body = '',
        array $data = []
    ): self {
        $notification = self::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        try {
            broadcast(new \App\Events\NewNotification($notification))->toOthers();
        } catch (\Throwable) {
            // Keep silent when broadcast server is inactive
        }

        return $notification;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getTargetUrlAttribute(): string
    {
        $rawData = $this->data;
        if (is_string($rawData)) {
            $decoded = json_decode($rawData, true);
            $data = is_array($decoded) ? $decoded : [];
        } elseif (is_array($rawData)) {
            $data = $rawData;
        } else {
            $data = [];
        }

        $adId = ($this->related_type === Ad::class || $this->related_type === null ? $this->related_id : null)
            ?? ($data['ad_id'] ?? null);
        $transactionId = ($this->related_type === Transaction::class ? $this->related_id : null)
            ?? ($data['transaction_id'] ?? null);
        $vendorProfileId = ($this->related_type === VendorProfile::class ? $this->related_id : null)
            ?? ($data['vendor_profile_id'] ?? null);
        $userTargetId = ($this->related_type === User::class ? $this->related_id : null)
            ?? ($data['user_id'] ?? null);

        return match ($this->type) {
            'ad_approved', 'ad_rejected', 'pending_ad', 'new_ad', 'availability_check', 'ad_auto_hidden' => $adId ? url("/admin/ads/{$adId}/edit") : url('/admin/ads'),
            'payment_confirmed', 'payment_rejected', 'pending_payment', 'new_transaction' => $transactionId ? url("/admin/transactions/{$transactionId}/edit") : url('/admin/transactions'),
            'vendor_approved', 'vendor_rejected', 'new_vendor' => $vendorProfileId ? url("/admin/vendor-profiles/{$vendorProfileId}/edit") : url('/admin/vendor-profiles'),
            'new_contact', 'contact_log' => url('/admin/contact-logs'),
            'user_registered' => $userTargetId ? url("/admin/users/{$userTargetId}/edit") : url('/admin/users'),
            'verification_update' => url('/admin/verification-requests'),
            'report_update' => url('/admin/ad-reports'),
            'b2b_invoice' => url('/admin/corporate-invoices'),
            'room_application' => url('/admin/room-applications'),
            'contract_update', 'review_request' => url('/admin/rental-contracts'),
            'new_review' => url('/admin/reviews'),
            'weekly_digest' => url('/admin/usage-events'),
            default => url('/admin/notifications'),
        };
    }
}

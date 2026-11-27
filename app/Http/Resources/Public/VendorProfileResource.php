<?php

declare(strict_types=1);

namespace App\Http\Resources\Public;

use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorProfileResource extends JsonResource
{
    public function __construct(mixed $resource, private bool $includeWorkContact = true)
    {
        parent::__construct($resource);
    }

    /**
     * Transform public vendor profile attributes safely without leaking private docs.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $vendor = $this->resource;
        $website = is_string($vendor->website ?? null) && preg_match('#^https?://#i', $vendor->website)
            ? $vendor->website
            : null;

        $data = [
            'id' => $vendor->id,
            'user_id' => $vendor->user_id,
            'marketplace_id' => $vendor->marketplace_id,
            'vendor_type' => $vendor->vendor_type,
            'advertiser_role' => $vendor->advertiser_role instanceof BackedEnum
                ? $vendor->advertiser_role->value
                : $vendor->advertiser_role,
            'display_name' => $vendor->display_name,
            'company_name' => $vendor->company_name,
            'bio' => $vendor->bio,
            'website' => $website,
            'is_verified' => (bool) $vendor->is_verified,
            'is_direct_owner_verified' => (bool) $vendor->is_direct_owner_verified,
            'verification_level' => $vendor->verification_level instanceof BackedEnum
                ? $vendor->verification_level->value
                : $vendor->verification_level,
            'avg_rating' => $vendor->avg_rating,
            'reviews_count' => $vendor->reviews_count,
            'avg_response_minutes' => $vendor->avg_response_minutes !== null ? (int) $vendor->avg_response_minutes : null,
            'response_rate' => (int) ($vendor->response_rate ?? 0),
            'logo_url' => $vendor->logo_url,
            'user' => $vendor->relationLoaded('user') && $vendor->user
                ? [
                    'id' => $vendor->user->id,
                    'name' => $vendor->user->name,
                    'avatar_url' => $vendor->user->avatar_url,
                ]
                : null,
        ];

        if ($this->includeWorkContact) {
            $data['work_phone'] = $vendor->work_phone;
            $data['verification_status'] = $vendor->verification_status;
            $data['owner_verified_at'] = $vendor->owner_verified_at?->toISOString();
            $data['created_at'] = $vendor->created_at?->toISOString();
            $data['marketplace'] = $vendor->relationLoaded('marketplace') && $vendor->marketplace
                ? [
                    'id' => $vendor->marketplace->id,
                    'name' => $vendor->marketplace->name,
                    'slug' => $vendor->marketplace->slug,
                ]
                : null;
        }

        return $data;
    }
}

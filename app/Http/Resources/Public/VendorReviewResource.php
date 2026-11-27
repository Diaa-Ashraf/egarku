<?php

declare(strict_types=1);

namespace App\Http\Resources\Public;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VendorReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'rating' => (int) $this->rating,
            'comment' => $this->comment,
            'ad_id' => $this->ad_id,
            'is_verified_deal' => (bool) $this->is_verified_deal,
            'is_verified_interaction' => (bool) $this->is_verified_interaction,
            'created_at' => $this->created_at?->toISOString(),
            'reviewer' => $this->relationLoaded('reviewer') && $this->reviewer
                ? [
                    'id' => $this->reviewer->id,
                    'name' => $this->reviewer->name,
                    'avatar_url' => $this->reviewer->avatar_url,
                ]
                : null,
        ];
    }
}

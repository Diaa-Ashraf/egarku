<?php

declare(strict_types=1);

namespace App\Http\Resources\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdAvailabilityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'last_availability_confirmed_at' => $this->last_availability_confirmed_at?->toIso8601String(),
            'availability_prompted_at' => $this->availability_prompted_at?->toIso8601String(),
            'auto_hidden_at' => $this->auto_hidden_at?->toIso8601String(),
        ];
    }
}

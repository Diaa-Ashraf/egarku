<?php

declare(strict_types=1);

namespace App\Http\Requests\RoomRental;

use Illuminate\Foundation\Http\FormRequest;

class RespondRoomApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'host_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}

<?php

namespace App\Modules\Users\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'favorite_event_types'   => ['sometimes', 'array'],
            'favorite_event_types.*' => ['string', 'max:50'],
            'default_search_radius'  => ['sometimes', 'integer', 'min:1', 'max:100'],
            'default_transport_mode' => ['sometimes', Rule::in(['walking', 'cycling', 'driving', 'transit'])],
        ];
    }
}

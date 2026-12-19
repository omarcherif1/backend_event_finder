<?php

namespace App\Modules\Events\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autorisation gérée via EventPolicy dans le controller
    }

    /**
     * Toutes les règles sont en sometimes pour permettre les mises à jour partielles.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'title'        => ['sometimes', 'string', 'max:255'],
            'description'  => ['sometimes', 'nullable', 'string', 'max:5000'],
            'type'         => ['sometimes', 'string', 'in:techno,jazz,hip_hop,live,cocktail,soiree,concert,autre'],
            'cover'        => ['sometimes', 'nullable', 'string'],
            'start_at'     => ['sometimes', 'date', 'after_or_equal:now'],
            'end_at'       => ['sometimes', 'nullable', 'date', 'after:start_at'],
            'price'        => ['sometimes', 'numeric', 'min:0'],
            'is_free'      => ['sometimes', 'boolean'],
            'capacity'     => ['sometimes', 'nullable', 'integer', 'min:1'],
            'is_published' => ['sometimes', 'boolean'],
            'tags'         => ['sometimes', 'nullable', 'array'],
            'tags.*'       => ['string', 'max:50'],
        ];
    }
}

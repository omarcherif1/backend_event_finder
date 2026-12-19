<?php

namespace App\Modules\Events\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autorisation gérée via EventPolicy dans le controller
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'place_id'    => ['required', 'uuid', 'exists:places,id'],
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'type'        => ['required', 'string', 'in:techno,jazz,hip_hop,live,cocktail,soiree,concert,autre'],
            'cover'       => ['nullable', 'string'],           // base64
            'start_at'    => ['required', 'date', 'after:now'],
            'end_at'      => ['nullable', 'date', 'after:start_at'],
            'price'       => ['required_if:is_free,false', 'numeric', 'min:0'],
            'is_free'     => ['required', 'boolean'],
            'capacity'    => ['nullable', 'integer', 'min:1'],
            'is_published'=> ['sometimes', 'boolean'],
            'tags'        => ['nullable', 'array'],
            'tags.*'      => ['string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in'            => 'Type must be one of: techno, jazz, hip_hop, live, cocktail, soiree, concert, autre.',
            'start_at.after'     => 'Event start date must be in the future.',
            'end_at.after'       => 'End date must be after start date.',
            'price.required_if'  => 'Price is required for paid events.',
        ];
    }
}

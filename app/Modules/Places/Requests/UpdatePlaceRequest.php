<?php

namespace App\Modules\Places\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autorisation gérée via PlacePolicy dans le controller
    }

    /**
     * Toutes les règles sont en sometimes/nullable pour permettre les mises à jour partielles.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name'        => ['sometimes', 'string', 'max:255'],
            'type'        => ['sometimes', 'string', 'in:bar,lounge,restaurant,boite_de_nuit,club,rooftop,autre'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'address'     => ['sometimes', 'string', 'max:500'],
            'city'        => ['sometimes', 'string', 'max:100'],
            'lat'         => ['sometimes', 'numeric', 'between:-90,90'],
            'lng'         => ['sometimes', 'numeric', 'between:-180,180'],
            'logo'        => ['sometimes', 'nullable', 'string'],
            'cover'       => ['sometimes', 'nullable', 'string'],
            'is_active'   => ['sometimes', 'boolean'],
        ];
    }
}

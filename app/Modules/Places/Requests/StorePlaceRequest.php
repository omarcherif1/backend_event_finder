<?php

namespace App\Modules\Places\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlaceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autorisation gérée via PlacePolicy dans le controller
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'type'        => ['required', 'string', 'in:bar,lounge,restaurant,boite_de_nuit,club,rooftop,autre'],
            'description' => ['nullable', 'string', 'max:2000'],
            'address'     => ['required', 'string', 'max:500'],
            'city'        => ['required', 'string', 'max:100'],
            'lat'         => ['required', 'numeric', 'between:-90,90'],
            'lng'         => ['required', 'numeric', 'between:-180,180'],
            'logo'        => ['nullable', 'string'],  // base64
            'cover'       => ['nullable', 'string'],  // base64
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.in'         => 'Type must be one of: bar, lounge, restaurant, boite_de_nuit, club, rooftop, autre.',
            'lat.between'     => 'Latitude must be between -90 and 90.',
            'lng.between'     => 'Longitude must be between -180 and 180.',
        ];
    }
}

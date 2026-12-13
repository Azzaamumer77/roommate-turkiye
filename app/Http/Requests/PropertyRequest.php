<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyRequest extends FormRequest
{
    public const FURNISHED = ['none', 'partial', 'full'];

    public const HEATING = ['central', 'combi', 'air_conditioner', 'stove', 'other', 'none'];

    /** Authorisation is done by PropertyPolicy in the controller. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $count = ['required', 'integer', 'min:0', 'max:50'];

        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:5000'],
            'property_type_id' => ['required', 'integer', Rule::exists('property_types', 'id')->where('is_active', true)],
            'province_id' => ['required', 'integer', Rule::exists('provinces', 'id')->where('is_active', true)],
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')->where('province_id', $this->integer('province_id'))],
            'neighborhood_id' => ['nullable', 'integer', Rule::exists('neighborhoods', 'id')->where('district_id', $this->integer('district_id'))],
            'neighborhood_name' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            // Bounding box of Türkiye.
            'latitude' => ['nullable', 'numeric', 'between:35.5,42.5', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:25.5,45', 'required_with:latitude'],
            'total_rooms' => ['required', 'integer', 'min:1', 'max:50'],
            'bedrooms' => $count,
            'bathrooms' => $count,
            'floor' => ['nullable', 'integer', 'between:-3,100'],
            'furnished' => ['required', Rule::in(self::FURNISHED)],
            'heating' => ['required', Rule::in(self::HEATING)],
            'amenities' => ['array'],
            'amenities.*' => ['integer', Rule::exists('amenities', 'id')->where('scope', 'property')],
            'house_rules' => ['array'],
            'house_rules.*' => ['integer', 'exists:house_rules,id'],
            'universities' => ['array', 'max:10'],
            'universities.*' => ['integer', 'exists:universities,id'],
        ];
    }

    /** @return array<string, mixed> the columns, without the related lists */
    public function attributesForProperty(): array
    {
        $data = collect($this->validated())->except(['amenities', 'house_rules', 'universities']);

        // A chosen neighbourhood replaces a typed one.
        return $data->merge([
            'neighborhood_id' => $data->get('neighborhood_id'),
            'neighborhood_name' => $data->get('neighborhood_id') ? null : $data->get('neighborhood_name'),
        ])->all();
    }
}

<?php

namespace App\Http\Requests;

use App\Domains\Reference\Models\ListingType;
use App\Support\Locales;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $money = ['numeric', 'decimal:0,2', 'min:0', 'max:10000000'];
        $editing = $this->route('listing') !== null;
        $propertyId = $this->route('listing')->property_id ?? $this->integer('property_id');

        return [
            'property_id' => [$editing ? 'exclude' : 'required', 'integer', 'exists:properties,id'],
            'listing_type_id' => ['required', 'integer', Rule::exists('listing_types', 'id')->where('is_active', true)],
            'room_id' => ['nullable', 'integer', Rule::exists('rooms', 'id')->where('property_id', $propertyId)],
            'bed_id' => ['nullable', 'integer', Rule::exists('beds', 'id')->where('room_id', $this->integer('room_id'))],
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'text_locale' => ['required', Rule::in(Locales::codes())],
            'rent' => ['required', ...$money, 'min:1'],
            'deposit' => ['required', ...$money],
            'commission' => ['required', ...$money],
            'bills_included' => ['required', 'boolean'],
            'available_from' => ['required', 'date_format:Y-m-d', ...($editing ? [] : ['after_or_equal:today'])],
            'min_stay_months' => ['required', 'integer', 'between:1,60'],
            'gender_preference' => ['required', Rule::in(['any', 'female', 'male'])],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9 ]{10,19}$/'],
        ];
    }

    /**
     * The kind of offer decides which unit must be chosen.
     *
     * @return list<Closure>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $type = ListingType::findOrFail($this->integer('listing_type_id'))->code;
            $room = $this->filled('room_id');
            $bed = $this->filled('bed_id');

            $valid = match ($type) {
                'apartment', 'studio' => ! $room && ! $bed,
                'private_room', 'shared_room' => $room && ! $bed,
                'bed_space' => $room && $bed,
                'dormitory' => $room,
                default => true,
            };

            if (! $valid) {
                $validator->errors()->add('room_id', __('ui')['rule.unit_for_type']);
            }
        }];
    }
}

<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PropertyRequest extends FormRequest
{
    public const FURNISHED = ['none', 'partial', 'full'];

    public const HEATING = ['central', 'combi', 'air_conditioner', 'stove', 'other', 'none'];

    /** Authorisation is done by PropertyPolicy in the controller. */
    public function authorize(): bool
    {
        return true;
    }

    /** Request field => [category of the counts, table of the choices]. */
    private const RESIDENT_LISTS = [
        'resident_universities' => ['university', 'universities'],
        'resident_nationalities' => ['nationality', 'nationalities'],
        'resident_languages' => ['language', 'languages'],
    ];

    /** Rows left completely blank are ignored. */
    protected function prepareForValidation(): void
    {
        foreach (array_keys(self::RESIDENT_LISTS) as $field) {
            if (is_array($this->input($field))) {
                $this->merge([$field => array_values(array_filter(
                    $this->input($field),
                    fn ($row) => ! is_array($row) || filled($row['id'] ?? null) || filled($row['count'] ?? null),
                ))]);
            }
        }
    }

    /** @return array<string, mixed> */
    private function residentRules(): array
    {
        $rules = ['residents_total' => ['nullable', 'integer', 'min:0', 'max:200']];

        foreach (self::RESIDENT_LISTS as $field => [, $table]) {
            $rules[$field] = ['array', 'max:30'];
            $rules["$field.*.id"] = ['required', 'distinct', function (string $attribute, mixed $value, Closure $fail) use ($table) {
                if ($value !== 'other' && ! DB::table($table)->where('id', (int) $value)->exists()) {
                    $fail(__('validation.exists', ['attribute' => $attribute]));
                }
            }];
            $rules["$field.*.count"] = ['required', 'integer', 'min:1', 'max:200'];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $ui = __('ui');
        $messages = [];

        foreach (array_keys(self::RESIDENT_LISTS) as $field) {
            $messages["$field.*.id.required"] = $ui['rule.residents_incomplete'];
            $messages["$field.*.count.required"] = $ui['rule.residents_incomplete'];
            $messages["$field.*.count.min"] = $ui['rule.residents_incomplete'];
            $messages["$field.*.id.distinct"] = $ui['rule.residents_duplicate'];
        }

        return $messages;
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $ui = __('ui');
            $total = $this->input('residents_total');

            foreach (self::RESIDENT_LISTS as $field => [$category]) {
                $rows = $this->input($field, []);

                if ($rows !== [] && blank($total)) {
                    $validator->errors()->add('residents_total', $ui['rule.residents_total_required']);

                    return;
                }
                foreach ($rows as $i => $row) {
                    if ((int) $row['count'] > (int) $total) {
                        $validator->errors()->add("$field.$i.count", $ui['rule.residents_over_total']);
                    }
                }
                // One university and one nationality each; languages may overlap.
                if ($category !== 'language' && array_sum(array_column($rows, 'count')) > (int) $total) {
                    $validator->errors()->add($field, $ui['rule.residents_sum']);
                }
            }
        }];
    }

    /** @return list<array{category: string, reference_id: int|null, residents: int}> */
    public function residentRows(): array
    {
        $rows = [];

        foreach (self::RESIDENT_LISTS as $field => [$category]) {
            foreach ($this->validated($field, []) as $row) {
                $rows[] = [
                    'category' => $category,
                    'reference_id' => $row['id'] === 'other' ? null : (int) $row['id'],
                    'residents' => (int) $row['count'],
                ];
            }
        }

        return $rows;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $count = ['required', 'integer', 'min:0', 'max:50'];

        return [
            ...$this->residentRules(),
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
        $data = collect($this->validated())->except(['amenities', 'house_rules', 'universities', 'residents_total', ...array_keys(self::RESIDENT_LISTS)]);

        // A chosen neighbourhood replaces a typed one.
        return $data->merge([
            'neighborhood_id' => $data->get('neighborhood_id'),
            'neighborhood_name' => $data->get('neighborhood_id') ? null : $data->get('neighborhood_name'),
        ])->all();
    }
}

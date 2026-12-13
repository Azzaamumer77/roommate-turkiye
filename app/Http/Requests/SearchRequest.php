<?php

namespace App\Http\Requests;

use App\Domains\Preview\PreviewCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Deliberately not auto-validating: a shared search link with a bad value
 * should drop that value and still show results.
 */
class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function validateResolved(): void {}

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $money = ['integer', 'min:0', 'max:10000000'];
        $text = ['string', 'max:100'];

        return [
            'province' => $text,
            'district' => $text,
            'neighborhood' => $text,
            'category' => [Rule::in(PreviewCatalog::CATEGORIES)],
            'gender' => [Rule::in(['male', 'female', 'mixed'])],
            'university' => ['string', Rule::in(array_keys(PreviewCatalog::UNIVERSITIES))],
            'rent_min' => $money,
            'rent_max' => $money,
            'deposit_max' => $money,
            'commission_max' => $money,
            'match_min' => ['integer', 'between:0,100'],
            'available_by' => ['date_format:Y-m-d'],
            'bills_included' => ['boolean'],
            'furnished' => ['boolean'],
            'sort' => [Rule::in(['newest', 'price_asc', 'price_desc', 'match'])],
            'view' => [Rule::in(['list', 'map'])],
        ];
    }

    /** @return array<string, mixed> only the values that are present and valid */
    public function filters(): array
    {
        $input = array_filter(
            $this->only(array_keys($this->rules())),
            fn ($value) => is_scalar($value) && $value !== '',
        );
        $invalid = Validator::make($input, $this->rules())->errors()->keys();

        return array_diff_key($input, array_flip($invalid));
    }
}

<?php

namespace App\Http\Requests;

use App\Domains\Messaging\Models\Inquiry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InquiryRequest extends FormRequest
{
    /** Who may contact whom is decided by the Inquiries service. */
    public function authorize(): bool
    {
        return true;
    }

    /** Plain text only: control and direction-override characters are removed. */
    public static function clean(string $text): string
    {
        $text = str_replace("\r\n", "\n", $text);

        return trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $text));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('message'))) {
            $this->merge(['message' => self::clean($this->input('message'))]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Inquiry::TYPES)],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ()-]{7,20}$/'],
            'phone_on_whatsapp' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $ui = __('ui');

        return [
            'message.required' => $ui['inquiry.message_length'],
            'message.min' => $ui['inquiry.message_length'],
            'message.max' => $ui['inquiry.message_length'],
            'phone.regex' => $ui['inquiry.phone_format'],
        ];
    }
}

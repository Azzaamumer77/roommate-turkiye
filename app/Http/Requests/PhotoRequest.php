<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** First checks only. PhotoProcessor then decodes the actual image. */
class PhotoRequest extends FormRequest
{
    /** Authorisation is done by PropertyPolicy in the controller. */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'photo' => [
                'required', 'file', 'max:'.config('media.max_kilobytes'),
                'extensions:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
            ],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $ui = __('ui');

        return [
            'photo.required' => $ui['media.failed'],
            'photo.file' => $ui['media.failed'],
            'photo.uploaded' => $ui['media.failed'],
            'photo.max' => $ui['media.too_large'],
            'photo.extensions' => $ui['media.type'],
            'photo.mimetypes' => $ui['media.type'],
        ];
    }
}

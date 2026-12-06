<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ProfilePhotoRequest extends FormRequest
{
    /**
     * Largest accepted upload, in kilobytes (2 MB).
     */
    public const MAX_KILOBYTES = 2048;

    /**
     * Get the validation rules that apply to the request.
     *
     * The pixel limit bounds the memory needed to resize the photo.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'photo' => [
                'bail',
                'required',
                'file',
                'mimes:jpg,jpeg,png',
                'extensions:jpg,jpeg,png',
                'max:'.self::MAX_KILOBYTES,
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'photo.required' => __('Choose a photo to upload.'),
            'photo.uploaded' => __('The photo may not be larger than 2 MB.'),
            'photo.mimes' => __('Upload a JPG or PNG photo.'),
            'photo.extensions' => __('Upload a JPG or PNG photo.'),
            'photo.max' => __('The photo may not be larger than 2 MB.'),
            'photo.dimensions' => __('The photo may not be wider or taller than 6000 pixels.'),
        ];
    }
}

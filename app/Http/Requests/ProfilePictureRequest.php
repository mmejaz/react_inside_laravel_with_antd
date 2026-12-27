<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProfilePictureRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'picture' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'picture.mimes' => 'The picture must be a JPG, PNG or WebP file.',
            'picture.max' => 'The picture must be 2 MB or smaller.',
            // PHP itself refused it, because of upload_max_filesize.
            'picture.uploaded' => 'The picture must be 2 MB or smaller.',
        ];
    }
}

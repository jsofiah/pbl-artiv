<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SupportSendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:2000'],
            'attachment' => [
                'nullable',
                'file',
                'max:5120', // 5 MB
                'mimes:jpg,jpeg,png,webp,pdf,zip,doc,docx,txt',
            ],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            $hasBody = filled($this->input('body'));
            $hasFile = $this->hasFile('attachment');

            if (! $hasBody && ! $hasFile) {
                $v->errors()->add('body', 'Tulis pesan atau lampirkan file.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'attachment.mimes' => 'Format file tidak didukung. Gunakan JPG, PNG, WEBP, PDF, ZIP, DOC, DOCX, atau TXT.',
            'attachment.max'   => 'Ukuran file maksimal 5 MB.',
        ];
    }
}
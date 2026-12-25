<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class QuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'genre_id' => ['required', 'integer', 'exists:genres,id'],
            'question_text' => ['required', 'string'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'correct_choice_no' => ['required', 'integer', 'between:1,4'],
            'explanation' => ['nullable', 'string'],
            'is_hidden' => ['required', 'boolean'],
            'choices' => ['required', 'array', 'size:4'],
            'choices.*' => ['required', 'string'],
        ];

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $rules['remove_image'] = ['nullable', 'boolean'];
        }

        return $rules;
    }
}
<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Category::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim((string) $this->input('title', '')),
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Введите название категории.',
            'title.min' => 'Название категории должно содержать не менее 3 символов.',
            'title.max' => 'Название категории не должно превышать 255 символов.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $title = (string) $this->input('title', '');
                if ($title === '') {
                    return;
                }

                $normalized = Category::normalize($title);
                if (Category::query()->where('normalized_title', $normalized)->exists()) {
                    $validator->errors()->add('title', 'Категория с таким названием уже существует.');
                }
            },
        ];
    }
}

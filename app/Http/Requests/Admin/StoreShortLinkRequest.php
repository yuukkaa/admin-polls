<?php

namespace App\Http\Requests\Admin;

use App\Models\ShortLink;
use App\Support\DateTimeHelper;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ShortLink::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:64'],
            'max_responses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'password' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Введите название ссылки.',
            'name.max' => 'Название ссылки не должно превышать 64 символа.',
            'max_responses.integer' => 'Лимит прохождений должен быть целым числом.',
            'max_responses.min' => 'Лимит прохождений должен быть не менее 1.',
            'expires_at.date' => 'Укажите корректную дату и время окончания.',
            'password.max' => 'Пароль не должен превышать 100 символов.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->filled('expires_at')) {
                    return;
                }

                try {
                    $expiresUtc = DateTimeHelper::parseInputToUtc($this->string('expires_at')->toString());
                    if ($expiresUtc !== null && $expiresUtc->lessThanOrEqualTo(CarbonImmutable::now('UTC'))) {
                        $validator->errors()->add('expires_at', 'Срок действия ссылки должен быть в будущем.');
                    }
                } catch (\Throwable) {
                    // Already validated by date rule
                }
            },
        ];
    }
}

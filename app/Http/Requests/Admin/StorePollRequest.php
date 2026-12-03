<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesPollQuestions;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePollRequest extends FormRequest
{
    use ValidatesPollQuestions;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Poll::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'description' => ['required', 'string', 'max:2000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'questions' => ['required', 'array', 'min:1'],
            'questions.*.type' => ['required', 'string', Rule::in(Question::TYPES)],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['nullable', 'boolean'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.scale_max' => ['nullable', 'integer'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.text' => ['nullable', 'string', 'max:128'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Введите заголовок опроса.',
            'title.min' => 'Заголовок опроса должен содержать минимум 3 символа.',
            'title.max' => 'Заголовок опроса не должен превышать 255 символов.',
            'description.required' => 'Введите описание опроса.',
            'description.max' => 'Описание не должно превышать 2000 символов.',
            'category_id.required' => 'Выберите категорию.',
            'category_id.exists' => 'Выбранная категория не существует.',
            'questions.required' => 'Добавьте хотя бы один вопрос.',
            'questions.min' => 'Добавьте хотя бы один вопрос.',
            'questions.*.type.required' => 'Укажите тип вопроса.',
            'questions.*.type.in' => 'Недопустимый тип вопроса.',
            'questions.*.text.required' => 'Введите текст вопроса.',
            'questions.*.text.min' => 'Текст вопроса должен содержать минимум 3 символа.',
            'questions.*.text.max' => 'Текст вопроса не должен превышать 255 символов.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validatePollDatesAndQuestions($validator);
            },
        ];
    }
}

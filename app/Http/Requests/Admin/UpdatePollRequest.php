<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesPollQuestions;
use App\Models\Poll;
use App\Models\Question;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdatePollRequest extends FormRequest
{
    use ValidatesPollQuestions;

    public function authorize(): bool
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');

        return $this->user()?->can('update', $poll) ?? false;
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
            'questions.*.id' => ['nullable', 'integer'],
            'questions.*.type' => ['required', 'string', Rule::in(Question::TYPES)],
            'questions.*.text' => ['required', 'string', 'min:3', 'max:255'],
            'questions.*.is_required' => ['nullable', 'boolean'],
            'questions.*.sort_order' => ['nullable', 'integer', 'min:1'],
            'questions.*.min_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.max_choices' => ['nullable', 'integer', 'min:1', 'max:6'],
            'questions.*.scale_max' => ['nullable', 'integer'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*.id' => ['nullable', 'integer'],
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
                $this->validateEditStateRestrictions($validator);
            },
        ];
    }

    private function validateEditStateRestrictions(Validator $validator): void
    {
        /** @var Poll $poll */
        $poll = $this->route('poll');
        $poll->loadMissing('questions.options');

        if ($poll->isDraft()) {
            return;
        }

        $hasResponses = $poll->responses()->exists();

        if ($hasResponses && (int) $this->input('category_id') !== (int) $poll->category_id) {
            $validator->errors()->add('category_id', 'Нельзя менять категорию опроса после получения ответов.');
        }

        $submittedQuestions = $this->input('questions', []);
        if (! is_array($submittedQuestions)) {
            return;
        }

        $existingQuestions = $poll->questions->keyBy('id');

        if (count($submittedQuestions) !== $existingQuestions->count()) {
            $validator->errors()->add('questions', 'В опубликованном или закрытом опросе нельзя добавлять или удалять вопросы.');

            return;
        }

        $seenQuestionIds = [];
        foreach ($submittedQuestions as $qIndex => $qData) {
            if (! is_array($qData)) {
                continue;
            }

            $qId = isset($qData['id']) ? (int) $qData['id'] : 0;
            $existingQ = $existingQuestions->get($qId);

            if (! $existingQ || isset($seenQuestionIds[$qId])) {
                $validator->errors()->add("questions.{$qIndex}", 'В опубликованном или закрытом опросе нельзя добавлять или удалять вопросы.');

                continue;
            }
            $seenQuestionIds[$qId] = true;

            if (($qData['type'] ?? '') !== $existingQ->type) {
                $validator->errors()->add("questions.{$qIndex}.type", 'Нельзя менять тип вопроса в опубликованном или закрытом опросе.');
            }

            $submittedRequired = (bool) ($qData['is_required'] ?? false);
            if ($submittedRequired !== (bool) $existingQ->is_required) {
                $validator->errors()->add("questions.{$qIndex}.is_required", 'Нельзя менять обязательность вопроса в опубликованном или закрытом опросе.');
            }

            if ($hasResponses && isset($qData['sort_order']) && (int) $qData['sort_order'] !== (int) $existingQ->sort_order) {
                $validator->errors()->add("questions.{$qIndex}.sort_order", 'Нельзя менять порядок вопросов после получения ответов.');
            }

            if ($existingQ->type === Question::TYPE_MULTIPLE) {
                if ((int) ($qData['min_choices'] ?? 0) !== (int) $existingQ->min_choices) {
                    $validator->errors()->add("questions.{$qIndex}.min_choices", 'Нельзя менять min в опубликованном или закрытом опросе.');
                }
                if ((int) ($qData['max_choices'] ?? 0) !== (int) $existingQ->max_choices) {
                    $validator->errors()->add("questions.{$qIndex}.max_choices", 'Нельзя менять max в опубликованном или закрытом опросе.');
                }
            }

            if ($existingQ->type === Question::TYPE_SCALE) {
                if ((int) ($qData['scale_max'] ?? 0) !== (int) $existingQ->scale_max) {
                    $validator->errors()->add("questions.{$qIndex}.scale_max", 'Нельзя менять параметр шкалы N в опубликованном или закрытом опросе.');
                }
            }

            if ($existingQ->hasOptions()) {
                $submittedOptions = isset($qData['options']) && is_array($qData['options']) ? $qData['options'] : [];
                $existingOptions = $existingQ->options->keyBy('id');

                if (count($submittedOptions) !== $existingOptions->count()) {
                    $validator->errors()->add("questions.{$qIndex}.options", 'В опубликованном или закрытом опросе нельзя добавлять или удалять варианты ответа.');

                    continue;
                }

                $seenOptionIds = [];
                foreach ($submittedOptions as $oIndex => $optData) {
                    $optId = is_array($optData) && isset($optData['id']) ? (int) $optData['id'] : 0;
                    if (! $existingOptions->has($optId) || isset($seenOptionIds[$optId])) {
                        $validator->errors()->add("questions.{$qIndex}.options.{$oIndex}", 'В опубликованном или закрытом опросе нельзя добавлять или удалять варианты ответа.');
                    }
                    $seenOptionIds[$optId] = true;
                }
            }
        }
    }
}

<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Models\Question;
use App\Models\QuestionOption;
use Illuminate\Validation\Validator;

trait ValidatesPollQuestions
{
    protected function validatePollDatesAndQuestions(Validator $validator): void
    {
        $startsAt = $this->input('starts_at');
        $endsAt = $this->input('ends_at');

        if (! empty($startsAt) && ! empty($endsAt)) {
            try {
                $start = \App\Support\DateTimeHelper::parseInputToUtc((string) $startsAt);
                $end = \App\Support\DateTimeHelper::parseInputToUtc((string) $endsAt);
                if ($start !== null && $end !== null && $end->lessThanOrEqualTo($start)) {
                    $validator->errors()->add('ends_at', 'Дата окончания должна быть строго позже даты начала.');
                }
            } catch (\Throwable) {
                // Invalid datetime format is already caught by date rules
            }
        }

        $questions = $this->input('questions');
        if (! is_array($questions) || count($questions) < 1) {
            return;
        }

        foreach ($questions as $qIndex => $q) {
            if (! is_array($q)) {
                continue;
            }

            $type = $q['type'] ?? '';
            $options = isset($q['options']) && is_array($q['options']) ? $q['options'] : [];

            if (in_array($type, [Question::TYPE_SINGLE, Question::TYPE_MULTIPLE], true)) {
                $optCount = count($options);
                if ($optCount < 2 || $optCount > 6) {
                    $validator->errors()->add(
                        "questions.{$qIndex}.options",
                        'Для этого типа вопроса должно быть от 2 до 6 вариантов ответа.'
                    );
                }

                $seen = [];
                foreach ($options as $oIndex => $opt) {
                    $text = is_array($opt) ? trim((string) ($opt['text'] ?? '')) : trim((string) $opt);
                    if ($text === '') {
                        $validator->errors()->add(
                            "questions.{$qIndex}.options.{$oIndex}.text",
                            'Введите текст варианта ответа.'
                        );
                        continue;
                    }

                    if (mb_strlen($text, 'UTF-8') > 128) {
                        $validator->errors()->add(
                            "questions.{$qIndex}.options.{$oIndex}.text",
                            'Вариант ответа не должен превышать 128 символов.'
                        );
                    }

                    $norm = QuestionOption::normalize($text);
                    if (isset($seen[$norm])) {
                        $validator->errors()->add(
                            "questions.{$qIndex}.options.{$oIndex}.text",
                            'Варианты ответа в одном вопросе должны быть уникальными (без учёта регистра).'
                        );
                    }
                    $seen[$norm] = true;
                }

                if ($type === Question::TYPE_MULTIPLE) {
                    $min = $q['min_choices'] ?? null;
                    $max = $q['max_choices'] ?? null;

                    if (! is_numeric($min) || (int) $min < 1) {
                        $validator->errors()->add(
                            "questions.{$qIndex}.min_choices",
                            'Укажите корректное минимальное количество вариантов (от 1).'
                        );
                    }
                    if (! is_numeric($max) || (int) $max < 1) {
                        $validator->errors()->add(
                            "questions.{$qIndex}.max_choices",
                            'Укажите корректное максимальное количество вариантов.'
                        );
                    }
                    if (is_numeric($min) && is_numeric($max)) {
                        $minInt = (int) $min;
                        $maxInt = (int) $max;
                        if ($minInt > $maxInt) {
                            $validator->errors()->add(
                                "questions.{$qIndex}.max_choices",
                                'Максимум не может быть меньше минимума.'
                            );
                        }
                        if ($optCount > 0 && $maxInt > $optCount) {
                            $validator->errors()->add(
                                "questions.{$qIndex}.max_choices",
                                'Максимум не может превышать количество вариантов ответа.'
                            );
                        }
                    }
                }
            } elseif ($type === Question::TYPE_SCALE) {
                $scaleMax = $q['scale_max'] ?? null;
                if (! is_numeric($scaleMax) || ! in_array((int) $scaleMax, [5, 10], true)) {
                    $validator->errors()->add(
                        "questions.{$qIndex}.scale_max",
                        'Для шкалы выберите значение N равное 5 или 10.'
                    );
                }
            }
        }
    }
}

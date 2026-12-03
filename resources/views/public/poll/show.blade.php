@extends('layouts.public')

@section('title', $poll->title)

@section('content')
<div class="card">
    @if($poll->category)
        <div class="category-pill">{{ $poll->category->title }}</div>
    @endif
    <h1>{{ $poll->title }}</h1>
    <p class="description">{{ $poll->description }}</p>
</div>

@if($errors->any())
    <div class="alert-danger">
        <strong>Пожалуйста, исправьте ошибки в форме:</strong>
        <ul style="margin: 6px 0 0 18px; padding: 0;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="public-poll-form" method="POST" action="{{ route('public.poll.submit', ['code' => $link->code]) }}">
    @csrf
    <input type="hidden" name="form_token" value="{{ $formToken }}">

    @foreach($poll->questions as $q)
        @php
            $qKey = "answers.{$q->id}";
            $oldVal = old($qKey);
        @endphp
        <div class="question-card" data-question-id="{{ $q->id }}" data-type="{{ $q->type }}" data-required="{{ $q->is_required ? '1' : '0' }}" data-min="{{ $q->min_choices ?? 1 }}" data-max="{{ $q->max_choices ?? 6 }}">
            <div class="question-title">
                {{ $loop->iteration }}. {{ $q->text }}
                @if($q->is_required)
                    <span class="required-mark" title="Обязательный вопрос">*</span>
                @endif
            </div>

            @if($q->type === 'multiple')
                <div class="question-hint">Выберите от {{ $q->min_choices }} до {{ $q->max_choices }} вариантов</div>
            @elseif($q->type === 'scale')
                <div class="question-hint">Оценка от 1 до {{ $q->scale_max }}</div>
            @elseif($q->type === 'text')
                <div class="question-hint">Максимум 500 символов</div>
            @endif

            @if($q->type === 'single')
                @foreach($q->options as $option)
                    <label class="option-item">
                        <input
                            type="radio"
                            name="answers[{{ $q->id }}]"
                            value="{{ $option->id }}"
                            @checked((string) $oldVal === (string) $option->id)
                        >
                        <span>{{ $option->text }}</span>
                    </label>
                @endforeach
            @elseif($q->type === 'multiple')
                @php $oldArray = is_array($oldVal) ? array_map('strval', $oldVal) : []; @endphp
                @foreach($q->options as $option)
                    <label class="option-item">
                        <input
                            type="checkbox"
                            name="answers[{{ $q->id }}][]"
                            value="{{ $option->id }}"
                            @checked(in_array((string) $option->id, $oldArray, true))
                        >
                        <span>{{ $option->text }}</span>
                    </label>
                @endforeach
            @elseif($q->type === 'scale')
                <div class="scale-row">
                    @for($i = 1; $i <= $q->scale_max; $i++)
                        <label class="scale-pill">
                            <input
                                type="radio"
                                name="answers[{{ $q->id }}]"
                                value="{{ $i }}"
                                @checked((string) $oldVal === (string) $i)
                            >
                            {{ $i }}
                        </label>
                    @endfor
                </div>
            @elseif($q->type === 'text')
                <textarea
                    name="answers[{{ $q->id }}]"
                    rows="3"
                    maxlength="500"
                    class="form-control"
                    placeholder="Введите ваш ответ..."
                >{{ is_string($oldVal) ? $oldVal : '' }}</textarea>
            @endif

            @error($qKey)
                <div class="error-text">{{ $message }}</div>
            @enderror
        </div>
    @endforeach

    <div style="text-align: right; margin-top: 16px;">
        <button id="submit-poll-btn" type="submit" class="btn">Завершить опрос</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('public-poll-form');
    const submitBtn = document.getElementById('submit-poll-btn');
    if (!form || !submitBtn) return;

    function isQuestionAnswered(card) {
        const type = card.dataset.type;
        if (type === 'single' || type === 'scale') {
            return card.querySelector('input[type="radio"]:checked') !== null;
        }
        if (type === 'multiple') {
            const min = parseInt(card.dataset.min || '1', 10);
            const checked = card.querySelectorAll('input[type="checkbox"]:checked').length;
            return checked >= min;
        }
        if (type === 'text') {
            const ta = card.querySelector('textarea');
            return ta && ta.value.trim().length > 0;
        }
        return true;
    }

    function updateSubmitState() {
        const cards = form.querySelectorAll('.question-card[data-required="1"]');
        let allValid = true;
        cards.forEach(function (card) {
            if (!isQuestionAnswered(card)) {
                allValid = false;
            }
        });
        submitBtn.disabled = !allValid;
    }

    form.addEventListener('change', updateSubmitState);
    form.addEventListener('input', updateSubmitState);
    updateSubmitState();
})();
</script>
@endpush

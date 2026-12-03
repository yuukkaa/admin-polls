@php
    $isEdit = isset($poll) && $poll->exists;
    $isDraft = ! $isEdit || $poll->isDraft();
    $hasResponses = $hasResponses ?? false;
    $readOnly = $readOnly ?? false;
    $canEditStructure = ! $readOnly && $isDraft;
    $canEditCategoryAndOrder = ! $readOnly && ! $hasResponses;

    $initialQuestions = old('questions');
    if ($initialQuestions === null) {
        if ($isEdit) {
            $initialQuestions = $poll->questions->map(function ($q) {
                return [
                    'id' => $q->id,
                    'type' => $q->type,
                    'text' => $q->text,
                    'is_required' => $q->is_required ? 1 : 0,
                    'sort_order' => $q->sort_order,
                    'min_choices' => $q->min_choices ?? 1,
                    'max_choices' => $q->max_choices ?? 2,
                    'scale_max' => $q->scale_max ?? 5,
                    'options' => $q->options->map(fn ($o) => [
                        'id' => $o->id,
                        'text' => $o->text,
                    ])->values()->all(),
                ];
            })->values()->all();
        } else {
            $initialQuestions = [[
                'id' => null,
                'type' => 'single',
                'text' => '',
                'is_required' => 1,
                'sort_order' => 1,
                'min_choices' => 1,
                'max_choices' => 2,
                'scale_max' => 5,
                'options' => [['id' => null, 'text' => ''], ['id' => null, 'text' => '']],
            ]];
        }
    }
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <strong>Проверьте форму на ошибки:</strong>
        <ul style="margin: 6px 0 0 18px; padding: 0;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($isEdit && ! $isDraft)
    <div class="alert alert-info">
        @if($hasResponses)
            По опросу уже есть ответы: разрешено менять только заголовок, описание, период проведения, тексты вопросов и вариантов ответа.
        @else
            Опрос {{ mb_strtolower($poll->statusLabel()) }} (ответов нет): можно менять общие поля, тексты вопросов/вариантов и порядок вопросов, но нельзя добавлять/удалять вопросы и варианты или менять тип/параметры вопросов.
        @endif
    </div>
@endif

<div class="card">
    <div class="form-group">
        <label for="title">Заголовок *</label>
        <input id="title" type="text" name="title" value="{{ old('title', $poll->title ?? '') }}" class="form-control @error('title') is-invalid @enderror" minlength="3" maxlength="255" required @disabled($readOnly)>
        @error('title') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <div class="form-group">
        <label for="description">Описание *</label>
        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror" maxlength="2000" required @disabled($readOnly)>{{ old('description', $poll->description ?? '') }}</textarea>
        @error('description') <div class="error-text">{{ $message }}</div> @enderror
    </div>

    <div class="grid-2">
        <div class="form-group">
            <label for="category_id">Категория *</label>
            <select id="category_id" name="category_id" class="form-control @error('category_id') is-invalid @enderror" @disabled(! $canEditCategoryAndOrder)>
                <option value="">Выберите категорию</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $poll->category_id ?? '') == $category->id)>
                        {{ $category->title }}
                    </option>
                @endforeach
            </select>
            @if(! $canEditCategoryAndOrder && ! $readOnly)
                <input type="hidden" name="category_id" value="{{ $poll->category_id }}">
            @endif
            @error('category_id') <div class="error-text">{{ $message }}</div> @enderror
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="starts_at">Дата и время начала (МСК)</label>
                <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', isset($poll) ? \App\Support\DateTimeHelper::toInputValue($poll->starts_at) : '') }}" class="form-control @error('starts_at') is-invalid @enderror" @disabled($readOnly)>
                @error('starts_at') <div class="error-text">{{ $message }}</div> @enderror
            </div>
            <div class="form-group">
                <label for="ends_at">Дата и время окончания (МСК)</label>
                <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', isset($poll) ? \App\Support\DateTimeHelper::toInputValue($poll->ends_at) : '') }}" class="form-control @error('ends_at') is-invalid @enderror" @disabled($readOnly)>
                @error('ends_at') <div class="error-text">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="page-header" style="margin-bottom: 12px;">
        <h2 style="margin: 0; font-size: 18px;">Вопросы</h2>
        @if($canEditStructure)
            <button type="button" id="add-question-btn" class="btn btn-outline btn-sm">+ Добавить вопрос</button>
        @endif
    </div>
    @error('questions') <div class="error-text" style="margin-bottom: 10px;">{{ $message }}</div> @enderror

    <div id="questions-container">
        @foreach($initialQuestions as $qIndex => $q)
            @php
                $qType = $q['type'] ?? 'single';
                $qOptions = $q['options'] ?? [];
                $isReq = !empty($q['is_required']);
            @endphp
            <div class="question-block card" data-q-index="{{ $qIndex }}" style="background: #f9fafb; margin-bottom: 14px;">
                @if(!empty($q['id']))
                    <input type="hidden" name="questions[{{ $qIndex }}][id]" value="{{ $q['id'] }}">
                @endif

                <div class="page-header" style="margin-bottom: 10px;">
                    <strong>Вопрос #<span class="q-num">{{ $qIndex + 1 }}</span></strong>
                    @if($canEditStructure)
                        <button type="button" class="btn btn-danger btn-sm remove-question-btn">Удалить вопрос</button>
                    @endif
                </div>

                <div class="grid-2">
                    <div class="form-group">
                        <label>Текст вопроса *</label>
                        <input type="text" name="questions[{{ $qIndex }}][text]" value="{{ $q['text'] ?? '' }}" class="form-control @error("questions.$qIndex.text") is-invalid @enderror" minlength="3" maxlength="255" required @disabled($readOnly)>
                        @error("questions.$qIndex.text") <div class="error-text">{{ $message }}</div> @enderror
                    </div>

                    <div class="grid-2">
                        <div class="form-group">
                            <label>Тип</label>
                            <select name="questions[{{ $qIndex }}][type]" class="form-control question-type-select" @disabled(! $canEditStructure)>
                                @foreach(\App\Models\Question::TYPE_LABELS as $typeCode => $typeLabel)
                                    <option value="{{ $typeCode }}" @selected($qType === $typeCode)>{{ $typeLabel }}</option>
                                @endforeach
                            </select>
                            @if(! $canEditStructure && ! $readOnly)
                                <input type="hidden" name="questions[{{ $qIndex }}][type]" value="{{ $qType }}">
                            @endif
                            @error("questions.$qIndex.type") <div class="error-text">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group">
                            <label>Порядковый номер</label>
                            <input type="number" name="questions[{{ $qIndex }}][sort_order]" value="{{ $q['sort_order'] ?? ($qIndex + 1) }}" min="1" class="form-control" @disabled(! $canEditCategoryAndOrder)>
                            @if(! $canEditCategoryAndOrder && ! $readOnly)
                                <input type="hidden" name="questions[{{ $qIndex }}][sort_order]" value="{{ $q['sort_order'] ?? ($qIndex + 1) }}">
                            @endif
                            @error("questions.$qIndex.sort_order") <div class="error-text">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="questions[{{ $qIndex }}][is_required]" value="1" @checked($isReq) @disabled(! $canEditStructure)>
                        Обязательный вопрос
                    </label>
                    @if(! $canEditStructure && ! $readOnly && $isReq)
                        <input type="hidden" name="questions[{{ $qIndex }}][is_required]" value="1">
                    @endif
                </div>

                <div class="multiple-params grid-2" style="{{ $qType === 'multiple' ? '' : 'display:none;' }}">
                    <div class="form-group">
                        <label>Минимум вариантов</label>
                        <input type="number" name="questions[{{ $qIndex }}][min_choices]" value="{{ $q['min_choices'] ?? 1 }}" min="1" max="6" class="form-control" @disabled(! $canEditStructure)>
                        @if(! $canEditStructure && ! $readOnly && $qType === 'multiple')
                            <input type="hidden" name="questions[{{ $qIndex }}][min_choices]" value="{{ $q['min_choices'] ?? 1 }}">
                        @endif
                        @error("questions.$qIndex.min_choices") <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                    <div class="form-group">
                        <label>Максимум вариантов</label>
                        <input type="number" name="questions[{{ $qIndex }}][max_choices]" value="{{ $q['max_choices'] ?? 2 }}" min="1" max="6" class="form-control" @disabled(! $canEditStructure)>
                        @if(! $canEditStructure && ! $readOnly && $qType === 'multiple')
                            <input type="hidden" name="questions[{{ $qIndex }}][max_choices]" value="{{ $q['max_choices'] ?? 2 }}">
                        @endif
                        @error("questions.$qIndex.max_choices") <div class="error-text">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="scale-params form-group" style="{{ $qType === 'scale' ? '' : 'display:none;' }}">
                    <label>Максимум шкалы (N)</label>
                    <select name="questions[{{ $qIndex }}][scale_max]" class="form-control" style="max-width: 180px;" @disabled(! $canEditStructure)>
                        <option value="5" @selected(($q['scale_max'] ?? 5) == 5)>1 .. 5</option>
                        <option value="10" @selected(($q['scale_max'] ?? 5) == 10)>1 .. 10</option>
                    </select>
                    @if(! $canEditStructure && ! $readOnly && $qType === 'scale')
                        <input type="hidden" name="questions[{{ $qIndex }}][scale_max]" value="{{ $q['scale_max'] ?? 5 }}">
                    @endif
                    @error("questions.$qIndex.scale_max") <div class="error-text">{{ $message }}</div> @enderror
                </div>

                <div class="options-wrapper" style="{{ in_array($qType, ['single', 'multiple']) ? '' : 'display:none;' }}">
                    <div class="page-header" style="margin-bottom: 8px;">
                        <label style="margin: 0; font-weight: 600;">Варианты ответа (2–6)</label>
                        @if($canEditStructure)
                            <button type="button" class="btn btn-outline btn-sm add-option-btn">+ Добавить вариант</button>
                        @endif
                    </div>
                    @error("questions.$qIndex.options") <div class="error-text" style="margin-bottom: 8px;">{{ $message }}</div> @enderror

                    <div class="options-list">
                        @foreach($qOptions as $oIndex => $opt)
                            @php $optText = is_array($opt) ? ($opt['text'] ?? '') : $opt; @endphp
                            <div class="option-row" style="margin-bottom: 8px;">
                                @if(is_array($opt) && !empty($opt['id']))
                                    <input type="hidden" name="questions[{{ $qIndex }}][options][{{ $oIndex }}][id]" value="{{ $opt['id'] }}">
                                @endif
                                <div style="display: flex; gap: 8px; align-items: center;">
                                    <input type="text" name="questions[{{ $qIndex }}][options][{{ $oIndex }}][text]" value="{{ $optText }}" class="form-control @error("questions.$qIndex.options.$oIndex.text") is-invalid @enderror" maxlength="128" placeholder="Текст варианта" @disabled($readOnly)>
                                    @if($canEditStructure)
                                        <button type="button" class="btn btn-danger btn-sm remove-option-btn">✕</button>
                                    @endif
                                </div>
                                @error("questions.$qIndex.options.$oIndex.text") <div class="error-text">{{ $message }}</div> @enderror
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

@if(! $readOnly)
    <div class="actions">
        <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Сохранить изменения' : 'Создать опрос (черновик)' }}</button>
        <a href="{{ route('admin.polls.index') }}" class="btn btn-outline">Отмена</a>
    </div>
@endif

@if($canEditStructure)
@push('scripts')
<script>
(function () {
    const container = document.getElementById('questions-container');
    const addQuestionBtn = document.getElementById('add-question-btn');
    let nextQIndex = container.querySelectorAll('.question-block').length;

    function updateOptionLimits(qBlock) {
        const list = qBlock.querySelector('.options-list');
        const rows = list.querySelectorAll('.option-row');
        const addBtn = qBlock.querySelector('.add-option-btn');
        if (addBtn) {
            addBtn.disabled = rows.length >= 6;
        }
    }

    function bindQuestionBlock(qBlock) {
        const qIndex = qBlock.dataset.qIndex;
        const typeSelect = qBlock.querySelector('.question-type-select');
        const multiParams = qBlock.querySelector('.multiple-params');
        const scaleParams = qBlock.querySelector('.scale-params');
        const optionsWrapper = qBlock.querySelector('.options-wrapper');

        function toggleTypeFields() {
            const val = typeSelect.value;
            multiParams.style.display = val === 'multiple' ? '' : 'none';
            scaleParams.style.display = val === 'scale' ? '' : 'none';
            optionsWrapper.style.display = (val === 'single' || val === 'multiple') ? '' : 'none';
        }

        if (typeSelect) {
            typeSelect.addEventListener('change', toggleTypeFields);
            toggleTypeFields();
        }

        const removeQBtn = qBlock.querySelector('.remove-question-btn');
        if (removeQBtn) {
            removeQBtn.addEventListener('click', function () {
                if (container.querySelectorAll('.question-block').length <= 1) {
                    alert('В опросе должен быть минимум 1 вопрос.');
                    return;
                }
                qBlock.remove();
            });
        }

        const addOptBtn = qBlock.querySelector('.add-option-btn');
        if (addOptBtn) {
            addOptBtn.addEventListener('click', function () {
                const list = qBlock.querySelector('.options-list');
                const currentCount = list.querySelectorAll('.option-row').length;
                if (currentCount >= 6) return;

                const oIndex = Date.now() + Math.floor(Math.random() * 1000);
                const row = document.createElement('div');
                row.className = 'option-row';
                row.style.marginBottom = '8px';
                row.innerHTML = `
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <input type="text" name="questions[${qIndex}][options][${oIndex}][text]" value="" class="form-control" maxlength="128" placeholder="Текст варианта">
                        <button type="button" class="btn btn-danger btn-sm remove-option-btn">✕</button>
                    </div>
                `;
                list.appendChild(row);
                bindOptionRow(row, qBlock);
                updateOptionLimits(qBlock);
            });
        }

        qBlock.querySelectorAll('.option-row').forEach(row => bindOptionRow(row, qBlock));
        updateOptionLimits(qBlock);
    }

    function bindOptionRow(row, qBlock) {
        const btn = row.querySelector('.remove-option-btn');
        if (btn) {
            btn.addEventListener('click', function () {
                const list = qBlock.querySelector('.options-list');
                if (list.querySelectorAll('.option-row').length <= 2) {
                    alert('Для вопроса с вариантами должно остаться минимум 2 варианта.');
                    return;
                }
                row.remove();
                updateOptionLimits(qBlock);
            });
        }
    }

    container.querySelectorAll('.question-block').forEach(bindQuestionBlock);

    if (addQuestionBtn) {
        addQuestionBtn.addEventListener('click', function () {
            const idx = nextQIndex++;
            const sortOrder = container.querySelectorAll('.question-block').length + 1;
            const block = document.createElement('div');
            block.className = 'question-block card';
            block.dataset.qIndex = idx;
            block.style.background = '#f9fafb';
            block.style.marginBottom = '14px';

            block.innerHTML = `
                <div class="page-header" style="margin-bottom: 10px;">
                    <strong>Вопрос #<span class="q-num">${sortOrder}</span></strong>
                    <button type="button" class="btn btn-danger btn-sm remove-question-btn">Удалить вопрос</button>
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Текст вопроса *</label>
                        <input type="text" name="questions[${idx}][text]" value="" class="form-control" minlength="3" maxlength="255" required>
                    </div>
                    <div class="grid-2">
                        <div class="form-group">
                            <label>Тип</label>
                            <select name="questions[${idx}][type]" class="form-control question-type-select">
                                <option value="single">Один вариант</option>
                                <option value="multiple">Несколько вариантов</option>
                                <option value="scale">Шкала</option>
                                <option value="text">Свободный ответ</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Порядковый номер</label>
                            <input type="number" name="questions[${idx}][sort_order]" value="${sortOrder}" min="1" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label style="display: inline-flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="questions[${idx}][is_required]" value="1" checked>
                        Обязательный вопрос
                    </label>
                </div>
                <div class="multiple-params grid-2" style="display:none;">
                    <div class="form-group">
                        <label>Минимум вариантов</label>
                        <input type="number" name="questions[${idx}][min_choices]" value="1" min="1" max="6" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Максимум вариантов</label>
                        <input type="number" name="questions[${idx}][max_choices]" value="2" min="1" max="6" class="form-control">
                    </div>
                </div>
                <div class="scale-params form-group" style="display:none;">
                    <label>Максимум шкалы (N)</label>
                    <select name="questions[${idx}][scale_max]" class="form-control" style="max-width: 180px;">
                        <option value="5">1 .. 5</option>
                        <option value="10">1 .. 10</option>
                    </select>
                </div>
                <div class="options-wrapper">
                    <div class="page-header" style="margin-bottom: 8px;">
                        <label style="margin: 0; font-weight: 600;">Варианты ответа (2–6)</label>
                        <button type="button" class="btn btn-outline btn-sm add-option-btn">+ Добавить вариант</button>
                    </div>
                    <div class="options-list">
                        <div class="option-row" style="margin-bottom: 8px;">
                            <div style="display: flex; gap: 8px; align-items: center;">
                                <input type="text" name="questions[${idx}][options][0][text]" value="" class="form-control" maxlength="128" placeholder="Текст варианта">
                                <button type="button" class="btn btn-danger btn-sm remove-option-btn">✕</button>
                            </div>
                        </div>
                        <div class="option-row" style="margin-bottom: 8px;">
                            <div style="display: flex; gap: 8px; align-items: center;">
                                <input type="text" name="questions[${idx}][options][1][text]" value="" class="form-control" maxlength="128" placeholder="Текст варианта">
                                <button type="button" class="btn btn-danger btn-sm remove-option-btn">✕</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
            container.appendChild(block);
            bindQuestionBlock(block);
        });
    }
})();
</script>
@endpush
@endif

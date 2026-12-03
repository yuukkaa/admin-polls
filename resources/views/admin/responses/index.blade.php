@extends('layouts.admin')

@section('title', 'Ответы — ' . $poll->title)

@section('content')
<div class="page-header">
    <div>
        <h1>Ответы пользователей</h1>
        <div class="help-text">
            Опрос: <strong>{{ $poll->title }}</strong>
            @if($poll->trashed())
                <span class="badge badge-danger">Удалён</span>
            @endif
        </div>
    </div>
    <div class="actions">
        <a href="{{ route('admin.polls.responses.export', array_merge(['poll' => $poll->id], request()->query())) }}" class="btn btn-success">
            Экспорт CSV
        </a>
        <a href="{{ route('admin.polls.stats', $poll->id) }}" class="btn btn-outline">Статистика</a>
        <a href="{{ $poll->trashed() ? route('admin.polls.trashed') : route('admin.polls.index') }}" class="btn btn-outline">← Назад</a>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.polls.responses.index', $poll->id) }}" class="filters">
        <div class="form-group">
            <label for="short_link_id">Короткая ссылка</label>
            <select id="short_link_id" name="short_link_id" class="form-control">
                <option value="">Все ссылки</option>
                @foreach($shortLinks as $link)
                    <option value="{{ $link->id }}" @selected(request('short_link_id') == $link->id)>
                        {{ $link->name }} ({{ $link->code }}) {{ $link->trashed() ? '[удалена]' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="date_from">Дата с (МСК)</label>
            <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
        </div>

        <div class="form-group">
            <label for="date_to">Дата по (МСК)</label>
            <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
        </div>

        <div class="form-group" style="min-width: auto;">
            <label style="display: flex; align-items: center; gap: 6px; padding-bottom: 8px; cursor: pointer;">
                <input type="checkbox" name="suspicious" value="1" @checked(request()->boolean('suspicious'))>
                Только подозрительные
            </label>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('admin.polls.responses.index', $poll->id) }}" class="btn btn-outline">Сбросить</a>
        </div>
    </form>
</div>

@forelse($responses as $response)
    @php
        $answersByQuestion = $response->answers->groupBy('question_id');
    @endphp
    <div class="card" style="{{ $response->is_excluded ? 'opacity: 0.72; border-style: dashed;' : '' }}">
        <div class="page-header" style="margin-bottom: 10px;">
            <div>
                <strong>Прохождение #{{ $response->id }}</strong>
                <span class="help-text" style="margin-left: 8px;">
                    {{ \App\Support\DateTimeHelper::formatDisplay($response->submitted_at, 'd.m.Y H:i:s') }} (МСК)
                </span>
                @if($response->is_suspicious)
                    <span class="badge badge-warning">подозрительное</span>
                @endif
                @if($response->is_excluded)
                    <span class="badge badge-danger">исключённое</span>
                @endif
            </div>
            @can('toggleExclude', $response)
                <form method="POST" action="{{ route('admin.responses.toggle-exclude', $response) }}">
                    @csrf
                    <button type="submit" class="btn btn-sm {{ $response->is_excluded ? 'btn-success' : 'btn-warning' }}">
                        {{ $response->is_excluded ? 'Вернуть в статистику' : 'Исключить' }}
                    </button>
                </form>
            @endcan
        </div>

        <div style="font-size: 13px; color: var(--muted); margin-bottom: 12px; display: flex; flex-wrap: wrap; gap: 16px;">
            <div>
                <strong>Ссылка:</strong>
                @if($response->shortLink)
                    {{ $response->shortLink->name }} (<span class="code-pill">{{ $response->shortLink->code }}</span>)
                    @if($response->shortLink->trashed())
                        <span class="badge badge-danger">ссылка удалена</span>
                    @endif
                @else
                    <span class="badge badge-danger">ссылка удалена</span>
                @endif
            </div>
            <div><strong>IP:</strong> <span class="code-pill">{{ $response->ip_address }}</span></div>
            <div><strong>Длительность:</strong> {{ \App\Support\DateTimeHelper::formatDuration($response->duration_seconds) }}</div>
            <div style="width: 100%;"><strong>User-Agent:</strong> {{ $response->user_agent ?? '—' }}</div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 45%;">Вопрос (на момент прохождения)</th>
                    <th>Ответ</th>
                </tr>
            </thead>
            <tbody>
                @foreach($poll->questions as $question)
                    @php $qAns = $answersByQuestion->get($question->id, collect()); @endphp
                    <tr>
                        <td>{{ $qAns->first()?->question_text_snapshot ?? $question->text }}</td>
                        <td>
                            @if($qAns->isEmpty())
                                <span class="help-text">Пропущен</span>
                            @elseif($question->type === 'single' || $question->type === 'multiple')
                                {{ $qAns->pluck('option_text_snapshot')->implode(' | ') }}
                            @elseif($question->type === 'scale')
                                <strong>{{ $qAns->first()->scale_value }}</strong> / {{ $question->scale_max }}
                            @else
                                {{ $qAns->first()->text_value }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@empty
    <div class="card" style="text-align: center; color: var(--muted);">
        Ответов по выбранным фильтрам не найдено.
    </div>
@endforelse

{{ $responses->links() }}
@endsection

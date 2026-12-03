@extends('layouts.admin')

@section('title', 'Статистика — ' . $poll->title)

@section('content')
<div class="page-header">
    <div>
        <h1>Статистика опроса</h1>
        <div class="help-text">
            Опрос: <strong>{{ $poll->title }}</strong>
            @if($poll->trashed())
                <span class="badge badge-danger">Удалён</span>
            @endif
            · Учтённых прохождений: <strong>{{ $stats['poll']['responses_count'] }}</strong>
        </div>
    </div>
    <div class="actions">
        <a href="{{ route('admin.polls.responses.index', $poll->id) }}" class="btn btn-outline">Ответы</a>
        <a href="{{ $poll->trashed() ? route('admin.polls.trashed') : route('admin.polls.index') }}" class="btn btn-outline">← Назад</a>
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.polls.stats', $poll->id) }}" class="filters">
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

        <div class="actions">
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('admin.polls.stats', $poll->id) }}" class="btn btn-outline">Сбросить</a>
        </div>
    </form>
</div>

@foreach($stats['questions'] as $q)
    <div class="card">
        <div style="font-size: 16px; font-weight: 600; margin-bottom: 6px;">
            {{ $loop->iteration }}. {{ $q['text'] }}
            <span class="help-text" style="font-weight: 400;">
                ({{ \App\Models\Question::TYPE_LABELS[$q['type']] ?? $q['type'] }}) — ответили {{ $q['answered'] }}
            </span>
        </div>

        @if(!$q['is_required'])
            <div class="help-text" style="margin-bottom: 10px;">Пропусков: {{ $q['skipped'] }}</div>
        @endif

        @if($q['type'] === 'single' || $q['type'] === 'multiple')
            @if($q['type'] === 'multiple')
                <div class="help-text" style="margin-bottom: 8px;">
                    Процент рассчитан от числа респондентов, ответивших на этот вопрос (сумма процентов может превышать 100 %).
                </div>
            @endif
            <ul style="list-style: none; padding: 0; margin: 8px 0 0;">
                @foreach($q['options'] as $opt)
                    <li style="margin-bottom: 8px;">
                        <div style="display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 3px;">
                            <span>{{ $opt['text'] }}</span>
                            <span><strong>{{ \App\Support\Pluralizer::answers($opt['count']) }}</strong> ({{ $opt['percent'] }} %)</span>
                        </div>
                        <div style="background: #e5e7eb; border-radius: 999px; height: 8px; overflow: hidden;">
                            <div style="background: var(--primary); height: 100%; width: {{ min(100, $opt['percent']) }}%;"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @elseif($q['type'] === 'scale')
            <div style="margin: 10px 0; display: flex; gap: 20px; font-size: 14px;">
                <div>Среднее: <strong>{{ $q['average'] !== null ? number_format($q['average'], 2, '.', '') : '—' }}</strong></div>
                <div>Медиана: <strong>{{ $q['median'] !== null ? $q['median'] : '—' }}</strong></div>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Оценка</th>
                        <th>Количество</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($q['distribution'] as $val => $cnt)
                        <tr>
                            <td>{{ $val }}</td>
                            <td>{{ \App\Support\Pluralizer::answers($cnt) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif($q['type'] === 'text')
            <div class="help-text" style="margin-bottom: 8px;">10 последних ответов:</div>
            @if(empty($q['latest_answers']))
                <div class="help-text">Ответов пока нет.</div>
            @else
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach($q['latest_answers'] as $ans)
                        <li style="margin-bottom: 6px;">
                            {{ $ans['text'] }}
                            <span class="help-text" style="font-size: 12px;">
                                ({{ \App\Support\DateTimeHelper::formatDisplay(\Carbon\CarbonImmutable::parse($ans['submitted_at'], 'UTC')) }})
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
@endforeach
@endsection

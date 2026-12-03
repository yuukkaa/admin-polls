@extends('layouts.admin')

@section('title', 'Короткие ссылки — ' . $poll->title)

@section('content')
<div class="page-header">
    <div>
        <h1>Короткие ссылки</h1>
        <div class="help-text">Опрос: <strong>{{ $poll->title }}</strong> ({{ $poll->statusLabel() }})</div>
    </div>
    <div class="actions">
        <a href="{{ route('admin.polls.edit', $poll) }}" class="btn btn-outline">К опросу</a>
        <a href="{{ route('admin.polls.index') }}" class="btn btn-outline">← К списку опросов</a>
    </div>
</div>

@if($poll->isDraft())
    <div class="alert alert-warning" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
        <div>
            <strong>Опрос находится в статусе «Черновик».</strong> Пока он не опубликован, короткие ссылки открываются с ошибкой <code>404</code> (согласно ТЗ).
        </div>
        @can('changeStatus', $poll)
            <form method="POST" action="{{ route('admin.polls.status', $poll) }}" style="margin: 0;">
                @csrf
                <input type="hidden" name="status" value="published">
                <button type="submit" class="btn btn-sm btn-success">Опубликовать опрос</button>
            </form>
        @endcan
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@can('create', \App\Models\ShortLink::class)
    <div class="card">
        <h2 style="margin: 0 0 12px; font-size: 17px;">Создать короткую ссылку</h2>
        <form method="POST" action="{{ route('admin.polls.links.store', $poll) }}">
            @csrf
            <div class="grid-2">
                <div class="form-group">
                    <label for="name">Название *</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" maxlength="64" required placeholder="Например, Рассылка в Telegram">
                </div>
                <div class="form-group">
                    <label for="password">Пароль на ссылку (необязательно)</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" maxlength="100" placeholder="Оставьте пустым, если пароль не нужен">
                </div>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label for="max_responses">Лимит прохождений</label>
                    <input id="max_responses" type="number" name="max_responses" value="{{ old('max_responses') }}" class="form-control @error('max_responses') is-invalid @enderror" min="1" placeholder="Без ограничений">
                </div>
                <div class="form-group">
                    <label for="expires_at">Срок действия до (МСК)</label>
                    <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}" class="form-control @error('expires_at') is-invalid @enderror">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Сгенерировать ссылку</button>
        </form>
    </div>
@endcan

<div class="card">
    <table>
        <thead>
            <tr>
                <th>URL</th>
                <th>Название</th>
                <th>Переходы</th>
                <th>Прохождения</th>
                <th>Конверсия</th>
                <th>Остаток лимита</th>
                <th>Срок (МСК)</th>
                <th>Статус</th>
                @if(auth()->user()->isAdmin())
                    <th>Действия</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($links as $link)
                @php
                    $status = $link->statusLabel();
                    $remaining = $link->remainingLimit();
                @endphp
                <tr>
                    <td>
                        <a href="{{ url('/' . $link->code) }}" target="_blank" rel="noopener" class="code-pill">{{ url('/' . $link->code) }}</a>
                        @if($link->hasPassword())
                            <div style="margin-top: 4px;"><span class="badge badge-info">С паролем</span></div>
                        @endif
                    </td>
                    <td>{{ $link->name }}</td>
                    <td>{{ $link->visits_count }}</td>
                    <td>{{ $link->completions_count }}</td>
                    <td>{{ $link->conversionFormatted() }}</td>
                    <td>{{ $remaining !== null ? $remaining : '∞' }}</td>
                    <td>{{ \App\Support\DateTimeHelper::formatDisplay($link->expires_at) }}</td>
                    <td>
                        @if($status === 'активна')
                            <span class="badge badge-success">{{ $status }}</span>
                        @elseif($status === 'неактивна')
                            <span class="badge">{{ $status }}</span>
                        @else
                            <span class="badge badge-danger">{{ $status }}</span>
                        @endif
                    </td>
                    @if(auth()->user()->isAdmin())
                        <td style="white-space: nowrap;">
                            <div class="actions" style="flex-wrap: nowrap;">
                                <form method="POST" action="{{ route('admin.links.toggle', $link) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline">
                                        {{ $link->is_active ? 'Деактивировать' : 'Активировать' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.links.destroy', $link) }}" onsubmit="return confirm('Удалить короткую ссылку? Ответы пользователей сохранятся.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                                </form>
                            </div>
                        </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="9" style="text-align: center; color: var(--muted);">Коротких ссылок пока нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

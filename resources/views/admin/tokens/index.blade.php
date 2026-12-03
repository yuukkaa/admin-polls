@extends('layouts.admin')

@section('title', 'API-токены')

@section('content')
<div class="page-header">
    <h1>API-токены</h1>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="card">
    <h2 style="margin: 0 0 12px; font-size: 17px;">Создать токен</h2>
    <form method="POST" action="{{ route('admin.tokens.store') }}" class="filters">
        @csrf
        <div class="form-group" style="flex: 1;">
            <label for="token-name">Название токена</label>
            <input id="token-name" type="text" name="name" value="{{ old('name') }}" class="form-control" maxlength="100" required placeholder="Например, Интеграция с дашбордом">
        </div>
        <button type="submit" class="btn btn-primary">Выпустить токен</button>
    </form>
</div>

<div class="card">
    <table>
        <thead>
            <tr>
                <th>Название</th>
                <th>Создатель</th>
                <th>Создан (МСК)</th>
                <th>Последнее использование</th>
                <th>Статус</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($tokens as $token)
                <tr>
                    <td><strong>{{ $token->name }}</strong></td>
                    <td>{{ $token->user?->name ?? '—' }}</td>
                    <td>{{ \App\Support\DateTimeHelper::formatDisplay($token->created_at) }}</td>
                    <td>{{ \App\Support\DateTimeHelper::formatDisplay($token->last_used_at) }}</td>
                    <td>
                        @if($token->isRevoked())
                            <span class="badge badge-danger">Отозван ({{ \App\Support\DateTimeHelper::formatDisplay($token->revoked_at) }})</span>
                        @else
                            <span class="badge badge-success">Активен</span>
                        @endif
                    </td>
                    <td>
                        @if(!$token->isRevoked())
                            <form method="POST" action="{{ route('admin.tokens.revoke', $token) }}" onsubmit="return confirm('Отозвать токен?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">Отозвать</button>
                            </form>
                        @else
                            <span class="help-text">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--muted);">API-токенов пока нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

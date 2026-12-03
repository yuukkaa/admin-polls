@extends('layouts.admin')

@section('title', 'Журнал действий')

@section('content')
<div class="page-header">
    <h1>Журнал действий</h1>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.audit.index') }}" class="filters">
        <div class="form-group">
            <label for="user_id">Пользователь</label>
            <select id="user_id" name="user_id" class="form-control">
                <option value="">Все</option>
                @foreach($users as $user)
                    <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>
                        {{ $user->name }} ({{ $user->login }})
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="entity_type">Сущность</label>
            <select id="entity_type" name="entity_type" class="form-control">
                <option value="">Все</option>
                @foreach($entityTypes as $type)
                    <option value="{{ $type }}" @selected(request('entity_type') === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="date_from">Дата с</label>
            <input id="date_from" type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
        </div>

        <div class="form-group">
            <label for="date_to">Дата по</label>
            <input id="date_to" type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('admin.audit.index') }}" class="btn btn-outline">Сбросить</a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Дата и время (МСК)</th>
                <th>Пользователь</th>
                <th>IP</th>
                <th>Действие</th>
                <th>Сущность</th>
                <th>Старые значения</th>
                <th>Новые значения</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ \App\Support\DateTimeHelper::formatDisplay($log->created_at, 'd.m.Y H:i:s') }}</td>
                    <td>{{ $log->user ? $log->user->name . ' (' . $log->user->login . ')' : 'system' }}</td>
                    <td><span class="code-pill">{{ $log->ip_address ?? '—' }}</span></td>
                    <td><span class="badge">{{ $log->action }}</span></td>
                    <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                    <td>
                        @if($log->old_values)
                            <pre style="margin: 0; font-size: 12px; white-space: pre-wrap;">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                        @else
                            <span class="help-text">—</span>
                        @endif
                    </td>
                    <td>
                        @if($log->new_values)
                            <pre style="margin: 0; font-size: 12px; white-space: pre-wrap;">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                        @else
                            <span class="help-text">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--muted);">Записей в журнале нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $logs->links() }}
</div>
@endsection

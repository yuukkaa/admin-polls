@extends('layouts.admin')

@section('title', 'Удалённые опросы')

@section('content')
<div class="page-header">
    <h1>Удалённые опросы</h1>
    <a href="{{ route('admin.polls.index') }}" class="btn btn-outline">← Назад к списку опросов</a>
</div>

<div class="card">
    <p class="help-text" style="margin-top: 0;">Удалённые опросы доступны только для просмотра ответов и статистики. Восстановление отключено.</p>
    <table>
        <thead>
            <tr>
                <th>Заголовок</th>
                <th>Категория</th>
                <th>Вопросов</th>
                <th>Ответов</th>
                <th>Удалён (МСК)</th>
                <th>Просмотр</th>
            </tr>
        </thead>
        <tbody>
            @forelse($polls as $poll)
                <tr>
                    <td><strong>{{ $poll->title }}</strong></td>
                    <td>{{ $poll->category?->title }}</td>
                    <td>{{ $poll->questions_count }}</td>
                    <td>{{ $poll->responses_count }}</td>
                    <td>{{ \App\Support\DateTimeHelper::formatDisplay($poll->deleted_at) }}</td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('admin.polls.responses.index', $poll->id) }}" class="btn btn-sm btn-outline">Ответы</a>
                            <a href="{{ route('admin.polls.stats', $poll->id) }}" class="btn btn-sm btn-outline">Статистика</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="text-align: center; color: var(--muted);">Удалённых опросов нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $polls->links() }}
</div>
@endsection

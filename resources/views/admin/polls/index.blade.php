@extends('layouts.admin')

@section('title', 'Опросы')

@section('content')
<div class="page-header">
    <h1>Опросы</h1>
    <div class="actions">
        <a href="{{ route('admin.polls.trashed') }}" class="btn btn-outline">Удалённые опросы</a>
        @can('create', \App\Models\Poll::class)
            <a href="{{ route('admin.polls.create') }}" class="btn btn-primary">+ Создать опрос</a>
        @endcan
    </div>
</div>

<div class="card">
    <form method="GET" action="{{ route('admin.polls.index') }}" class="filters">
        <div class="form-group">
            <label for="search">Поиск по заголовку</label>
            <input id="search" type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Введите текст...">
        </div>

        <div class="form-group">
            <label for="category_id">Категория</label>
            <select id="category_id" name="category_id" class="form-control">
                <option value="">Все категории</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>
                        {{ $category->title }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="status">Статус</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все статусы</option>
                @foreach(\App\Models\Poll::STATUS_LABELS as $code => $label)
                    <option value="{{ $code }}" @selected(request('status') === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label for="sort">Сортировка</label>
            <select id="sort" name="sort" class="form-control">
                <option value="created_desc" @selected(request('sort', 'created_desc') === 'created_desc')>Сначала новые</option>
                <option value="created_asc" @selected(request('sort') === 'created_asc')>Сначала старые</option>
                <option value="responses_desc" @selected(request('sort') === 'responses_desc')>Больше ответов</option>
                <option value="responses_asc" @selected(request('sort') === 'responses_asc')>Меньше ответов</option>
            </select>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary">Найти</button>
            <a href="{{ route('admin.polls.index') }}" class="btn btn-outline">Сбросить</a>
        </div>
    </form>

    <table>
        <thead>
            <tr>
                <th>Заголовок</th>
                <th>Категория</th>
                <th>Статус</th>
                <th>Вопросов</th>
                <th>Ответов</th>
                <th>Период (МСК)</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($polls as $poll)
                <tr>
                    <td>
                        <a href="{{ route('admin.polls.edit', $poll) }}" style="font-weight: 600;">{{ $poll->title }}</a>
                    </td>
                    <td>{{ $poll->category?->title }}</td>
                    <td>
                        @if($poll->isPublished())
                            <span class="badge badge-success">{{ $poll->statusLabel() }}</span>
                        @elseif($poll->isClosed())
                            <span class="badge badge-danger">{{ $poll->statusLabel() }}</span>
                        @else
                            <span class="badge badge-warning">{{ $poll->statusLabel() }}</span>
                        @endif
                    </td>
                    <td>{{ $poll->questions_count }}</td>
                    <td>{{ $poll->responses_count }}</td>
                    <td style="font-size: 13px;">
                        с {{ \App\Support\DateTimeHelper::formatDisplay($poll->starts_at) }}<br>
                        по {{ \App\Support\DateTimeHelper::formatDisplay($poll->ends_at) }}
                    </td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('admin.polls.edit', $poll) }}" class="btn btn-sm btn-outline">
                                {{ auth()->user()->isAdmin() ? 'Редактировать' : 'Просмотр' }}
                            </a>
                            <a href="{{ route('admin.polls.links.index', $poll) }}" class="btn btn-sm btn-outline">Ссылки</a>
                            <a href="{{ route('admin.polls.responses.index', $poll) }}" class="btn btn-sm btn-outline">Ответы</a>
                            <a href="{{ route('admin.polls.stats', $poll) }}" class="btn btn-sm btn-outline">Статистика</a>

                            @can('changeStatus', $poll)
                                @if($poll->isDraft())
                                    <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="published">
                                        <button type="submit" class="btn btn-sm btn-success">Опубликовать</button>
                                    </form>
                                @elseif($poll->isPublished())
                                    <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="closed">
                                        <button type="submit" class="btn btn-sm btn-warning">Закрыть</button>
                                    </form>
                                @elseif($poll->isClosed() && ($poll->ends_at === null || $poll->ends_at->isFuture()))
                                    <form method="POST" action="{{ route('admin.polls.status', $poll) }}">
                                        @csrf
                                        <input type="hidden" name="status" value="published">
                                        <button type="submit" class="btn btn-sm btn-success">Опубликовать</button>
                                    </form>
                                @endif
                            @endcan

                            @can('copy', $poll)
                                <form method="POST" action="{{ route('admin.polls.copy', $poll) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline">Копировать</button>
                                </form>
                            @endcan

                            @can('delete', $poll)
                                <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Удалить опрос? Восстановить его будет нельзя.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger">Удалить</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; color: var(--muted);">Опросы не найдены.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{ $polls->links() }}
</div>
@endsection

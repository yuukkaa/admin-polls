@extends('layouts.admin')

@section('title', 'Категории')

@section('content')
<div class="page-header">
    <h1>Категории</h1>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

@can('create', \App\Models\Category::class)
    <div class="card">
        <h2 style="margin: 0 0 12px; font-size: 17px;">Новая категория</h2>
        <form method="POST" action="{{ route('admin.categories.store') }}" class="filters">
            @csrf
            <div class="form-group" style="flex: 1;">
                <label for="new-category-title">Заголовок</label>
                <input
                    id="new-category-title"
                    type="text"
                    name="title"
                    value="{{ old('title') }}"
                    class="form-control @error('title') is-invalid @enderror"
                    minlength="3"
                    maxlength="255"
                    required
                    placeholder="Например, Учебный процесс"
                >
            </div>
            <button type="submit" class="btn btn-primary">Создать</button>
        </form>
    </div>
@endcan

<div class="card">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Заголовок</th>
                <th>Активных опросов</th>
                @if(auth()->user()->isAdmin())
                    <th style="width: 340px;">Действия</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse($categories as $category)
                <tr>
                    <td>{{ $category->id }}</td>
                    <td>{{ $category->title }}</td>
                    <td>{{ $category->polls_count }}</td>
                    @if(auth()->user()->isAdmin())
                        <td>
                            <div class="actions">
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" style="display: flex; gap: 6px; flex: 1;">
                                    @csrf
                                    @method('PUT')
                                    <input
                                        type="text"
                                        name="title"
                                        value="{{ $category->title }}"
                                        class="form-control"
                                        minlength="3"
                                        maxlength="255"
                                        required
                                        style="padding: 5px 8px;"
                                    >
                                    <button type="submit" class="btn btn-sm btn-outline">Сохранить</button>
                                </form>
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию?');">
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
                    <td colspan="4" style="text-align: center; color: var(--muted);">Категорий пока нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

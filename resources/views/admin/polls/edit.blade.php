@extends('layouts.admin')

@section('title', $poll->title)

@section('content')
<div class="page-header">
    <div>
        <h1>{{ $poll->title }}</h1>
        <div class="help-text">
            Статус: <strong>{{ $poll->statusLabel() }}</strong>
        </div>
    </div>
    <div class="actions">
        <a href="{{ route('admin.polls.links.index', $poll) }}" class="btn btn-outline">Короткие ссылки</a>
        <a href="{{ route('admin.polls.responses.index', $poll) }}" class="btn btn-outline">Ответы</a>
        <a href="{{ route('admin.polls.stats', $poll) }}" class="btn btn-outline">Статистика</a>
        <a href="{{ route('admin.polls.index') }}" class="btn btn-outline">← К списку</a>
    </div>
</div>

<form method="POST" action="{{ route('admin.polls.update', $poll) }}">
    @csrf
    @method('PUT')
    @include('admin.polls._form')
</form>
@endsection

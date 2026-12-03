@extends('layouts.public')

@section('title', 'Доступ по паролю — ' . $poll->title)

@section('content')
<div class="card">
    @if($poll->category)
        <div class="category-pill">{{ $poll->category->title }}</div>
    @endif
    <h1>{{ $poll->title }}</h1>
    <p class="description">Эта ссылка защищена паролем. Введите пароль, чтобы перейти к прохождению опроса.</p>

    @if(!empty($passwordError))
        <div class="alert-danger" style="margin-top: 16px;">{{ $passwordError }}</div>
    @endif

    <form method="POST" action="{{ route('public.poll.unlock', ['code' => $link->code]) }}" style="margin-top: 18px;">
        @csrf
        <div style="margin-bottom: 12px;">
            <label for="link-password" style="display: block; font-weight: 600; margin-bottom: 6px;">Пароль</label>
            <input id="link-password" type="password" name="password" class="form-control" required autofocus>
        </div>
        <button type="submit" class="btn">Продолжить</button>
    </form>
</div>
@endsection

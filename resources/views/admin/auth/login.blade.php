@extends('layouts.admin')

@section('title', 'Вход в админ-панель')

@section('content')
<div style="max-width: 420px; margin: 60px auto;">
    <div class="card">
        <h1 style="margin: 0 0 6px; font-size: 22px;">Вход в админ-панель</h1>
        <p class="help-text" style="margin-bottom: 18px;">Система управления публичными опросами</p>

        @if($errors->any())
            <div class="alert alert-danger">
                @foreach($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}">
            @csrf

            <div class="form-group">
                <label for="login">Логин</label>
                <input
                    id="login"
                    type="text"
                    name="login"
                    value="{{ old('login') }}"
                    class="form-control @error('login') is-invalid @enderror"
                    required
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="password">Пароль</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 6px;">
                Войти
            </button>
        </form>
    </div>
</div>
@endsection

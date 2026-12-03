@extends('layouts.admin')

@section('title', 'Новый опрос')

@section('content')
<div class="page-header">
    <h1>Новый опрос</h1>
    <a href="{{ route('admin.polls.index') }}" class="btn btn-outline">← Назад к списку</a>
</div>

<form method="POST" action="{{ route('admin.polls.store') }}">
    @csrf
    @include('admin.polls._form')
</form>
@endsection

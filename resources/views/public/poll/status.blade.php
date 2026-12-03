@extends('layouts.public')

@section('title', $poll?->title ?? 'Статус опроса')

@section('content')
<div class="card" style="text-align: center; padding: 36px 24px;">
    @if($poll)
        <h1 style="margin-bottom: 12px;">{{ $poll->title }}</h1>
    @endif
    <p style="font-size: 18px; margin: 0;">{{ $message }}</p>
</div>
@endsection

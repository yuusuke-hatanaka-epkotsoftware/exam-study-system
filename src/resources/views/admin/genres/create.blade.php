@extends('admin.layout')

@section('title', 'ジャンル追加')

@section('content')
    <p class="eyebrow">ジャンル管理</p>
    <h1 class="page-title">ジャンル追加</h1>
    <p class="page-description">新しいジャンル名を入力してください。</p>

    @if ($errors->any())
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('admin.genres.store') }}" method="POST">
        @csrf

        <div class="form-card">
            <div class="form-group">
                <label class="form-label" for="name">ジャンル名</label>
                <input
                    class="form-control"
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name') }}"
                    maxlength="100"
                    required
                >
            </div>
        </div>

        <div class="form-actions">
            <a class="button" href="{{ route('admin.genres.index') }}">戻る</a>
            <button class="button button-primary" type="submit">追加</button>
        </div>
    </form>
@endsection
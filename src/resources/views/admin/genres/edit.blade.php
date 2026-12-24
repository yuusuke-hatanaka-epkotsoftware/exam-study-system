@extends('admin.layout')

@section('title', 'ジャンル編集')

@section('content')
    <p class="eyebrow">ジャンル管理</p>
    <h1 class="page-title">ジャンル編集</h1>
    <p class="page-description">ジャンル名を変更します。</p>

    @if ($errors->any())
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form
        action="{{ route('admin.genres.update', ['genre' => $genre->id]) }}"
        method="POST"
    >
        @csrf
        @method('PUT')

        <div class="form-card">
            <div class="form-group">
                <label class="form-label" for="name">ジャンル名</label>
                <input
                    class="form-control"
                    type="text"
                    name="name"
                    id="name"
                    value="{{ old('name', $genre->name) }}"
                    maxlength="100"
                    required
                >
            </div>
        </div>

        <div class="form-actions">
            <a class="button" href="{{ route('admin.genres.index') }}">戻る</a>
            <button class="button button-primary" type="submit">変更を保存</button>
        </div>
    </form>
@endsection
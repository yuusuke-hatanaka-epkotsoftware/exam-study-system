@extends('admin.layout')

@section('title', '問題一覧')

@section('content')
<div class="heading-row page-heading">
    <div>
        <p class="eyebrow">問題管理</p>
        <h1 class="page-title">問題一覧</h1>
        <p class="page-description">登録した問題を確認できます。</p>
    </div>

    <div class="page-actions">
        <a class="button" href="{{ route('admin.genres.index') }}">ジャンル管理</a>
        <a class="button" href="{{ route('admin.questions.import') }}">
            CSV一括登録
        </a>
        <a class="button button-primary" href="{{ route('admin.questions.create') }}">
            ＋ 新規作成
        </a>
    </div>
</div>
<form class="search-panel" method="GET" action="{{ route('admin.questions.index') }}">
    <div class="search-fields">
        <div>
            <label class="form-label" for="keyword">問題文・選択肢</label>
            <input
                class="form-control"
                type="search"
                name="keyword"
                id="keyword"
                value="{{ request('keyword') }}"
                placeholder="キーワードを入力">
        </div>

        <div>
            <label class="form-label" for="genre_id">ジャンル</label>
            <select class="form-control" name="genre_id" id="genre_id">
                <option value="">すべてのジャンル</option>
                @foreach ($genres as $genre)
                <option
                    value="{{ $genre->id }}"
                    @selected(request('genre_id')==$genre->id)
                    >
                    {{ $genre->name }}
                </option>
                @endforeach
            </select>
        </div>

        <fieldset class="image-filter-field">
            <legend class="form-label">画像</legend>

            <div class="image-filter-options">
                <label class="image-filter-option">
                    <input
                        type="radio"
                        name="image_filter"
                        value=""
                        @checked(!request()->filled('image_filter'))
                    >
                    すべて
                </label>

                <label class="image-filter-option">
                    <input
                        type="radio"
                        name="image_filter"
                        value="with"
                        @checked(request('image_filter')==='with' )>
                    画像あり
                </label>

                <label class="image-filter-option">
                    <input
                        type="radio"
                        name="image_filter"
                        value="without"
                        @checked(request('image_filter')==='without' )>
                    画像なし
                </label>
            </div>
        </fieldset>
    </div>

    <div class="search-actions">
        <button class="button button-primary" type="submit">検索</button>
        <a class="button" href="{{ route('admin.questions.index') }}">条件をクリア</a>
    </div>
</form>

@if (session('status'))
<p class="status-message">{{ session('status') }}</p>
@endif

<p class="question-count">
    @if (
    request()->filled('keyword')
    || request()->filled('genre_id')
    || request()->filled('image_filter')
    )
    検索結果
    @else
    登録問題
    @endif
    {{ $questions->total() }}件
</p>

@forelse ($questions as $question)
@php
$correctChoice = $question->choices->firstWhere(
'choice_no',
$question->correct_choice_no
);
@endphp

<article class="question-card">
    <div class="question-top">
        <div class="question-meta">
            <span>No. {{ sprintf('%03d', $question->id) }}</span>
            <span class="genre-badge">
                {{ $question->genre->name ?? '未設定' }}
            </span>
            <span>{{ $question->is_hidden ? '非表示' : '表示' }}</span>
        </div>

        <div class="question-actions">
            <a
                class="button"
                href="{{ route('admin.questions.edit', ['question' => $question->id]) }}">
                編集
            </a>

            <form
                action="{{ route('admin.questions.destroy', ['question' => $question->id]) }}"
                method="POST"
                onsubmit="return confirm('この問題を削除します。よろしいですか？');">
                @csrf
                @method('DELETE')
                <button class="button button-danger" type="submit">削除</button>
            </form>
        </div>
    </div>

    <p class="question-text">{{ $question->question_text }}</p>

    <div class="question-bottom">
        <div class="choices">
            @foreach ($question->choices->sortBy('choice_no') as $choice)
            <div class="choice">
                <span>{{ $choice->choice_no }}.</span>
                <span>{{ $choice->choice_text }}</span>
            </div>
            @endforeach
        </div>

        <span class="correct-answer">
            正解 {{ $question->correct_choice_no }}.
            {{ $correctChoice->choice_text ?? '' }}
        </span>
    </div>
</article>
@empty
<p class="empty-message">問題がありません。</p>
@endforelse

<div class="pagination">
    {{ $questions->links() }}
</div>
@endsection
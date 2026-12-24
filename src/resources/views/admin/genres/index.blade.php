@extends('admin.layout')

@section('title', 'ジャンル管理')

@section('content')
    <div class="heading-row page-heading">
        <div>
            <p class="eyebrow">問題管理</p>
            <h1 class="page-title">ジャンル管理</h1>
            <p class="page-description">ジャンルの追加・名称変更・削除ができます。</p>
        </div>

        <a class="button button-primary" href="{{ route('admin.genres.create') }}">
            ＋ 新しいジャンル
        </a>
    </div>

    @if (session('status'))
        <p class="status-message">{{ session('status') }}</p>
    @endif

    @if (session('error'))
        <p class="error-message">{{ session('error') }}</p>
    @endif

    <div class="genre-list">
        @forelse ($genres as $genre)
            <article class="genre-card">
                <div>
                    <h2 class="genre-name">{{ $genre->name }}</h2>
                    <p class="genre-use-count">{{ $genre->questions_count }}問で使用中</p>
                </div>

                <div class="genre-actions">
                    <a
                        class="button"
                        href="{{ route('admin.genres.edit', ['genre' => $genre->id]) }}"
                    >
                        編集
                    </a>

                    @if ($genre->questions_count > 0)
                        <span class="genre-delete-blocked">問題で使用中のため削除不可</span>
                    @elseif ($genres->count() <= 1)
                        <span class="genre-delete-blocked">最後のジャンルのため削除不可</span>
                    @else
                        <form
                            action="{{ route('admin.genres.destroy', ['genre' => $genre->id]) }}"
                            method="POST"
                            onsubmit="return confirm('このジャンルを削除します。よろしいですか？');"
                        >
                            @csrf
                            @method('DELETE')
                            <button class="button button-danger" type="submit">削除</button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="empty-message">ジャンルがありません。</p>
        @endforelse
    </div>
@endsection
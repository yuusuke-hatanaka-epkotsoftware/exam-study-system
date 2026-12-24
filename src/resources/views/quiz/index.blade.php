<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ITパスポート問題集</title>
    <link rel="stylesheet" href="{{ asset('css/quiz.css') }}">
</head>

<body class="quiz-body">
    @include('quiz.header')
    <main class="quiz-page">
        <section class="quiz-card quiz-home-card">
            <h1 class="quiz-title">ITパスポート問題集</h1>

            @if (session('status'))
            <p class="quiz-status">{{ session('status') }}</p>
            @endif

            @if ($availableCount > 0)
            <p class="quiz-subtitle">
                出題可能な問題：{{ $availableCount }}問・四択
            </p>

            @php
            $selectedGenreIds = old('genre_ids', $genres->pluck('id')->all());
            @endphp

            <form method="POST" action="{{ route('quiz.start') }}">
                @csrf

                <label for="question_count">出題数</label>
                <select name="question_count" id="question_count" required>
                    @foreach ([5, 10, 20, 30, 50] as $count)
                    <option value="{{ $count }}" @selected(old('question_count', 20)==$count)>
                        {{ $count }}問
                    </option>
                    @endforeach
                </select>

                <fieldset class="quiz-genre-fieldset">
                    <legend>出題ジャンル</legend>

                    <div class="quiz-genre-list">
                        @foreach ($genres as $genre)
                        <label class="quiz-genre-option">
                            <input
                                type="checkbox"
                                name="genre_ids[]"
                                value="{{ $genre->id }}"
                                @checked(in_array($genre->id, $selectedGenreIds))
                            >
                            <span>
                                {{ $genre->name }}（{{ $genre->available_questions_count }}問）
                            </span>
                        </label>
                        @endforeach
                    </div>

                    @error('genre_ids')
                    <p class="quiz-status">{{ $message }}</p>
                    @enderror
                </fieldset>

                <button class="quiz-primary" type="submit">スタート</button>
            </form>
            @else
            <p class="quiz-subtitle">現在、出題できる問題がありません。</p>
            @endif
        </section>
    </main>
</body>

</html>
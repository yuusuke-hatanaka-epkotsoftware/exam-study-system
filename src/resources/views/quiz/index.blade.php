<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ITパスポート問題集</title>
    <link rel="stylesheet" href="{{ asset('css/quiz.css') }}">
</head>

<body class="quiz-body">
    <main class="quiz-page">
        <section class="quiz-card quiz-home-card">
            <h1 class="quiz-title">ITパスポート問題集</h1>

            @if ($questionCount > 0)
            <p class="quiz-subtitle">全{{ $questionCount }}問・四択</p>
            @else
            <p class="quiz-subtitle">現在、出題できる問題がありません。</p>
            @endif

            @if ($questionCount > 0)
            <form method="POST" action="{{ route('quiz.start') }}">
                @csrf
                <button class="quiz-primary" type="submit">スタート</button>
            </form>
            @endif
        </section>
    </main>
</body>

</html>
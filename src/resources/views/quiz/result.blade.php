<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>回答結果 | ITパスポート問題集</title>
    <link rel="stylesheet" href="{{ asset('css/quiz.css') }}">
</head>
<body class="quiz-body">
    <main class="quiz-page quiz-result-page">
        <section class="quiz-card quiz-result-card">
            <header class="result-summary">
                <p class="result-heading">最終結果</p>
                <h1>{{ $correctCount }}問正解！</h1>
                <p>全{{ $totalQuestions }}問中、{{ $correctCount }}問に正解しました。</p>
            </header>

            <h2 class="result-list-heading">回答した問題</h2>

            @php
                $choiceLabels = [1 => 'ア', 2 => 'イ', 3 => 'ウ', 4 => 'エ'];
            @endphp

            <div class="result-list">
                @foreach ($results as $item)
                    <article class="result-item {{ $item['is_correct'] ? 'is-correct' : 'is-incorrect' }}">
                        <div class="result-item-heading">
                            <h3>
                                第{{ $item['number'] }}問
                                {{ $item['question']->question_text }}
                            </h3>
                            <span class="result-badge">
                                {{ $item['is_correct'] ? '正解' : '不正解' }}
                            </span>
                        </div>

                        <p class="result-answer">
                            <span>あなたの回答</span>
                            {{ $choiceLabels[$item['selected_choice_no']] ?? $item['selected_choice_no'] }}.
                            {{ $item['selected_choice_text'] }}
                        </p>

                        <p class="result-answer">
                            <span>正解</span>
                            {{ $choiceLabels[$item['correct_choice_no']] ?? $item['correct_choice_no'] }}.
                            {{ $item['correct_choice_text'] }}
                        </p>

                        <div class="result-explanation">
                            <strong>解説</strong>
                            <p>{{ $item['explanation'] ?: '解説は登録されていません。' }}</p>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="result-actions">
                <a class="quiz-primary" href="{{ route('quiz.home') }}">トップページへ戻る</a>
            </div>
        </section>
    </main>
</body>
</html>
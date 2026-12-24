<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>問題 {{ $questionNumber }} | ITパスポート問題集</title>
    <link rel="stylesheet" href="{{ asset('css/quiz.css') }}">
</head>

<body class="quiz-body">
    @include('quiz.header')
    <main class="quiz-page">
        <section class="quiz-card">
            <div class="quiz-progress-row">
                <p class="quiz-progress">
                    第{{ $questionNumber }}問 ／ 全{{ $totalQuestions }}問
                </p>

                <span class="quiz-genre-name">
                    {{ $question->genre->name }}
                </span>
            </div>

            <h1 class="quiz-question-title">{{ $question->question_text }}</h1>
            <p class="quiz-instruction">答えをひとつ選んでください。</p>

            @if ($question->image_path)
            @php
            $imagePath = ltrim($question->image_path, '/');

            $imageUrl = str_starts_with($imagePath, 'storage/')
            ? asset($imagePath)
            : asset('storage/' . $imagePath);
            @endphp

            <img
                class="quiz-image"
                src="{{ $imageUrl }}"
                alt="問題の画像">
            @endif

            <form
                id="answerForm"
                method="POST"
                action="{{ route('quiz.answer', ['number' => $questionNumber]) }}">
                @csrf

                <div class="quiz-choices">
                    @php
                    $choiceLabels = [1 => 'ア', 2 => 'イ', 3 => 'ウ', 4 => 'エ'];
                    @endphp

                    @foreach ($question->choices as $choice)
                    <label class="quiz-choice">
                        <input
                            type="radio"
                            name="choice_no"
                            value="{{ $choice->choice_no }}"
                            required>
                        <span>
                            {{ $choiceLabels[$choice->choice_no] ?? $choice->choice_no }}.
                            {{ $choice->choice_text }}
                        </span>
                    </label>
                    @endforeach
                </div>

                <div class="quiz-actions">
                    <button
                        class="quiz-primary"
                        id="nextButton"
                        type="submit"
                        disabled>
                        {{ $questionNumber === $totalQuestions ? '回答結果へ' : '次の問題へ' }}
                    </button>
                </div>
            </form>
        </section>
    </main>

    <script>
        const answerInputs = document.querySelectorAll('input[name="choice_no"]');
        const nextButton = document.getElementById('nextButton');

        answerInputs.forEach((input) => {
            input.addEventListener('change', () => {
                nextButton.disabled = false;
            });
        });
    </script>
</body>

</html>
@extends('admin.layout')

@section('title', 'CSV内容確認')

@section('content')
    <p class="eyebrow">問題管理</p>
    <h1 class="page-title">CSV内容確認</h1>

    @if ($importErrors !== [])
        <div class="error-list">
            <p>エラーがあるため、問題は登録されません。</p>
            <ul>
                @foreach ($importErrors as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <p class="page-description">
            {{ count($previewRows) }}件の問題を登録できます。内容を確認してください。
        </p>
    @endif

    @foreach ($previewRows as $index => $row)
        <article class="question-card">
            <div class="question-meta">
                <span>No. {{ $index + 1 }}</span>
                <span class="genre-badge">{{ $row['genre_name'] }}</span>
            </div>

            <p class="question-text">{{ $row['question_text'] }}</p>

            <div class="choices">
                @foreach ($row['choices'] as $choiceIndex => $choiceText)
                    <div class="choice">
                        <span>{{ $choiceIndex + 1 }}.</span>
                        <span>{{ $choiceText }}</span>
                    </div>
                @endforeach
            </div>

            <p>正解番号：{{ $row['correct_choice_no'] }}</p>
            <p>解説：{{ $row['explanation'] ?: 'なし' }}</p>
        </article>
    @endforeach

    <div class="form-actions">
        <a class="button" href="{{ route('admin.questions.import') }}">CSVを選び直す</a>

        @if ($importErrors === [] && count($previewRows) > 0)
            <form method="POST" action="{{ route('admin.questions.import.store') }}">
                @csrf
                <button class="button button-primary" type="submit">
                    一括登録する
                </button>
            </form>
        @endif
    </div>
@endsection
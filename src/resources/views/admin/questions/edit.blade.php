@extends('admin.layout')

@section('title', '問題編集')

@section('content')
@php
$choicesByNo = $question->choices->keyBy('choice_no');
@endphp

<p class="eyebrow">問題管理</p>
<h1 class="page-title">問題編集</h1>
<p class="page-description">登録済みの問題を修正します。</p>

@if ($errors->any())
<ul class="error-list">
    @foreach ($errors->all() as $error)
    <li>{{ $error }}</li>
    @endforeach
</ul>
@endif

<form
    action="{{ route('admin.questions.update', ['question' => $question->id]) }}"
    method="POST"
    enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="form-card">
        <div class="form-group edit-meta">
            <div>
                <label class="form-label" for="genre_id">ジャンル</label>
                <select class="form-control genre-select" name="genre_id" id="genre_id" required>
                    @foreach ($genres as $genre)
                    <option
                        value="{{ $genre->id }}"
                        @selected(old('genre_id', $question->genre_id) == $genre->id)
                        >
                        {{ $genre->name }}
                    </option>
                    @endforeach
                </select>
            </div>

            <span class="question-id">No. {{ sprintf('%03d', $question->id) }}</span>
        </div>

        <div class="form-group">
            <label class="form-label" for="question_text">問題文</label>
            <textarea
                class="form-control"
                name="question_text"
                id="question_text"
                rows="2"
                required>{{ old('question_text', $question->question_text) }}</textarea>
        </div>

        <div class="form-group">
            <span class="form-label">選択肢（4つ）</span>
            <div class="choice-grid">
                @for ($i = 1; $i <= 4; $i++)
                    @php
                    $choice=$choicesByNo->get($i);
                    @endphp
                    <div>
                        <label class="form-label" for="choice_{{ $i }}">
                            選択肢 {{ $i }}
                        </label>
                        <input
                            class="form-control"
                            type="text"
                            name="choices[{{ $i }}]"
                            id="choice_{{ $i }}"
                            value="{{ old('choices.' . $i, $choice?->choice_text ?? '') }}"
                            required>
                    </div>
                    @endfor
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="correct_choice_no">正解の番号</label>
            <select
                class="form-control answer-select"
                name="correct_choice_no"
                id="correct_choice_no"
                required>
                @for ($i = 1; $i <= 4; $i++)
                    @php
                    $choiceText=old( 'choices.' . $i,
                    $choicesByNo->get($i)?->choice_text ?? '選択肢 ' . $i
                    );
                    @endphp

                    <option
                        value="{{ $i }}"
                        @selected(old('correct_choice_no', $question->correct_choice_no) == $i)
                        >
                        {{ $i }} / {{ $choiceText }}
                    </option>
                    @endfor
            </select>
        </div>

        <div class="hidden-option">
            <input type="hidden" name="is_hidden" value="0">
            <label>
                <input
                    type="checkbox"
                    name="is_hidden"
                    value="1"
                    @checked(old('is_hidden', $question->is_hidden))
                >
                非表示にする
            </label>
        </div>

        <p class="form-label">※任意追加項目</p>

        <div class="form-group extra-field-content">
            <span class="form-label">画像</span>

            @if ($question->image_path)
            @php
            $imagePath = ltrim($question->image_path, '/');
            $imageUrl = str_starts_with($imagePath, 'storage/')
            ? asset($imagePath)
            : asset('storage/' . $imagePath);
            @endphp

            <img
                class="current-image-preview"
                src="{{ $imageUrl }}"
                alt="現在の画像">

            <label class="image-remove-option">
                <input
                    type="checkbox"
                    name="remove_image"
                    value="1"
                    @checked(old('remove_image'))>
                現在の画像を削除する
            </label>
            @endif

            <label class="form-label" for="image">新しい画像を選択</label>
            <input
                class="form-control"
                type="file"
                name="image"
                id="image"
                accept=".jpg,.jpeg,.png,.webp">

            <p class="image-help">
                新しい画像を選ぶと差し替えます。何も選ばず削除にもチェックしない場合は、現在の画像を維持します。
            </p>
        </div>

        <div class="form-group">
            <label class="form-label" for="explanation">解説</label>
            <textarea
                class="form-control"
                name="explanation"
                id="explanation"
                rows="3">{{ old('explanation', $question->explanation) }}</textarea>
        </div>
    </div>

    <div class="form-actions">
        <a class="button" href="{{ route('admin.questions.index') }}">一覧に戻る</a>
        <button class="button button-primary" type="submit">変更を保存</button>
    </div>
</form>
@endsection
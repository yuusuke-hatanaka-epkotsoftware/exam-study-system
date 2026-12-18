@extends('admin.layout')

@section('title', '問題作成')

@section('content')
    <p class="eyebrow">問題管理</p>
    <h1 class="page-title">問題作成</h1>
    <p class="page-description">ジャンル、問題文、4つの選択肢と正解を入力します。</p>

    @if ($errors->any())
        <ul class="error-list">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form
        action="{{ route('admin.questions.store') }}"
        method="POST"
        onsubmit="return confirm('この内容で問題を登録しますか？');"
    >
        @csrf

        <div class="form-card">
            <div class="form-group">
                <label class="form-label" for="genre_id">ジャンル</label>
                <select class="form-control genre-select" name="genre_id" id="genre_id" required>
                    <option value="">選択してください</option>
                    @foreach ($genres as $genre)
                        <option
                            value="{{ $genre->id }}"
                            @selected(old('genre_id') == $genre->id)
                        >
                            {{ $genre->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label class="form-label" for="question_text">問題文</label>
                <textarea
                    class="form-control"
                    name="question_text"
                    id="question_text"
                    rows="2"
                    required
                >{{ old('question_text') }}</textarea>
            </div>

            <div class="form-group">
                <span class="form-label">選択肢（4つ）</span>
                <div class="choice-grid">
                    @for ($i = 1; $i <= 4; $i++)
                        <div>
                            <label class="form-label" for="choice_{{ $i }}">
                                選択肢 {{ $i }}
                            </label>
                            <input
                                class="form-control"
                                type="text"
                                name="choices[{{ $i }}]"
                                id="choice_{{ $i }}"
                                value="{{ old('choices.' . $i) }}"
                                required
                            >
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
                    required
                >
                    <option value="">選択してください</option>
                    @for ($i = 1; $i <= 4; $i++)
                        <option
                            value="{{ $i }}"
                            @selected(old('correct_choice_no') == $i)
                        >
                            {{ $i }} / {{ old('choices.' . $i, '選択肢 ' . $i) }}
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
                        @checked(old('is_hidden'))
                    >
                    登録時から非表示にする
                </label>
            </div>

            <details class="extra-fields">
                <summary>追加項目（任意）</summary>

                <div class="form-group extra-field-content">
                    <label class="form-label" for="image_path">画像パス</label>
                    <input
                        class="form-control"
                        type="text"
                        name="image_path"
                        id="image_path"
                        value="{{ old('image_path') }}"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="explanation">解説</label>
                    <textarea
                        class="form-control"
                        name="explanation"
                        id="explanation"
                        rows="3"
                    >{{ old('explanation') }}</textarea>
                </div>
            </details>
        </div>

        <div class="form-actions">
            <a class="button" href="{{ route('admin.questions.index') }}">一覧に戻る</a>
            <button class="button button-primary" type="submit">問題を登録</button>
        </div>
    </form>
@endsection
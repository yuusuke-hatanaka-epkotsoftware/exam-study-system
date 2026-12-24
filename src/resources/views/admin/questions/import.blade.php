@extends('admin.layout')

@section('title', 'CSV一括登録')

@section('content')
<p class="eyebrow">問題管理</p>
<h1 class="page-title">CSV一括登録</h1>
<p class="page-description">
    CSVファイルを選択して、取り込み内容を確認します。
</p>

<form
    action="{{ route('admin.questions.import.preview') }}"
    method="POST"
    enctype="multipart/form-data">
    @csrf

    <div class="form-card">
        <div class="form-group">
            <label class="form-label" for="csv_file">CSVファイル</label>
            <input
                class="form-control"
                type="file"
                name="csv_file"
                id="csv_file"
                accept=".csv,text/csv"
                required>
            @error('csv_file')
            <p class="error-message">{{ $message }}</p>
            @enderror
            <p class="field-help">
                <a href="{{ route('admin.questions.import.template') }}">
                    CSVひな形をダウンロード
                </a>
                して入力してください。正解番号は1〜4です。
            </p>
        </div>
    </div>

    <div class="form-actions">
        <a class="button" href="{{ route('admin.questions.index') }}">戻る</a>
        <button class="button button-primary" type="submit">内容を確認</button>
    </div>
</form>
@endsection
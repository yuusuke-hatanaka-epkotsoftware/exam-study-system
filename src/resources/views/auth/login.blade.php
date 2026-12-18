<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ログイン | ITパスポート問題集</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
    <main>
        <section class="login-card">
            <p class="brand-label">ITパスポート問題集 / 管理画面</p>
            <h1>ログイン</h1>
            <p class="description">メールアドレスとパスワードを入力してください。</p>

            @if ($errors->any())
                <ul class="error-list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div class="form-group">
                    <label for="email">メールアドレス</label>
                    <input
                        type="email"
                        name="email"
                        id="email"
                        value="{{ old('email') }}"
                        placeholder="メールアドレスを入力"
                        autocomplete="username"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="password">パスワード</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="パスワードを入力"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button type="submit">ログイン</button>
            </form>
        </section>
    </main>

    <footer>ITパスポート問題集 / 管理画面</footer>
</body>
</html>
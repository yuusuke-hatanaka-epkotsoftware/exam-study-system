<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '管理画面') | ITパスポート問題集</title>

    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">

</head>

<body>
    <header class="admin-header">
        <div class="brand">
            <a class="brand-home" href="{{ route('admin.questions.index') }}">
                <span class="brand-mark">IT</span>
                <span>ITパスポート問題集</span>
            </a>
            <span class="brand-subtitle">管理画面</span>
        </div>

        <form class="logout-form" action="{{ route('logout') }}" method="POST">
            @csrf
            <button class="button button-logout" type="submit">ログアウト</button>
        </form>
    </header>

    <main class="admin-main">
        @yield('content')
    </main>

    <footer class="admin-footer">
        ITパスポート問題集 / 管理画面
    </footer>

    @yield('scripts')
</body>

</html>
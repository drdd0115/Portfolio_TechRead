<!doctype html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- ReactからLaravelのAPIへPOST/PATCHするためにCSRFトークンを渡す --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TechRead</title>

    @viteReactRefresh
    @vite([
        'resources/css/app.css',
        'resources/js/react/main.tsx'
    ])
</head>
<body>
    {{-- 認証後のMVP画面はReact側で描画する --}}
    <div id="app"></div>
</body>
</html>

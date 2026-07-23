<!doctype html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- ReactからLaravelのAPIへPOST/PATCHするためにCSRFトークンを渡す --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TechRead</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Noto+Sans+JP:wght@400;500;600;700&display=swap" rel="stylesheet">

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

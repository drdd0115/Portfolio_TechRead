<!doctype html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>TechFeed</title>

    @viteReactRefresh
    @vite([
        'resources/css/app.css',
        'resources/js/react/main.tsx'
    ])
</head>
<body>
    <div id="app"></div>
</body>
</html>


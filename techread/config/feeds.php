<?php

return [
    // feed URLは環境ごとに変えられるよう.envから読み込む
    'sources' => [
        'qiita' => [
            'feed_url' => env('QIITA_FEED_URL', ''),
        ],
        'zenn' => [
            'feed_url' => env('ZENN_FEED_URL', ''),
        ],
    ],
];

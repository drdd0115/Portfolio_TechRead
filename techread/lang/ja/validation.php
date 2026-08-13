<?php

return [
    'required' => ':attributeは必須です。',
    'string' => ':attributeは文字列で入力してください。',
    'email' => ':attributeには有効なメールアドレスを入力してください。',
    'boolean' => ':attributeはtrueまたはfalseで指定してください。',
    'confirmed' => ':attributeと確認用の入力が一致しません。',
    'same' => ':attributeと:otherは同じ内容を入力してください。',
    'unique' => 'この:attributeはすでに使用されています。',
    'current_password' => 'パスワードが正しくありません。',

    'min' => [
        'numeric' => ':attributeは:min以上にしてください。',
        'file' => ':attributeは:minKB以上のファイルにしてください。',
        'string' => ':attributeは:min文字以上で入力してください。',
        'array' => ':attributeは:min個以上指定してください。',
    ],

    'max' => [
        'numeric' => ':attributeは:max以下にしてください。',
        'file' => ':attributeは:maxKB以下のファイルにしてください。',
        'string' => ':attributeは:max文字以内で入力してください。',
        'array' => ':attributeは:max個以下で指定してください。',
    ],

    'password' => [
        'letters' => ':attributeには文字を含めてください。',
        'mixed' => ':attributeには大文字と小文字を含めてください。',
        'numbers' => ':attributeには数字を含めてください。',
        'symbols' => ':attributeには記号を含めてください。',
        'uncompromised' => '入力された:attributeは漏洩した可能性があります。別のものを指定してください。',
    ],

    'custom' => [
        'password_confirmation' => [
            'same' => 'パスワードと確認用パスワードが一致しません。',
        ],
    ],

    'attributes' => [
        'name' => 'ユーザー名',
        'email' => 'メールアドレス',
        'password' => 'パスワード',
        'password_confirmation' => '確認用パスワード',
        'current_password' => '現在のパスワード',
        'remember' => 'ログイン状態の保持',
    ],
];

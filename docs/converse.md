# Laravel Converse

## Install Converse

```shell
composer require laravel/converse
php artisan converse:install
```

## config/converse.php

`connections`に追加。
通常は`config/line.php`と同じ設定を使用する。
```php
    'connections' => [
        'line' => [
            'driver' => 'line',
        ],
    ],
```

別のボットを使用する場合は`channel_token`と`channel_secret`を追加。
```php
    'connections' => [
        'line2' => [
            'driver' => 'line',
            'channel_token' => env('LINE_BOT_CHANNEL_TOKEN_2'),
            'channel_secret' => env('LINE_BOT_CHANNEL_SECRET_2'),
        ],
    ],
```

## Webhook

```
https://.../converse/{agent}/line
```

```
https://.../converse/{agent}/line2
```

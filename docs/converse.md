# Laravel Converse

## Install Converse

```shell
composer require laravel/converse
php artisan converse:install
```

## 設定

`config/converse.php`の`connections`に追加。
通常は`config/line.php`と同じ`channel_token`と`channel_secret`を使用する。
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

ルーティングは`converse/{bot}/{connection}`なので複数のURLを使用できる。

```
https://.../converse/{bot}/line
```

```
https://.../converse/{bot}/line2
```

## routes/bot.php

```php
use App\Ai\Agents\Assistant;
use Laravel\Converse\Facades\Converse;

Converse::agent('assistant', Assistant::class)
    ->connections(['line']);
```

# Agent Kit

[Laravel Agent Kit](https://github.com/laravel/agent-kit) を使った新規LINEチャットボットの作り方。

## アプリケーションの作成

```shell
composer create-project laravel/agent-kit line-bot
```

チャットボットを動かすにはデータベースとキューが必要。

## AIプロバイダー

好みで設定。

## LINE SDKのインストール
```
composer require revolution/laravel-line-sdk
```

[LINE Developers console](https://developers.line.biz/) で新規チャンネルを作り、チャネルアクセストークン（長期）とチャネルシークレットを取得し、`.env`で設定。

```
LINE_BOT_CHANNEL_TOKEN=
LINE_BOT_CHANNEL_SECRET=
```

QRコードを使ってボットを友達として追加。

ボットをグループに参加させるには [LINE Official Account Manager](https://manager.line.biz/) で許可する変更が必要。デフォルトでは許可してない。

## config/converse.php

```php
'connections' => [
    'line' => [
        'driver' => 'line',
    ],
],
```

## routes/bot.php

Agent KitではAssistantエージェントが最初から作られているので`connections()`で`line`を指定するだけで使えるようになる。

```php
use App\Ai\Agents\Assistant;
use Laravel\Converse\Facades\Converse;

Converse::agent('assistant', Assistant::class)
    ->connections(['line']);
```

## デプロイ

自分一人で使うだけなら [Laravel Cloud](https://cloud.laravel.com/) にデプロイするのが一番簡単で低コスト。独自ドメインは不要で`laravel.cloud`で十分。

## Webhook

LINE Developers consoleでWebhook URLを登録。

```
https://example.com/converse/assistant/line
```

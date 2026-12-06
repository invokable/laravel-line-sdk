# Agent Kit

How to build a new LINE chatbot with [Laravel Agent Kit](https://github.com/laravel/agent-kit).

## Create the application

```shell
composer create-project laravel/agent-kit line-bot
```

The chatbot needs a database and a queue, so set both up as part of the project setup.

## AI provider

Configure whichever AI provider you prefer.

## Install the LINE SDK

```shell
composer require revolution/laravel-line-sdk
```

Create a new channel in the [LINE Developers console](https://developers.line.biz/), get a (long-lived) channel access token and the channel secret, and set them in `.env`.

```dotenv
LINE_BOT_CHANNEL_TOKEN=
LINE_BOT_CHANNEL_SECRET=
```

Add the bot as a friend using the QR code shown in the console.

To let the bot join group chats, allow it in the [LINE Official Account Manager](https://manager.line.biz/). Group participation is not allowed by default.

## config/converse.php

Add a `line` connection. It uses the credentials from `.env` above.

```php
'connections' => [
    'line' => [
        'driver' => 'line',
    ],
],
```

## routes/bot.php

Agent Kit already creates an `Assistant` agent, so just add `line` to its `connections()`.

```php
use App\Ai\Agents\Assistant;
use Laravel\Converse\Facades\Converse;

Converse::agent('assistant', Assistant::class)
    ->connections(['line']);
```

## Deploy

If the bot is only for your own use, deploying to [Laravel Cloud](https://cloud.laravel.com/) is the easiest and cheapest option. A custom domain is not required; the `laravel.cloud` domain is enough.

## Webhook

Register the webhook URL in the LINE Developers console.

```
https://example.com/converse/assistant/line
```

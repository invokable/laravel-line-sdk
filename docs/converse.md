# Laravel Converse

This package includes a LINE driver for [Laravel Converse](https://github.com/laravel/converse), so a Converse bot, including a `laravel/ai` agent, can hold conversations over the LINE Messaging API.

The driver is registered automatically as soon as `laravel/converse` is installed in a project that already uses this SDK. There is nothing to configure on the LINE SDK side.

## Install Converse

```shell
composer require laravel/converse
php artisan converse:install
```

The install command publishes `config/converse.php` and `routes/bot.php`, and offers to run the Converse database migrations.

Converse answers webhooks from a queued job, so a queue worker must be running on your application's default queue connection.

## Connection

Add a `line` connection to the `connections` array in `config/converse.php`.

```php
'connections' => [
    'line' => [
        'driver' => 'line',
    ],
],
```

Without its own credentials, the connection reuses the `channel_token` and `channel_secret` from `config/line.php`, so an existing Messaging API channel can be used as-is.

To run a different bot in the same project, add another connection with its own credentials.

```php
'connections' => [
    'line2' => [
        'driver' => 'line',
        'channel_token' => env('LINE_BOT_CHANNEL_TOKEN_2'),
        'channel_secret' => env('LINE_BOT_CHANNEL_SECRET_2'),
    ],
],
```

## Define the bot

Register the connection on a bot in `routes/bot.php`.

```php
use App\Ai\Agents\Assistant;
use Laravel\Converse\Facades\Converse;

Converse::agent('assistant', Assistant::class)
    ->connections(['line']);
```

## Webhook

Converse routes webhooks to `converse/{bot}/{connection}`. Set the webhook URL of the LINE channel in the LINE Developers console to the URL for your bot and connection.

```
https://example.com/converse/assistant/line
```

Each bot and connection pair has its own URL, so one project can expose several bots, for example `https://example.com/converse/assistant/line2` for the `line2` connection above.

The driver verifies the `X-Line-Signature` header before any event is handled.

## Behavior

- Only text message events are handled. Other event types and message types are ignored.
- In a 1:1 chat, every message is delivered to the bot. In groups and rooms, only messages that mention the bot are delivered.
- Replies are sent with the reply token of the incoming message, so replies do not consume the push message quota.
- While the bot is preparing a reply, the driver displays the loading animation in 1:1 chats.
- Markdown content is sent as plain text.

<?php

declare(strict_types=1);

namespace Revolution\Line\Converse;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Support\Facades\Http;
use Laravel\Converse\BotEvents\Message;
use Laravel\Converse\Cards\Card;
use Laravel\Converse\Contracts\Drivers\ReceivesWebhooks;
use Laravel\Converse\Contracts\Drivers\SupportsUpdateStatuses;
use Laravel\Converse\Drivers\Driver;
use Laravel\Converse\Enums\ThreadStatus;
use Laravel\Converse\Markdown;
use Laravel\Converse\SentMessage;
use Laravel\Converse\Thread;
use Laravel\Converse\User;
use LINE\Clients\MessagingApi\Api\MessagingApiApi;
use LINE\Clients\MessagingApi\Configuration;
use LINE\Parser\EventRequestOptions;
use LINE\Parser\EventRequestParser;
use LINE\Webhook\Model\Event;
use LINE\Webhook\Model\GroupSource;
use LINE\Webhook\Model\MessageEvent;
use LINE\Webhook\Model\RoomSource;
use LINE\Webhook\Model\TextMessageContent;
use LINE\Webhook\Model\UserMentionee;
use LINE\Webhook\Model\UserSource;
use Revolution\Line\Facades\Bot;
use Revolution\Line\Messaging\BotClient;
use Revolution\Line\Messaging\Http\Middleware\ValidateSignature;

class LineDriver extends Driver implements ReceivesWebhooks, SupportsUpdateStatuses
{
    /**
     * Convert the webhook payload into bot events.
     *
     * @param  array<string, mixed>  $payload
     * @return iterable<int, Message>
     */
    public function events(array $payload): iterable
    {
        $events = $this->parseEvent($payload);

        foreach ($events as $event) {
            if (! $event instanceof MessageEvent) {
                continue;
            }

            if ($event->getMode() !== 'active') {
                continue;
            }

            $message = $event->getMessage();
            if (! $message instanceof TextMessageContent) {
                continue;
            }

            $thread = $this->thread($event);
            $thread->putMeta('reply_token', $event->getReplyToken());

            yield Message::make(
                thread: $thread,
                text: $message->getText(),
                user: $this->user($event),
                sentAt: CarbonImmutable::createFromTimestampMsUTC($event->getTimestamp()),
            )->withId($message->getId())
                ->withEventId($event->getWebhookEventId())
                ->withDirectMessage($event->getSource() instanceof UserSource)
                ->withMention($this->isSelf($message));
        }
    }

    /**
     * @return Event[]
     */
    public function parseEvent(array $payload): array
    {
        return EventRequestParser::parseEventRequest(
            body: json_encode($payload),
            channelSecret: $this->config['channel_secret'] ?? config('line.bot.channel_secret'),
            signature: 'skip',
            options: new EventRequestOptions(fn () => true),
        )->getEvents();
    }

    protected function thread(MessageEvent $event): Thread
    {
        $source = $event->getSource();

        if ($source instanceof UserSource) {
            return new Thread(
                connection: $this->connection(),
                channel: $source->getUserId(),
                id: $source->getUserId(),
                user: new User(id: $source->getUserId()),
                directMessage: true,
            );
        }

        if ($source instanceof GroupSource) {
            return new Thread(
                connection: $this->connection(),
                channel: $source->getGroupId(),
                id: $source->getGroupId(),
                user: new User(id: $source->getUserId()),
            );
        }

        if ($source instanceof RoomSource) {
            return new Thread(
                connection: $this->connection(),
                channel: $source->getRoomId(),
                id: $source->getRoomId(),
                user: new User(id: $source->getUserId()),
            );
        }

        return new Thread(
            connection: $this->connection(),
            channel: '',
        );
    }

    protected function user(MessageEvent $event): User
    {
        $source = $event->getSource();

        if ($source instanceof UserSource) {
            return new User(
                id: $source->getUserId(),
            );
        }

        if ($source instanceof GroupSource) {
            return new User(
                id: $source->getUserId(),
            );
        }

        if ($source instanceof RoomSource) {
            return new User(
                id: $source->getUserId(),
            );
        }

        return User::anonymous();
    }

    protected function isSelf(TextMessageContent $message): bool
    {
        $mentionees = $message->getMention()->getMentionees();

        /** @var UserMentionee $mentionee */
        if (array_any($mentionees, fn ($mentionee) => $mentionee->getIsSelf())) {
            return true;
        }

        return false;
    }

    /**
     * Send a message to the given thread.
     */
    public function sendMessage(Thread $thread, Card|string|Markdown $content): SentMessage
    {
        return $this->forThread($thread, function () use ($thread, $content): SentMessage {
            $text = $content instanceof Markdown ? $content->content() : $content;

            $response = Bot::unless(empty($this->config['channel_token']), function (BotClient $bot) {
                $bot->botUsing($this->bot());
            })->reply(token: $thread->meta('reply_token'))->text($text);

            /** @var \LINE\Clients\MessagingApi\Model\SentMessage $sendMessage */
            $sendMessage = head($response->getSentMessages());

            return new SentMessage($thread, $sendMessage->getId(), json_decode((string) $response, true));
        });
    }

    public function updateStatus(Thread $thread, ThreadStatus|string|null $status = null): void
    {
        Http::line()->post('v2/bot/chat/loading/start', [
            'chatId' => $thread->user()->id(),
            'loadingSeconds' => 60,
        ]);
    }

    /**
     * Determine if the incoming webhook is authentic.
     */
    public function verify(Request $request): bool
    {
        $secret = empty($this->config['channel_secret']) ? '' : ':'.$this->config['channel_secret'];

        return app(Pipeline::class)
            ->send($request)
            ->through(ValidateSignature::class.$secret)
            ->finally(fn ($request) => false)
            ->then(fn ($request) => true);
    }

    protected function bot(): MessagingApiApi
    {
        $config = (new Configuration)->setAccessToken($this->config['channel_token'] ?? '');

        return new MessagingApiApi(config: $config);
    }
}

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
use Laravel\Converse\Contracts\Drivers\SupportsCreateInlineResponses;
use Laravel\Converse\Contracts\Drivers\SupportsUpdateStatuses;
use Laravel\Converse\Drivers\Driver;
use Laravel\Converse\Enums\ThreadStatus;
use Laravel\Converse\Markdown;
use Laravel\Converse\SentMessage;
use Laravel\Converse\Thread;
use Laravel\Converse\User;
use LINE\Parser\EventRequestOptions;
use LINE\Parser\EventRequestParser;
use LINE\Parser\Exception\InvalidEventRequestException;
use LINE\Parser\Exception\InvalidSignatureException;
use LINE\Webhook\Model\Event;
use LINE\Webhook\Model\GroupSource;
use LINE\Webhook\Model\MessageEvent;
use LINE\Webhook\Model\RoomSource;
use LINE\Webhook\Model\TextMessageContent;
use LINE\Webhook\Model\UserSource;
use Revolution\Line\Facades\Bot;
use Revolution\Line\Messaging\Http\Middleware\ValidateSignature;
use Symfony\Component\HttpFoundation\Response;

class LineDriver extends Driver implements ReceivesWebhooks, SupportsCreateInlineResponses, SupportsUpdateStatuses
{
    /**
     * Convert the webhook payload into bot events.
     *
     * @param  array<string, mixed>  $payload
     * @return iterable<int, Message>
     */
    public function events(array $payload): iterable
    {
        info('events', $payload);

        $events = $this->parseEvent($payload);

        foreach ($events as $event) {
            info('event', json_decode((string) $event, true));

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
            info('thread', $thread->toArray());

            yield Message::make(
                thread: $thread,
                text: $message->getText(),
                user: $this->user($event),
                sentAt: CarbonImmutable::createFromTimestamp($event->getTimestamp(), timezone: 'UTC'),
            )->withId($message->getId())->withEventId($event->getWebhookEventId());
        }
    }

    /**
     * @return Event[]
     *
     * @throws InvalidSignatureException
     * @throws InvalidEventRequestException
     */
    public function parseEvent(array $payload): array
    {
        return EventRequestParser::parseEventRequest(
            body: json_encode($payload),
            channelSecret: config('line.bot.channel_secret'),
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
                id: $source->getUserId()
            );
        }

        if ($source instanceof GroupSource) {
            return new User(
                id: $source->getUserId()
            );
        }

        if ($source instanceof RoomSource) {
            return new User(
                id: $source->getUserId()
            );
        }

        return User::anonymous();
    }

    /**
     * Send a message to the given thread.
     */
    public function sendMessage(Thread $thread, Card|string|Markdown $content): SentMessage
    {
        info('sendMessage.thread', $thread->toArray());
        info('sendMessage.content', [$content]);

        return $this->forThread($thread, function () use ($thread, $content): SentMessage {
            $text = $content instanceof Markdown ? $content->content() : $content;

            $response = Bot::reply(token: $thread->meta('reply_token'))->text($text);

            /** @var \LINE\Clients\MessagingApi\Model\SentMessage $sendMessage */
            $sendMessage = head($response->getSentMessages());

            return new SentMessage($thread, $sendMessage->getId(), json_decode((string) $response));
        });
    }

    public function updateStatus(Thread $thread, ThreadStatus|string|null $status = null): void
    {
        info('updateStatus', $thread->toArray());

        if ($status === ThreadStatus::Idle) {
            return;
        }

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
        info('verify', $request->all());

        return app(Pipeline::class)
            ->send($request)
            ->through(ValidateSignature::class)
            ->finally(fn ($request) => false)
            ->then(fn ($request) => true);
    }

    public function createInlineResponse(Request $request): ?Response
    {
        info('createInlineResponse', $request->all());

        return response()->json(['status' => 'ok']);
    }
}

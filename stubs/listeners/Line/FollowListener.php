<?php

declare(strict_types=1);

namespace App\Listeners\Line;

use LINE\Webhook\Model\FollowEvent;
use LINE\Webhook\Model\UserSource;

class FollowListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(FollowEvent $event): void
    {
        $source = $event->getSource();
        $follow = $event->getFollow();

        if ($source instanceof UserSource) {
            $id = $source->getUserId();
        }

        info($source);
    }
}

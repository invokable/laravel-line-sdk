<?php

declare(strict_types=1);

namespace App\Listeners\Line;

use LINE\Webhook\Model\GroupSource;
use LINE\Webhook\Model\LeaveEvent;

class LeaveListener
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
    public function handle(LeaveEvent $event): void
    {
        $source = $event->getSource();

        if ($source instanceof GroupSource) {
            $id = $source->getGroupId();
        }

        info($source);
    }
}

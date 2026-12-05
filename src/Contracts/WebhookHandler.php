<?php

declare(strict_types=1);

namespace Revolution\Line\Contracts;

use Illuminate\Http\Request;

interface WebhookHandler
{
    public function __invoke(Request $request): mixed;
}

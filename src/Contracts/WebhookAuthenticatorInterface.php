<?php

namespace Tao309\MessengerBot\Contracts;

use Illuminate\Http\Request;

interface WebhookAuthenticatorInterface
{
    public function authenticate(Request $request, string $botKey): bool;
}

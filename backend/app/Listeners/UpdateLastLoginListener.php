<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UserLoggedIn;

class UpdateLastLoginListener
{
    public function handle(UserLoggedIn $event): void
    {
        $event->user->update([
            'last_login_at' => now(),
            'last_login_ip' => $event->ip,
        ]);
    }
}

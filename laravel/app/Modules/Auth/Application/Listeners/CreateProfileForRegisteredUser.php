<?php

declare(strict_types=1);

namespace App\Modules\Auth\Application\Listeners;

use App\Models\Profile;
use App\Modules\Auth\Domain\Events\UserRegistered;

class CreateProfileForRegisteredUser
{
    public function handle(UserRegistered $event): void
    {
        Profile::query()->firstOrCreate(
            ['user_id' => $event->user->id],
            [
                'tenant_id' => $event->user->tenant_id,
                'display_name' => trim($event->user->first_name . ' ' . $event->user->last_name),
                'preferences_json' => [
                    'locale' => $event->user->preferred_locale,
                    'timezone' => $event->user->timezone,
                ],
            ]
        );
    }
}

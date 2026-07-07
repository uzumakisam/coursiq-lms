<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Application\Listeners\CreateProfileForRegisteredUser;
use App\Modules\Auth\Domain\Events\UserRegistered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AuthModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Event::listen(UserRegistered::class, CreateProfileForRegisteredUser::class);
    }
}

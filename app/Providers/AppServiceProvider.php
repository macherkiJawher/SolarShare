<?php

namespace App\Providers;

use App\Support\NotificationUrl;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(
            fn (): Password => Password::min(8)->mixedCase()->numbers()->symbols()
        );

        View::composer(['layouts.front', 'layouts.admin'], function (ViewInstance $view): void {
            $user = Auth::user();
            $unreadNotificationsCount = 0;
            $recentUnreadNotifications = collect();
            $safeRecentUnreadNotificationIds = [];

            if ($user !== null) {
                $unreadNotificationsCount = $user->unreadNotifications()->count();
                $recentUnreadNotifications = $user->unreadNotifications()
                    ->latest()
                    ->limit(5)
                    ->get();
                $safeRecentUnreadNotificationIds = $recentUnreadNotifications
                    ->filter(fn ($notification): bool => NotificationUrl::isSafeInternal(
                        $notification->data['url'] ?? null
                    ))
                    ->modelKeys();
            }

            $view->with(compact(
                'unreadNotificationsCount',
                'recentUnreadNotifications',
                'safeRecentUnreadNotificationIds',
            ));
        });
    }
}

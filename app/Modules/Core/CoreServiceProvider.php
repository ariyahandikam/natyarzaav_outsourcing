<?php

namespace App\Modules\Core;

use App\Modules\Core\Models\AccidentCase;
use App\Modules\Core\Models\AppNotification;
use App\Modules\Core\Models\DriverTicket;
use App\Modules\Core\Models\LeaveRequest;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/Routes/web.php');

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $pendingKasuistisCount = 0;
            $pendingHelpdeskCount = 0;
            $pendingLeavesCount = 0;
            $unreadNotificationsCount = 0;

            if ($user) {
                try {
                    $unreadNotificationsCount = AppNotification::where('user_id', $user->id)
                        ->whereNull('read_at')
                        ->count();
                } catch (\Throwable) {
                    $unreadNotificationsCount = 0;
                }
            }

            if ($user && $user->can('kasuistis.manage')) {
                try {
                    $pendingKasuistisCount = AccidentCase::where('status', 'reported')->count();
                } catch (\Throwable) {
                    $pendingKasuistisCount = 0;
                }
            }

            if ($user && $user->can('helpdesk.manage')) {
                try {
                    $pendingHelpdeskCount = DriverTicket::where('status', 'open')->count();
                } catch (\Throwable) {
                    $pendingHelpdeskCount = 0;
                }
            }

            if ($user && $user->can('leaves.manage')) {
                try {
                    $pendingLeavesCount = LeaveRequest::where('status', 'pending')->count();
                } catch (\Throwable) {
                    $pendingLeavesCount = 0;
                }
            }

            $view->with([
                'pendingKasuistisCount' => $pendingKasuistisCount,
                'pendingHelpdeskCount' => $pendingHelpdeskCount,
                'pendingLeavesCount' => $pendingLeavesCount,
                'unreadNotificationsCount' => $unreadNotificationsCount,
            ]);
        });
    }
}

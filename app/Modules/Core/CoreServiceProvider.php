<?php

namespace App\Modules\Core;

use App\Modules\Core\Models\AccidentCase;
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

            if ($user && $user->can('kasuistis.manage')) {
                try {
                    $pendingKasuistisCount = AccidentCase::where('status', 'reported')->count();
                } catch (\Throwable) {
                    $pendingKasuistisCount = 0;
                }
            }

            $view->with('pendingKasuistisCount', $pendingKasuistisCount);
        });
    }
}

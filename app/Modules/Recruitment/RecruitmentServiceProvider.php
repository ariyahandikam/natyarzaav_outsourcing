<?php

namespace App\Modules\Recruitment;

use App\Modules\Recruitment\Models\DriverApplication;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class RecruitmentServiceProvider extends ServiceProvider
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
            $pendingRecruitmentCount = ($user && $user->can('recruitment.manage'))
                ? DriverApplication::whereIn('status', ['submitted', 'document_review'])->count()
                : 0;

            $view->with('pendingRecruitmentCount', $pendingRecruitmentCount);
        });
    }
}

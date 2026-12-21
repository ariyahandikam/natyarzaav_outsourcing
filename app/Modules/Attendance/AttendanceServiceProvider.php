<?php

namespace App\Modules\Attendance;

use App\Modules\Attendance\Models\AttendanceFaceProfile;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AttendanceServiceProvider extends ServiceProvider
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
            $pendingFaceCount = ($user && $user->can('attendance.face.approve'))
                ? AttendanceFaceProfile::where('status', 'pending')->count()
                : 0;

            $view->with('pendingFaceApprovalCount', $pendingFaceCount);
        });
    }
}

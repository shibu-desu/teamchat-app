<?php

namespace App\Providers;

use App\Models\Channel;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            $sidebarChannels = $user
                ? Channel::visibleTo($user)->orderBy('id')->get()
                : collect();
            $view->with('sidebarChannels', $sidebarChannels);
        });
    }
}

<?php

namespace App\Providers;

use App\Models\ButtonDesign;
use App\Models\Page;
use App\Models\SiteSettings;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot(): void
    {
        // ✅ SINGLE source of truth
    app()->singleton('siteSettings', function () {
        return SiteSettings::first();
    });

    // ✅ Share siteSettings to all views (NO DB query)
    View::composer('*', function ($view) {
        $view->with('siteSettings', app('siteSettings'));
    });

    // // ✅ Package WISE AI Model
    // View::composer('*', function ($view) {
    //     $data = getUserLastPackageAndModels();
    //     $selectedAiModel = Session::get('selectedAiModel');
    //     $view->with(array_merge($data, compact('selectedAiModel')));
    // });


    }
}
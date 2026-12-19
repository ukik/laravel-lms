<?php

use App\Modules\ACL\Http\Middleware\CheckOrganizationPermission;
use App\Modules\ACL\Http\Middleware\CheckWebOrganizationPermission;
use App\Http\Middleware\EnsureOrganizationSubscription;
use App\Http\Middleware\EnsureSubscriptionFeature;
use App\Http\Middleware\EnsureWebOrganizationSubscription;
use App\Http\Middleware\EnsureWebSubscriptionFeature;
use App\Modules\Core\Http\Middleware\SetActiveOrganization;
use App\Modules\Core\Http\Middleware\SetActiveWebOrganization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active.organization' => SetActiveOrganization::class,
            'subscription.access' => EnsureOrganizationSubscription::class,
            'subscription.feature' => EnsureSubscriptionFeature::class,
            'organization.permission' => CheckOrganizationPermission::class,
            'active.web.organization' => SetActiveWebOrganization::class,
            'subscription.web.access' => EnsureWebOrganizationSubscription::class,
            'subscription.web.feature' => EnsureWebSubscriptionFeature::class,
            'organization.web.permission' => CheckWebOrganizationPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

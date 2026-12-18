<?php

use App\Http\Middleware\CheckOrganizationPermission;
use App\Http\Middleware\EnsureOrganizationSubscription;
use App\Http\Middleware\EnsureSubscriptionFeature;
use App\Http\Middleware\SetActiveOrganization;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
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
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
<?php

namespace App\Modules\LMS\Http\Middleware;

/**
 * @deprecated Billing owns subscription middleware; kept for backwards compatibility.
 */
class EnsureWebOrganizationSubscription extends \App\Modules\Billing\Http\Middleware\EnsureWebOrganizationSubscription
{
}

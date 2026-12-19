<?php

namespace App\Modules\LMS\Http\Middleware;

/**
 * @deprecated Billing owns subscription middleware; kept for backwards compatibility.
 */
class EnsureOrganizationSubscription extends \App\Modules\Billing\Http\Middleware\EnsureOrganizationSubscription
{
}

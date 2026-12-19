<?php

namespace App\Modules\Core\Events;

class OrganizationProvisioned
{
    public function __construct(public readonly int $organizationId)
    {
    }
}

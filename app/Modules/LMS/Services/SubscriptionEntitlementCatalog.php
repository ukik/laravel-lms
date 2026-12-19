<?php

namespace App\\Modules\\LMS\\Services;

use Illuminate\\Validation\\ValidationException;

class SubscriptionEntitlementCatalog
{
    public const FEATURES = [
        'assessments',
        'attendance',
        'announcements',
        'video_streaming',
        'certificates',
        'reports',
    ];

    public const LIMITS = [
        'max_members',
        'max_courses',
        'max_storage_mb',
        'max_attachment_size_mb',
        'max_attachments',
        'max_video_size_mb',
        'max_video_assets',
        'max_media_files',
    ];

    public static function assertSupported(array $features, array $limits): void
    {
        $unknownFeatures = array_values(array_diff(array_keys($features), self::FEATURES));
        $unknownLimits = array_values(array_diff(array_keys($limits), self::LIMITS));

        if ($unknownFeatures || $unknownLimits) {
            throw ValidationException::withMessages([
                'entitlements' => [
                    'Unsupported entitlement keys. Features: '
                    . implode(', ', $unknownFeatures ?: ['-'])
                    . '; limits: '
                    . implode(', ', $unknownLimits ?: ['-'])
                    . '.',
                ],
            ]);
        }
    }
}

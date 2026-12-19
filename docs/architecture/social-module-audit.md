# Social Module Boundary & Security Audit

Date: 2026-12-19  
Branch: `monolit`  
Repository: `ukik/laravel-lms`

## Architecture

Social is an account-level module in the same Laravel modular monolith. Its routes are registered separately through `routes/web_sosmed.php` and require authentication only. They do not depend on active organization context or LMS subscription middleware.

Friendships are between user accounts and are not LMS enrollments, classroom memberships, or organization roles. Social API remains intentionally deferred; the current MVP is Web-only.

## Reviewed workflows

- People discovery with discoverability filtering.
- Profile visibility for discoverable users and accepted friends.
- Friend requests, acceptance, rejection, cancellation, and unfriend.
- Bidirectional block checks for discovery/profile/request operations.
- Blocking removes the existing friendship relationship.
- User-controlled discoverability and friend-request settings.
- Request/action throttling on the relevant Web routes.

## Remediation

The Social controller previously imported the deprecated `App\Notifications\LearningActivityNotification` compatibility class. It now imports the canonical Core notification class directly:

`App\Modules\Core\Notifications\LearningActivityNotification`

This removes a Social-to-legacy namespace dependency while retaining Core as the shared notification capability.

## Remaining validation

- Concurrent friend-request creation for the same user pair.
- Concurrent accept/reject/cancel/block operations and their notification side effects.
- Verify block/unblock behavior under concurrent requests.
- Verify all privacy combinations, including non-discoverable profiles, friend-request-disabled accounts, and either-direction blocks.
- Confirm notification delivery is not duplicated on retries.
- Automated concurrency and authorization tests remain deferred with the project's paused test phase.

## Assessment

The Social module remains structurally separate from LMS and uses Core for shared notifications. No confirmed direct tenant/LMS dependency was found in the reviewed route/controller path after the import correction. Concurrency and privacy negative-path tests remain necessary before production certification.

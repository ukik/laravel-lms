# Social Module Boundary & Security Audit

Date: 2026-12-20  
Branch: `monolit`  
Repository: `ukik/laravel-lms`

## Scope and architecture

Social is an account-level module in the same Laravel modular monolith. Its routes are registered separately through `routes/web_sosmed.php` and require authentication only. They do not depend on active organization context, organization ACL, LMS enrollment, or LMS subscription middleware.

Friendships, blocks, and privacy settings belong to canonical Core user accounts. Social does not create a second identity system. Social API remains intentionally deferred; the current MVP is Web-only.

The currently implemented Social MVP scope is people discovery, limited public profiles, friend requests, accept/reject/cancel, unfriend, block/unblock, and privacy settings. Feed, posts, comments, reactions, sharing, messaging, and moderation workflows are not represented as implemented features in this MVP. Global Social moderation permission keys/roles are preparatory ACL capabilities only until moderation routes and domain workflows exist.

## Reviewed workflows and access rules

- People discovery excludes the signed-in user, non-discoverable accounts, and users blocked in either direction.
- Profiles expose only selected identity fields (`id`, `name`, `created_at`) and are available only to discoverable accounts or accepted friends; either-direction blocks hide the profile.
- Friend lists and incoming/outgoing requests are scoped to the authenticated account's friendship rows.
- A user may send a request only when the target permits friend requests and is discoverable. Existing reciprocal pending requests can be accepted by sending a reciprocal request.
- Accept is restricted to the addressed user; reject is restricted to the addressed user; cancel is restricted to the requester.
- Unfriend, block, and unblock reject self-targeting. Blocking removes the pair's friendship/request row.
- Social settings are owned by the authenticated user and validated as booleans.
- Web routes use session authentication and Laravel CSRF protection; request-changing routes have throttles.

## Findings and remediation

### 1. Friendship/block concurrency

**Finding:** Pair uniqueness prevented duplicate rows, but simultaneous send/accept/block/unfriend operations could still race. A request could be accepted while a block was being written, or notification side effects could be repeated by concurrent state transitions.

**Fixed in this audit:**
- Added a deterministic user-pair row lock (ascending user ID) before friendship state transitions.
- Re-fetches and locks the friendship row inside the transaction before accept/reject/cancel.
- Serializes send, accept, reject, cancel, unfriend, block, and unblock against the same user-pair lock.
- Keeps notification creation inside the state-transition transaction so a failed transition does not leave a notification behind.
- Serializes privacy-setting writes/initialization on the owning user row.

The database unique constraints on `friendships.pair_key`, `friendships(requester_id, addressee_id)`, `user_blocks(blocker_id, blocked_id)`, and `user_social_settings.user_id` remain the final integrity guard.

### 2. Privacy and block consistency

**Reviewed:** Discovery, profile visibility, request creation, and acceptance all check the relevant privacy/block rules. Block removes an existing friendship or pending request. Discovery and profile lookup hide either-direction blocks.

**Remaining behavior note:** Existing accepted friends can still view a profile when the profile owner disables discoverability; this is intentional so discoverability controls public discovery rather than silently ending existing friendships. A block overrides that access.

### 3. Module boundary

- Social controllers/models/views/routes are under the Social module paths.
- Social uses canonical Core user identity and Core notification delivery.
- Social does not import LMS models, LMS services, LMS enrollment, or LMS subscription rules in the reviewed controller/route path.
- Social route registration is separate and included once from the authenticated Web route entry point.
- Social API is intentionally absent in the current MVP; this is a documented scope decision, not an accidental claim of API parity.

## Remaining validation and limitations

- Static review does not prove every privacy combination or concurrency interleaving; automated negative authorization and concurrency tests remain necessary.
- Unit tests remain paused and were not run, per project direction.
- No browser end-to-end tests or production database concurrency tests were run.
- No Social feed/post/comment/reaction/chat or moderator case-management workflow is currently part of this MVP.
- Global `SOCIAL_MODERATOR` / `social.moderation.*` ACL capability is preparatory; do not expose moderation navigation or claim moderation is operational until the owning Social workflow is implemented and tested.
- Account-level profile fields beyond the explicitly selected public fields must not be added to discovery/profile queries without a separate privacy review.

## Assessment

The current Social Web MVP remains structurally independent from LMS and is account-scoped. The principal concurrency gap in friendship/block/privacy state transitions has been addressed with deterministic row locking and transactional notifications. The module is not production-certified until authorization/privacy negative-path tests and concurrent operation tests are executed.

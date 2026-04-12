# Changelog

All notable project changes should be recorded here.

This changelog is organized by project state and change area rather than by dated release tags.

## Current Unreleased Changes

### Security

- Enforced server-side CSRF validation for all `POST` submissions to `public/port2.php`, closing the commodity-trading write path that previously accepted missing or invalid CSRF tokens.
- Removed public access to sensitive admin and server configuration in `public/settings.php`; non-admin players now see only a minimal public game-info view instead of admin identities, addon internals, operational settings, or filesystem paths.
- Removed the legacy request-to-variable bootstrap shim from `public/global_cleanups.php` so `GET`/`POST`/`COOKIE` keys no longer become ambient local variables across the app.
- Reworked `public/teams.php` team sorting to use explicit request parsing and an allowlisted sort map instead of concatenating request-populated values into SQL.
- Added explicit request initialization to legacy pages that previously relied on ambient `$sort`, `$order`, `$type`, `$action`, or related request variables, including `public/admin.php`, `public/corp.php`, `public/create_universe.php`, `public/defence_report.php`, `public/log.php`, `public/ngai_control.php`, `public/planet_report.php`, `public/team_planets.php`, and `public/xenobe_control.php`.
- Stopped using request-derived cookie scope in `public/includes/auth.php`; login cookies now default to a safe root path unless an explicit cookie scope is configured.
- Removed request/query-string admin-secret access from protected flows. `public/scheduler.php` now permits CLI execution instead of `swordfish` URL access, `public/log.php` no longer accepts `swordfish`, and the install docs now document CLI scheduler usage.

### Documentation

- Moved recent fix tracking out of `README.md` and into this changelog so the README stays focused on project overview, setup, and durable architecture/security notes.

### API and integrations

- Added a new JSON API surface under `public/api/` for Discord bots and other integrations.
- Added public JSON endpoints for rankings, news, ship/profile lookup, and bounty boards.
- Added authenticated JSON endpoints for current pilot stats, notifications, alerts, and owned planets.
- Added bearer-token API authentication with hashed token storage plus a session-backed token management endpoint for generating and revoking player API tokens.
- Added a normal player UI in `public/api_tokens.php` and linked it from `public/options.php` so players can create and revoke integration tokens without touching raw API endpoints.
- Reduced duplicate query work in the alert/notification API path by reusing loaded notification counts and removing a redundant bounty lookup from the alert bundle flow.
- Added Redis-backed caching for public rankings, news, and profile/ship lookup payloads so integrations can poll the API without repeatedly rebuilding the same data from MySQL.

### Performance and caching

- Added Redis-backed application caching in `public/includes/cache.php`.
- Cached language category bundles and single translation lookups so repeated page renders no longer hit the language table for the same values.
- Cached the ranking page's tracked-player count, board cards, team board, and full standings payloads with short TTLs to reduce repeat leaderboard query load.
- Cached the HTML news page's per-day news feed so repeated reads of the same news date do less database work.

## Major Project Changes

### Project structure and packaging

- Reorganized the game into a more standard project layout with:
  - `public/` as the web-serving directory
  - root-level `README.md`, `LICENSE`, and `CHANGELOG.md`
  - Composer-managed dependencies in `vendor/`
  - addon/plugin-style code in `addons/`
- Added `composer.json` and `composer.lock` to formalize dependency management.
- Removed legacy Subversion metadata from the active app tree.
- Added `public/config/db_config.example.php` so database configuration can be created from a tracked example instead of only relying on local untracked config state.

### Authentication and request security

- Added dedicated auth helpers in `public/includes/auth.php`.
- Moved the project toward session-based authenticated access for protected/admin functionality rather than relying on older ambient/shared-access patterns.
- Added CSRF protection helpers and began applying them to sensitive `POST` flows such as mail, contacts, feedback, reset flows, admin actions, and now commodity trading in `public/port2.php`.
- Updated login/logout and session gating behavior in:
  - `public/login2.php`
  - `public/logout.php`
  - `public/includes/checklogin.php`
  - `public/includes/updatecookie.php`

### Database and compatibility work

- Modernized database behavior to support PDO-backed compatibility work while preserving the legacy game code structure.
- Added `public/includes/pdo_adodb_compat.php`.
- Updated core bootstrap/data files including:
  - `public/includes/connectdb.php`
  - `public/global_includes.php`
  - `public/global_defines.php`
  - `public/global_cleanups.php`
  - `public/includes/schema.php`
  - `public/includes/load_languages.php`
  - `public/includes/ini_to_db.php`
- Added automatic indexing for the `languages` table lookup paths used by `load_languages()` so language/category and language/name queries no longer full-scan the language table during page rendering.

### UI and cockpit overhaul

- Reworked the main player dashboard in `public/main.php` into a more modern cockpit-style interface while preserving the core gameplay loop.
- Added a first-session onboarding panel with a tracked `Starter Flight` mission chain and one-time credit rewards on `public/main.php`.
- Added a follow-on mission framework in `public/includes/missions.php` plus a dedicated mission log in `public/missions.php`, including claimable credit rewards, prerequisite-gated progression, and dashboard surfacing for active and claimable missions.
- Added contextual onboarding polish across core early-game pages, including cockpit stat tooltips, zone safety explanations, scan zone badges, stronger post-onboarding next-step guidance, and clearer trading copy on port pages.
- Added a dedicated `public/research.php` console plus cockpit surfacing for an active research project and unlocked progression tracks.
- Updated shared presentation/layout files:
  - `public/header.php`
  - `public/footer.php`
  - `public/templates/classic/styles/main.css`
- Refreshed the landing, registration, login, and general shell pages:
  - `public/index.php`
  - `public/new.php`
  - `public/new2.php`
  - `public/server_notice.php`
  - `public/faq.php`
  - `public/news.php`
  - `public/newplayerguide.php`

### Social, messaging, and player-facing systems

- Added a dedicated contacts system:
  - `public/contacts.php`
  - `public/includes/contacts.php`
- Reworked mailbox and messaging flows:
  - `public/readmail.php`
  - `public/mailto2.php`
  - `public/mailto.php`
  - `public/includes/mailbox.php`
  - `public/includes/mailer.php`
- Added a notification center:
  - `public/notifications.php`
  - `public/includes/notifications.php`
- Added or expanded player profile and search systems:
  - `public/profile.php`
  - `public/search.php`
  - `public/includes/search.php`
- Added a unified in-game search experience for players, planets, sectors, and inbox threads in `public/search.php`, with the cockpit now linking to it directly.
- Reworked the player profile page to use cached profile snapshots where appropriate and to present a clearer public/private split between self-view or admin intel and limited public pilot info.
- Reworked the login-required gate in `public/includes/checklogin.php` so protected pages fail with a clearer player-facing sign-in screen instead of the older plain text prompt.
- Added a persistent achievement system with tracked unlocks, retroactive state sync, a dedicated `public/achievements.php` badge case, and cockpit/profile surfacing for earned achievements.
- Added a permanent research progression system with time-based projects, persistent unlock tracking, and a player-facing research console.

### Economy and progression systems

- Added a research tree in `public/includes/research.php` with Commerce, Engineering, and Command tracks.
- Research now grants real gameplay effects instead of cosmetic-only unlocks, including improved commodity pricing, discounted special-port purchases, zero-turn depot refits at the top engineering tier, and increased mission payouts.
- Research completion is resolved automatically from stored completion times, so projects finish cleanly on the next player interaction without needing a separate manual claim step.

### Ranking, score, and bounty changes

- Reworked leaderboard and score calculations so rankings better reflect live game state rather than stale or misleading cached values.
- Reworked ranking balance and leaderboard integrity so standings better reflect live net worth, bounty state, and reputation data.
- Fixed dashboard/profile ranking data mismatches so zero-turn players still show correct live score and liquid wealth without being incorrectly inserted into ranked standings.
- Fixed the reputation boards in `public/ranking.php` so `Most Honored` only shows positive-reputation pilots and `Most Notorious` only shows negative-reputation pilots.
- Fixed notification read-state handling in `public/notifications.php` so the default notification view updates unread counters before rendering the page.
- Added `public/includes/rankings.php`.
- Changed ranking-related logic in:
  - `public/ranking.php`
  - `public/profile.php`
  - `public/includes/gen_score.php`
  - `public/bounty.php`
  - `public/includes/collect_bounty.php`

### Addon and extensibility support

- Added addon infrastructure in `public/includes/addons.php` and `public/addon.php`.
- Added broader UX/social/addon support work including cockpit improvements, social/mail improvements, and extensibility hooks.
- Added root-level addon bundles:
  - `addons/event_calendar/`
  - `addons/ops_beacon/`
- Added addon documentation in `addons/README.md`.

### Password reset and account recovery

- Added dedicated reset/account-recovery flows:
  - `public/forgot_password.php`
  - `public/reset_password.php`
  - `public/forced_reset.php`

### Scheduler, AI, and game-system adjustments

- Updated multiple scheduler files, including:
  - `public/scheduler.php`
  - `public/sched_funcs.php`
  - `public/sched_igb.php`
  - `public/sched_planets.php`
  - `public/sched_ports.php`
  - `public/sched_thegovernor.php`
  - `public/sched_tow.php`
  - `public/sched_xenobe.php`
  - `public/sched_defenses.php`
- Added `public/sched_ngai.php` and `public/ngai_control.php`.
- Added `public/includes/ngai_behaviors.php`.

### Broadly modified gameplay pages

- The following gameplay pages were substantially updated:
  - `public/admin.php`
  - `public/bounty.php`
  - `public/create_universe.php`
  - `public/dump.php`
  - `public/feedback.php`
  - `public/log.php`
  - `public/lrscan.php`
  - `public/main.php`
  - `public/move.php`
  - `public/option2.php`
  - `public/options.php`
  - `public/perfmon.php`
  - `public/planet.php`
  - `public/port.php`
  - `public/port2.php`
  - `public/preset.php`
  - `public/readmail.php`
  - `public/rsmove.php`
  - `public/scan.php`
  - `public/server_notice.php`
  - `public/settings.php`
  - `public/setup_info.php`
  - `public/setup_info_class.php`
  - `public/ship.php`
  - `public/teams.php`
  - `public/traderoute.php`
  - `public/xenobe_control.php`
  - `public/zoneinfo.php`

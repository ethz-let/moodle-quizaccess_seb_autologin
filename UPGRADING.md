# Upgrading quizaccess_seb_autologin

Copyright 2024 ETH Zurich. Author: Nexterday (https://github.com/Nexterday). GNU GPL v3 or later.

## 2.2.0 (2026122300)

- Replace the plugin directory instead of copying over it. `sebclientautologin.php`, `classes/external/user.php` and `lib.php` no longer exist and must not stay behind.
- The key times are longer again: 15 minutes for the launch button, 5 minutes for exam portals and 5 minutes after the first use. Stored values are changed only where they still were the 2.1.0 defaults.
- "Roles that can be signed in automatically" is empty on new installations, so custom student roles work without configuration. Sites that already ran 2.0 or 2.1 keep their selection.
- Exam portals that deliver the `.seb` file must accept several requests for it, including `HEAD`. See `docs/portal-examples.md`.

## 2.1.0 (2026121400)

### Added

- Launch button states: "Starting Safe Exam Browser..." while locked, then "Launch Safe Exam Browser again", announced to screen readers.
- Setting "Launch button pause" (`relaunchcooldown`, default 10 seconds).
- A sign-in page inside SEB for used, expired or refused launch links, with the next steps and a "Sign in manually" button.
- Student flowcharts (`docs/student-flow.md`) and the exam portal integration guide (`docs/portal-integration.md`).

### Changed

- Creating a key no longer deletes the student's other unused keys; only expired ones are removed and at most five pending keys are kept. A double click or a second launch no longer invalidates the first link.
- `launch.php` with an outdated session key returns to the quiz page with a notice instead of an error.

## 2.0.0 (2026121300)

Upgrade from the ETH Zurich 1.x releases (up to 2026120600) by replacing the directory and running the Moodle upgrade.

### Added

- Mode 2: launches requested by an exam portal through the `quizaccess_seb_autologin_get_seb_config` web service and the "SEB Autologin Portal Service".
- Capability `quizaccess/seb_autologin:generateconfig` for the portal service account.
- Exam portal setup page that creates the service account, its role and token.
- Site settings: kill switch, per-mode switches and defaults, key lifetimes, IP binding, grace period, allowed and denied roles, portal delivery, user matching field.
- Per-quiz setting "Allow launches from an exam portal" (new column `sebautologinportal`).
- Events for launches, sign-ins, refusals, setup changes and key cleanup.
- Scheduled task that deletes expired keys.
- Privacy provider for the launch keys (replaces the null provider).

### Changed

- The sign-in endpoint is now `autologin.php` (was `sebclientautologin.php`). It is shared by both modes.
- Mode 1 keys are created when the launch button is clicked (`launch.php`), not when the quiz page loads, and are valid for 60 seconds by default (was 15 minutes).
- Used keys are deleted after a short grace period (default 10 seconds) instead of being left to expire.
- The launch button is rewritten by the AMD module `quizaccess_seb_autologin/launch` instead of an inline script.
- `middleman.php` takes the quiz `cmid` instead of a free URL.
- Auto-login also works for quizzes that use a SEB template.
- Web services no longer need to be enabled for mode 1.
- Requires Moodle 4.5 or later.

### Removed

- `classes/external/user.php`. The user information for SEB clients is served by `userinfo.php`; update any SEB client or server setting that called the old path.
- `sebclientautologin.php` and the unused `lib.php` file callback.

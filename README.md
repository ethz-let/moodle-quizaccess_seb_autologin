<img src="pix/icon.svg" alt="" width="72" height="72">

# SEB auto-login for Moodle quizzes

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1 or later](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
[![CI](https://github.com/ethz-let/moodle-quizaccess_seb_autologin/actions/workflows/ci.yml/badge.svg)](https://github.com/ethz-let/moodle-quizaccess_seb_autologin/actions/workflows/ci.yml)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL%20v3%2B-blue)](LICENSE)

`quizaccess_seb_autologin` is a quiz access rule for Moodle. It signs students in to Safe Exam Browser (SEB) automatically, so that they authenticate once, in their usual browser, and not a second time inside the locked-down exam environment.

[Installation](#installation) · [Use](#use) · [Documentation](#documentation) · [Releases](https://github.com/ethz-let/moodle-quizaccess_seb_autologin/releases) · [Support](SUPPORT.md)

> **Status:** version 2.2.0 is a pre-release. The sign-in is covered by automated tests and by a replay of the requests that SEB for Windows sends. Test it with SEB on your own exam computers before you use it in an exam.

<img src="docs/screenshots/quiz-page.png" alt="Quiz page with the launch button" width="720">

## Background

SEB starts without cookies, so students who are already signed in to Moodle have to sign in again. This costs time at the start of an exam. With single sign-on it can also fail, because SEB blocks many of the methods that identity providers rely on, such as passkeys, authenticator applications and password managers.

The plugin hands the existing sign-in over to SEB. When a student launches SEB, Moodle creates a key that is valid for a short time and only for this student and this quiz. SEB presents the key, Moodle checks the student again and opens the session.

```mermaid
sequenceDiagram
    actor S as Student
    participant B as Usual browser
    participant M as Moodle
    participant X as Safe Exam Browser
    S->>B: Click "Launch Safe Exam Browser"
    B->>M: Request a launch
    M->>M: Check the student and create a short-lived key
    M-->>B: Launch link with the key
    B->>X: Start SEB
    X->>M: Present the key
    M->>M: Check the key and the student again
    M-->>X: Session, then the unchanged quiz configuration
    X->>S: Quiz opens, signed in
```

## Features

- **Launch from the quiz page.** The "Launch Safe Exam Browser" button of the core SEB access rule signs the student in.
- **Launch from an exam portal.** An external portal that authenticates students itself can request a launch through a web service. This mode is optional and switched off by default.
- **Works with the SEB modes of Moodle.** Manual configuration, templates and uploaded configurations are supported. The configuration and its Config Key remain unchanged.
- **Site default for new quizzes.** Administrators decide whether automatic sign-in is preselected. Existing quizzes are not affected.
- **Restrictions by role.** Administrators are never signed in automatically. Teachers and managers are excluded by default.
- **Audit trail.** Launches, sign-ins, refusals and changes to the portal account are recorded in the Moodle logs.
- **Standard Moodle integration.** Privacy API, backup and restore, scheduled cleanup, and language packs in English and German.

## Requirements

| Moodle | PHP versions tested | Databases tested |
|---|---|---|
| 4.5 LTS | 8.1, 8.3 | PostgreSQL, MariaDB |
| 5.0 | 8.2 | PostgreSQL |
| 5.1 | 8.3 | MariaDB |
| 5.2 | 8.3 | PostgreSQL |
| 5.3 LTS | 8.4 | MariaDB |

- The core access rule Safe Exam Browser (`quizaccess_seb`)
- A site that runs on https
- Safe Exam Browser 3 for Windows or macOS

The plugin loads nothing from external servers. The launch from an exam portal additionally needs Moodle web services, which the set-up page enables.

## Installation

1. Download the plugin from the [releases page](https://github.com/ethz-let/moodle-quizaccess_seb_autologin/releases) and install it under **Site administration > Plugins > Install plugins**, or copy it to `mod/quiz/accessrule/seb_autologin` (`public/mod/quiz/accessrule/seb_autologin` in Moodle 5.1 and later).
2. Open **Site administration > Notifications** and complete the installation.
3. Review the settings under **Site administration > Plugins > Activity modules > Quiz > SEB auto-login**.

Before upgrading from an earlier version, read [UPGRADING.md](UPGRADING.md).

## Use

1. In the settings of a quiz, choose a mode under **Safe Exam Browser** in which Moodle provides the configuration.

   <img src="docs/screenshots/quiz-seb-mode.png" alt="Selection of the Safe Exam Browser mode in the quiz settings" width="560">

2. In the section **SEB auto-login**, set **Sign in automatically when launched from this page** to **Yes**.

   <img src="docs/screenshots/quiz-settings.png" alt="Auto-login section in the quiz settings" width="560">

3. Open the quiz as a student and launch Safe Exam Browser. The quiz opens with the student signed in.

The button shows its state, so that students do not start SEB twice:

| Before the launch | While SEB starts | Afterwards |
|---|---|---|
| <img src="docs/screenshots/launch-button.png" alt="Launch Safe Exam Browser" width="230"> | <img src="docs/screenshots/launch-button-starting.png" alt="Starting Safe Exam Browser..." width="230"> | <img src="docs/screenshots/launch-button-again.png" alt="Launch Safe Exam Browser again" width="265"> |

To preselect automatic sign-in for new quizzes, enable the site default:

<img src="docs/screenshots/setting-default-launch.png" alt="Site setting: enable for new quizzes" width="720">

If a key can no longer be used, for example because SEB was restarted much later, SEB shows an explanation and the regular sign-in.

<img src="docs/screenshots/sign-in-help.png" alt="Page shown when automatic sign-in is not possible" width="640">

Test the complete procedure with the SEB version and the computers used in your exams before you rely on it.

## Quality

| What | How much (version 2.2.0) |
|---|---|
| Unit tests | 21 tests with 83 checks, on Moodle 4.5 with MariaDB, 5.0 and 5.3 with PostgreSQL |
| Launches | the requests of SEB for Windows and macOS repeated by a script, for each configuration mode, from the quiz page and through a portal, on Moodle 4.5, 5.0 and 5.3, and attempts at abuse: 351 checks |
| Exam room | 300 students start within one minute, half of them through a portal, with the requests of SEB for Windows: each one signed in to their own account on Moodle 4.5, 5.0 and 5.3, with a median of 0.6 to 0.9 seconds on one computer |

Safe Exam Browser itself was not part of these tests. They do not replace a mock exam with your own computers. The [test plan](docs/TEST_PLAN.md) describes both.

## Documentation

| Document | Audience |
|---|---|
| [Administration](docs/administration.md) | Site administrators: settings, permissions, security, troubleshooting |
| [Student guide](docs/student-flow.md) | Teachers and support staff: what students see |
| [Exam portal integration](docs/portal-integration.md) | Developers: web service reference and procedure |
| [Exam portal examples](docs/portal-examples.md) | Developers: Node.js, PHP and Python |
| [Test plan](docs/TEST_PLAN.md) | Testers: cases by hand, mock exam, tracing a problem |
| [Changelog](CHANGELOG.md) and [upgrade notes](UPGRADING.md) | Everyone who maintains an installation |

## Privacy

The plugin stores the settings of each quiz. Keys are stored in the core table `user_private_key` until they are used or expire, and are covered by the privacy functions of Moodle. When an exam portal requests a launch, the answer contains the Moodle user id of the student and the key.

## Limitations

- Quizzes set to "Use an existing SEB client configuration" cannot be launched from the quiz page with automatic sign-in, because Moodle does not provide a configuration in this mode.
- A configuration file generated for an exam portal does not pass a Config Key check. The [integration guide](docs/portal-integration.md#choosing-the-delivery) explains when to use it.
- If the usual browser and SEB reach Moodle through different network addresses, the binding of keys to the address has to be switched off.

## Support and contributions

Questions, problem reports and pull requests are welcome. See [SUPPORT.md](SUPPORT.md) and [CONTRIBUTING.md](CONTRIBUTING.md). Report security problems privately as described in [SECURITY.md](SECURITY.md).

## Credits and licence

To cite the plugin, use **Cite this repository** on GitHub or [CITATION.cff](CITATION.cff).

Copyright 2024 ETH Zurich. Author: [Nexterday](https://github.com/Nexterday). With contributions by Damian Büchel and Daniel Schneider.

The site default for new quizzes and the support for SEB templates were proposed by [dpfahl-ms](https://github.com/dpfahl-ms).

This program is free software, licensed under the [GNU General Public License](LICENSE), version 3 or later. Use at your own risk.

Safe Exam Browser is a project of its own; see [safeexambrowser.org](https://safeexambrowser.org).

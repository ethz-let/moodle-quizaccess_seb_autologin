# SEB auto-login

Quiz access rule for Moodle (`quizaccess_seb_autologin`). Students sign in once, in their usual browser: to
Moodle or to an exam portal. When they then start Safe Exam Browser (SEB), they are already signed in to Moodle.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-facts-dark.svg"><img src="docs/images/table-facts-light.svg" width="100%" alt="Facts. Version 2.2.0, a pre-release. It runs on Moodle 4.5 to 5.3 with quizaccess_seb, over https. Clients are SEB 3 for Windows and macOS. It is maintained by ETH Zurich. The licence is GNU GPL v3 or later."></picture>

SEB starts without cookies, so it does not know the sign-in of the usual browser. Without this plugin, students sign in twice. With
single sign-on the second sign-in can fail. SEB blocks many of the methods it relies on, such as passkeys, authenticator applications
and password managers.

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/two-entries-dark.svg"><img src="docs/images/two-entries-light.svg" width="100%" alt="Figure 1. Two entries lead to the same key. Entry 1, through Moodle: the student is signed in to Moodle, opens the quiz and clicks launch. Entry 2, through an exam portal: the student is signed in to the portal and starts the exam there, and the portal asks Moodle. In both cases Moodle issues a key for one student and one quiz. In Safe Exam Browser the key is checked, the student is signed in and the quiz is open, without a second sign-in and without a password typed in SEB."></picture>

*Figure 1. Students enter through Moodle or through an exam portal. A key from Moodle signs them in to SEB in both cases.*

## 1 Find your page

| Your role | Start here |
|---|---|
| Site administration | [Installation](#2-installation), then [settings, permissions and troubleshooting](docs/administration.md) |
| Teaching | [Setting up a quiz](#3-setting-up-a-quiz) |
| Exam support | [What students see](docs/student-flow.md) |
| Developers of an exam portal | [Web service](docs/portal-integration.md), [examples in Node.js, PHP and Python](docs/portal-examples.md) |
| Testing | [Test plan and mock exam](docs/TEST_PLAN.md) |

## 2 Installation

1. Upload the file of a [release](https://github.com/ethz-let/moodle-quizaccess_seb_autologin/releases) under **Site administration >
   Plugins > Install plugins**.
2. Review the settings under **Plugins > Activity modules > Quiz > SEB auto-login**. The launch from an exam portal is switched off
   by default.
3. Carry out a mock exam with your own exam computers.

Upgrading from an earlier version: read [UPGRADING.md](UPGRADING.md) first.

## 3 Setting up a quiz

1. Open the settings of the quiz.
2. Under **Safe Exam Browser**, choose a mode in which Moodle provides the configuration.
3. Under **SEB auto-login**, set **Sign in automatically when launched from this page** to **Yes**.
4. If students start from an exam portal, also set **Allow launches from an exam portal** to **Yes**. The portal has to be
   [connected to Moodle](docs/portal-integration.md) first.

![Auto-login section in the quiz settings](docs/screenshots/quiz-settings.png)

## 4 Security

- A key is random and expires. It is valid for one student and one quiz. By default it is also bound to the network address.
- A used key works again for five minutes, because SEB for Windows opens the link several times. The time can be changed in the settings.
- Administrators are never signed in automatically. Teachers and managers are excluded by default.
- The SEB configuration and its Config Key remain unchanged.
- Launches, sign-ins and refusals are recorded in the Moodle log.

Please report vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).

## 5 Known restrictions

- Automatic sign-in from the quiz page is not possible for quizzes set to "Use an existing SEB client configuration".
- A configuration file generated for an exam portal does not pass a Config Key check.
  [Choosing the delivery](docs/portal-integration.md#choosing-the-delivery) explains when to use it.
- The usual browser and SEB have to reach Moodle through the same network address. If they do not, switch off the binding of keys.

## 6 Verification

<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/table-verification-dark.svg"><img src="docs/images/table-verification-light.svg" width="100%" alt="Results for version 2.2.0. Unit tests: 21 tests with 83 checks on Moodle 4.5, 5.0 and 5.3. Launch requests of SEB for Windows and macOS, repeated by a script: 351 checks, including attempts at abuse. 300 students starting within one minute: all signed in to their own account, with a median of 0.6 to 0.9 seconds on one computer."></picture>

Safe Exam Browser itself was not part of these tests. They do not replace a mock exam.

## 7 Credits

Copyright 2024 ETH Zurich. Author: [Nexterday](https://github.com/Nexterday). Contributions by Damian Büchel and Daniel Schneider. The
site default for new quizzes and the support for SEB templates were proposed by [dpfahl-ms](https://github.com/dpfahl-ms).
Citation: [CITATION.cff](CITATION.cff). Support: [SUPPORT.md](SUPPORT.md).

Safe Exam Browser is a project of its own, see [safeexambrowser.org](https://safeexambrowser.org).

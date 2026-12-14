# SEB auto-login (quizaccess_seb_autologin)

Sign students in to Safe Exam Browser without a login prompt inside SEB, whether they start from the Moodle quiz page or from an external exam portal.

![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4)
![CI](https://github.com/Nexterday/moodle-quizaccess_seb_autologin/actions/workflows/ci.yml/badge.svg)
![License GPL v3+](https://img.shields.io/badge/license-GPL%20v3%2B-blue)

Safe Exam Browser starts with an empty cookie jar and locks the desktop. When Moodle sends students to Microsoft Entra ID, another OIDC or SAML provider, or any multi-factor login inside SEB, the lockdown blocks Windows Hello, FIDO2 passkeys, authenticator apps and password managers, and students get stuck at the login prompt.

This access rule moves the login out of SEB. Students authenticate in their normal browser, where every one of those methods works, and SEB is then signed in with a short-lived, single-use key. The plugin builds on the SEB auto-login rule of ETH Zurich and adds a second launch mode for exam portals.

## Features

- **Mode 1, launch from the quiz page.** The "Launch Safe Exam Browser" button of the core SEB rule signs the student in inside SEB. The key is created when the button is clicked, not when the page loads.
- **Mode 2, launch from an exam portal.** A portal that authenticates students itself calls the `quizaccess_seb_autologin_get_seb_config` web service and receives a `sebs://` launch link, a per-student `.seb` file, or both.
- **Config Key stays valid.** The launch link signs in while SEB downloads the quiz configuration from Moodle, so the configuration and its Config Key are unchanged.
- **Smooth relaunch.** The button locks briefly after a click and then offers "Launch Safe Exam Browser again"; each click gets a fresh key, so no page reload is needed after a crash.
- **Single-use keys** in the core `user_private_key` table, bound to the user and the quiz, with a configurable lifetime, an optional IP binding and a short grace period for SEB's duplicate request.
- **No privilege escalation.** Site administrators, holders of `moodle/site:config` and portal service accounts are never signed in with a key. Roles can be allowed or denied site-wide.
- **Eligibility is checked twice**, when the key is created and when it is redeemed: active account, enabled authentication, active enrolment, `mod/quiz:attempt`, quiz visibility and roles.
- **Zero-setup portal account.** One admin page creates the service account, a role with the minimum capabilities, the service authorisation and the token, and can regenerate or revoke it.
- **Full logging.** Every launch, sign-in, refusal (with its reason), setup change and key cleanup is a standard Moodle event.
- **Per-quiz and site switches** for each mode, defaults for new quizzes, and a global kill switch.
- Privacy API, backup and restore, scheduled cleanup, English and German strings.

## Use cases

- Universities that log students in to Moodle through Entra ID with Windows Hello or passkeys, and run quizzes in SEB.
- Exam centres with their own exam portal or dashboard that lists the exams of a student and starts SEB directly.
- Mixed setups: some quizzes started from Moodle, others from the portal, with different SEB configuration modes.

## How it works

### Mode 1: launch from the quiz page

1. The student signs in to Moodle in the normal browser and opens the quiz.
2. The plugin points the "Launch Safe Exam Browser" button to `launch.php`.
3. On click, `launch.php` checks the student, creates a key (60 seconds by default, bound to the browser IP address) and redirects to `sebs://<site>/mod/quiz/accessrule/seb_autologin/autologin.php?...`.
4. SEB opens that address. `autologin.php` redeems the key, signs the student in, and hands over to the quiz configuration download (`/mod/quiz/accessrule/seb/config.php`).
5. SEB reconfigures itself with the unchanged quiz configuration and opens the quiz, already signed in.

Without JavaScript the button keeps its normal target and the student signs in inside SEB as before.

**Launching again.** Every click creates a new key, so a student whose SEB crashed, was closed or was blocked can launch again from the same page without reloading it:

- After a click the button shows "Starting Safe Exam Browser..." and is locked for a few seconds (setting "Launch button pause", 10 s by default). It then turns into "Launch Safe Exam Browser again".
- Earlier keys that SEB has not used yet stay valid, so a double click never breaks the first launch. At most five unused keys are kept per student.
- When the quiz page was open longer than the session key allows, the click reloads the quiz page with a short notice instead of showing an error. The next click launches.
- When SEB opens a link that is used or expired, it shows "Automatic sign-in did not work" with the next steps and a "Sign in manually" button, instead of an error page.

See the [student guide](docs/student-flow.md) for flowcharts of both modes.

### Mode 2: launch from an exam portal

1. The student signs in to the portal (for example with Entra ID) in the normal browser.
2. The portal calls the web service with the quiz course module id, the student identifier and, optionally, the student IP address.
3. Moodle checks the student, creates a key and returns:
   - `launchurl`: a `sebs://` link that works like mode 1. The portal redirects the browser to it.
   - `sebxml`: the quiz configuration with its `startURL` replaced by the tokenised `autologin.php` URL. The portal streams it with `Content-Type: application/seb`.
4. SEB starts, `autologin.php` redeems the key and the student lands in the quiz.

The portal must call the web service on every click of its start button and never reuse a `launchurl`; the student can then start again after a crash exactly as in mode 1. The [portal integration guide](docs/portal-integration.md) has the setup flowchart for both sides, the runtime sequence and an example start button.

### Choosing the delivery for mode 2

SEB computes the Config Key over the whole configuration file, including `startURL`. A per-student file therefore has a per-student Config Key (and Browser Exam Key) that the quiz cannot know.

| Quiz setting "Require the use of Safe Exam Browser" | Launch link (`launchurl`) | Configuration file (`sebxml`) |
|---|---|---|
| Yes, configure manually | Works, Config Key checked | Config Key check fails |
| Yes, use an existing template | Works, Config Key checked | Config Key check fails |
| Yes, upload my own config | Works, Config Key checked | Fails; encrypted uploads cannot be rewritten at all |
| Yes, use SEB client configuration | Not available | Works when no Browser Exam Keys are listed |

Use the launch link wherever possible. Use the configuration file only for quizzes in client configuration mode, protect it with a settings password in the SEB Config Tool, and add network restrictions or a quiz password for defence in depth. The setting "What the portal receives" limits the response to one delivery.

## Documentation

- [Student guide](docs/student-flow.md): what students see in both modes and how to start again ([mode 1](docs/images/student-flow-1.svg), [mode 2](docs/images/student-flow-2.svg)).
- [Exam portal integration](docs/portal-integration.md): setup on the Moodle and portal side, runtime sequence, rules and troubleshooting ([overview](docs/images/portal-integration-1.svg), [setup](docs/images/portal-integration-2.svg), [runtime](docs/images/portal-integration-3.svg)).

## Requirements

- Moodle 4.5 LTS to 5.3, PHP 8.1 or later (as required by the Moodle release).
- The core Safe Exam Browser access rule (`quizaccess_seb`), enabled.
- The site must run on https.
- Safe Exam Browser 3.x on Windows or macOS. For SEB for Windows, set `startURLAppendQueryParameter` to true in the quiz configuration, as the SEB documentation requires for links that carry parameters.
- Mode 2: web services and the REST protocol (the setup page enables them).

## Installation

1. Copy the plugin to `mod/quiz/accessrule/seb_autologin` (Moodle 5.1 and later: `public/mod/quiz/accessrule/seb_autologin`), or install the zip from *Site administration > Plugins > Install plugins*.
2. Run the upgrade from *Site administration > Notifications* or `php admin/cli/upgrade.php`.
3. Open *Site administration > Plugins > Activity modules > Quiz > SEB auto-login* and review the settings.

### Upgrading from the ETH Zurich 1.x release

Install over the old directory and run the upgrade. Existing quiz settings are kept, the new portal column is added with "off", and keys minted by 1.x are removed. Note the changes listed in [UPGRADING.md](UPGRADING.md), in particular the new URL of the user information endpoint.

## Configuration

### Quick start, mode 1

1. Keep "Enable launches from the quiz page" on.
2. In a quiz, set "Require the use of Safe Exam Browser" to manual, template or upload, then set "Sign in automatically when launched from this page" to Yes in the *SEB auto-login* section.
3. As a student, open the quiz and click "Launch Safe Exam Browser".

### Quick start, mode 2

1. Open *Quiz > SEB auto-login: exam portal setup*, enter the IP addresses of the portal server and click "Set up or repair".
2. Copy the token that is shown once into the portal configuration (for example `MOODLE_WS_TOKEN`).
3. In each quiz the portal may start, set "Allow launches from an exam portal" to Yes.
4. Set "Match portal users by" to the field that matches the identity provider claim (username, e-mail or ID number).

### Settings

| Setting | Default | Purpose |
|---|---|---|
| Enable | On | Kill switch for the whole plugin. Quiz settings are kept. |
| Grace period after first use | 10 s | A used key stays valid this long for SEB's duplicate request. 0 makes keys strictly single-use. |
| Roles that can be signed in automatically | Student | Empty allows any role that can attempt the quiz. |
| Roles that are never signed in automatically | Manager, course creator, teachers | Wins over the allowed roles. |
| User information for SEB clients | On | Enables `userinfo.php`. |
| Enable launches from the quiz page | On | Mode 1 site switch. |
| Enable for new quizzes (mode 1) | Off | Default on new quizzes. |
| Launch key lifetime | 60 s | 10 s to 15 min. |
| Bind launch keys to the IP address | On | Turn off only if the browser and SEB reach Moodle through different addresses. |
| Launch button pause | 10 s | 1 to 60 s. How long the launch button stays locked after a click. |
| Hand-over delay | 5 s | Wait before SEB loads the configuration after signing in through a launch link. |
| Enable exam portal launches | Off | Mode 2 site switch. |
| Enable for new quizzes (mode 2) | Off | Default on new quizzes. |
| What the portal receives | Both | Launch link, configuration file, or both. |
| Portal key lifetime | 60 s | 10 s to 15 min. |
| Match portal users by | Username | Username, e-mail (case-insensitive, must be unique) or ID number. |
| Bind portal keys to the student IP address | On | Applies when the portal sends `ipaddress`. |

## Capabilities and roles

| Capability | Context | Risks | Default |
|---|---|---|---|
| `quizaccess/seb_autologin:generateconfig` | System (checked in the quiz context) | Personal data, configuration, trust | No archetype |

Holding this capability is equivalent to signing in as any eligible student of a quiz with portal launch enabled. Grant it only to the portal service account. The setup page creates the role "SEB exam portal service" with this capability and `webservice/rest:use`, assigned at system level. Holders of the capability are themselves never signed in with a key.

The specification this plugin is based on suggested `moodle/site:config` for the portal account. That capability amounts to full administration and would also exclude the account from the plugin's own checks, so the dedicated capability is used instead.

## Web service

### `quizaccess_seb_autologin_get_seb_config`

Mints a single-use key for a student and returns the launch data. Service: "SEB Autologin Portal Service" (`quizaccess_seb_autologin_portal`), restricted to authorised users, REST, POST.

| Parameter | Type | Required | Description |
|---|---|---|---|
| `cmid` | int | Yes | Course module id of the quiz. |
| `username` | string | Yes | Student identifier, matched against the field set in "Match portal users by". |
| `ipaddress` | string | No (default empty) | IPv4 or IPv6 address of the student browser as the portal sees it. Binds the key to it. |

Example request:

```sh
curl -X POST https://moodle.example.edu/webservice/rest/server.php \
  --data-urlencode wstoken=$MOODLE_WS_TOKEN \
  --data-urlencode wsfunction=quizaccess_seb_autologin_get_seb_config \
  --data-urlencode moodlewsrestformat=json \
  --data-urlencode cmid=123 \
  --data-urlencode username=lena.mueller \
  --data-urlencode ipaddress=203.0.113.24
```

Example response:

```json
{
  "sebxml": "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<!DOCTYPE plist ...><plist version=\"1.0\"><dict>...<key>startURL</key><string>https://moodle.example.edu/mod/quiz/accessrule/seb_autologin/autologin.php?id=123&amp;userid=42&amp;key=...&amp;next=quiz</string>...</dict></plist>",
  "launchurl": "sebs://moodle.example.edu/mod/quiz/accessrule/seb_autologin/autologin.php?id=123&userid=42&key=...&next=config",
  "expiresat": 1797178860,
  "warnings": [
    {"item": "sebxml", "itemid": 123, "warningcode": "configkeychanged", "message": "..."}
  ]
}
```

`launchurl` is empty for quizzes in client configuration mode. `sebxml` is empty when the quiz configuration cannot be read (encrypted uploads). The `warnings` explain why.

Errors are returned as Moodle exceptions (`{"exception": ..., "errorcode": ..., "message": ...}`):

| Error code | Meaning |
|---|---|
| `error:portaldisabled` | Exam portal launches are off for the site. |
| `error:portalnotenabled` | Not enabled for this quiz, or the quiz does not require SEB. |
| `error:usernotfound` | No single account matches the identifier. |
| `error:usernotactive` | Account suspended, locked, unconfirmed, or its authentication is disabled. |
| `error:privileged` | Administrator or other privileged account. |
| `error:noquizaccess` | Not actively enrolled, cannot attempt the quiz, or the quiz is hidden from the student. |
| `error:rolenotallowed` | Excluded by the allowed or denied roles. |
| `error:nodelivery` | Only launch links are allowed and the quiz uses client configuration. |
| `invalidparameter` | Missing parameter or invalid `ipaddress`. |
| `nopermissions`, `invalidtoken`, ... | Standard web service errors. |

Portal examples for Node.js (Express), PHP and Python (FastAPI) with Microsoft Entra ID are kept outside the plugin directory, in the `portal-examples` folder delivered with it, so they are never reachable through the Moodle web root.

### Other endpoints

| Path | Purpose |
|---|---|
| `launch.php?cmid=&sesskey=` | Mode 1 launcher (logged-in students). With an outdated `sesskey` it returns to the quiz page. |
| `autologin.php?id=&userid=&key=&next=` | Redeems a key inside SEB. `next=config` continues to the configuration download, `next=quiz` to the quiz. |
| `middleman.php?cmid=` | Hand-over page before the configuration download. |
| `userinfo.php` | Returns the signed-in user as `X-LMS-USER-ID`, `X-LMS-USER-USERNAME`, `X-LMS-USER-EMAIL` and `X-LMS-USER-IDNUMBER` headers for SEB clients; `0` when nobody is signed in. |

## Privacy

The plugin table holds quiz settings only. Launch keys are stored in the core `user_private_key` table and declared through the `core_userkey` subsystem; they are exported and deleted with the user's data and removed by a scheduled task after expiry. When a portal requests a launch, the returned link and file contain the Moodle user id and the key; this is declared as an external location. Events go to the standard log.

## Security notes

- Keys are 32-character values generated by core `create_user_key()`, single-use, short-lived, bound to one user and one quiz, and optionally to an IP address.
- The key never appears in the page URL Moodle records for `autologin.php`.
- Redemption repeats all eligibility checks and applies the concurrent session limit.
- The portal token should be IP-restricted to the portal server. The portal must authenticate students before calling the service: whoever holds the token can start exams for any eligible student of the quizzes with portal launch enabled.

## Uninstalling

Uninstall from *Site administration > Plugins > Plugins overview*. The plugin removes its table, settings, keys, the web service, the portal service account, its role and its tokens.

## Known limitations

- A per-student configuration file cannot pass Config Key or Browser Exam Key checks; see "Choosing the delivery for mode 2".
- Encrypted uploaded `.seb` files cannot be rewritten; use the launch link.
- The hand-over relies on SEB keeping the session cookie between the launch link and the configuration download, which the core SEB rule requires anyway for manual configurations (`examSessionClearCookiesOnStart` off).
- The user information endpoint moved from `classes/external/user.php` to `userinfo.php`.

## Roadmap

- Optional per-quiz key lifetimes.
- A report of launches and refusals per quiz built on the report builder.
- Optional HMAC-signed portal requests in addition to the token.

## Contributing

Issues and pull requests are welcome. Code follows the Moodle coding style (moodle-cs `moodle-extra`) and must pass the GitHub Actions workflow in `.github/workflows/ci.yml`.

## Credits and license

Based on the SEB auto-login access rule by ETH Zurich, with contributions by Damian Büchel and Daniel Schneider.

Copyright 2024 ETH Zurich. Author: [Nexterday](https://github.com/Nexterday).

Licensed under the GNU GPL v3 or later. See [LICENSE](LICENSE).

Use at your own risk.

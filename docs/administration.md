# Administration

This document describes the settings of the plugin, the permissions it uses, its security model and the most frequent problems.

## Settings

**Site administration > Plugins > Activity modules > Quiz > SEB auto-login**

| Setting | Default | Purpose |
|---|---|---|
| Enable | On | Switches the whole plugin on or off. Quiz settings are kept. |
| Grace period after first use | 5 min | A used key stays valid this long, because SEB for Windows opens the link up to three times while it starts. 0 makes keys strictly single-use and stops launch links from working on Windows. |
| Roles that can be signed in automatically | None selected | Any role that can attempt the quiz. |
| Roles that are never signed in automatically | Manager, course creator, teachers | Wins over the allowed roles. |
| User information for SEB clients | On | Enables `userinfo.php`. |
| Enable launches from the quiz page | On | Permits launches from the quiz page on the whole site. |
| Enable for new quizzes (mode 1) | Off | Default on new quizzes. |
| Launch key lifetime | 15 min | 10 s to 15 min. |
| Bind launch keys to the IP address | On | Turn off only if the browser and SEB reach Moodle through different addresses. |
| Launch button pause | 10 s | 1 to 60 s. How long the launch button stays locked after a click. |
| Hand-over delay | 5 s | Wait before SEB loads the configuration after signing in through a launch link. |
| Enable exam portal launches | Off | Permits launches from an exam portal on the whole site. |
| Enable for new quizzes (mode 2) | Off | Default on new quizzes. |
| What the portal receives | Both | Launch link, configuration file, or both. |
| Portal key lifetime | 5 min | 10 s to 15 min. |
| Match portal users by | Username | Username, e-mail (case-insensitive, must be unique) or ID number. |
| Bind portal keys to the student IP address | On | Applies when the portal sends `ipaddress`. |

### General

<img src="screenshots/settings-general.png" alt="General settings" width="760">

### Launch from the quiz page

<img src="screenshots/settings-launch.png" alt="Settings for the launch from the quiz page" width="760">

### Launch from an exam portal

<img src="screenshots/settings-portal.png" alt="Settings for the launch from an exam portal" width="760">

### Settings of a quiz

Each quiz has its own switch for the two launch modes. A launch is only possible if the site setting and the quiz setting both allow it.

## Procedure of a launch from the quiz page

1. The student clicks the launch button. `launch.php` checks the student, creates a key and opens a `sebs://` link.
2. SEB opens the link. On Windows, SEB first requests it twice to determine its type, and then opens it in its own browser. None of these requests shares cookies with the others, which is why a key can be presented several times within the grace period.
3. `autologin.php` checks the key and the student and opens the session.
4. `middleman.php` shows a short notice and continues to the configuration of the quiz. This intermediate page is required: SEB keeps the session only if the link leads to a web page.
5. SEB applies the unchanged configuration of the quiz and opens it.

Every click creates a new key, so students can launch SEB again after a crash without reloading the page. At most five keys per student are kept.

## Permissions

| Capability | Context | Risks | Default |
|---|---|---|---|
| `quizaccess/seb_autologin:generateconfig` | System (checked in the quiz context) | Personal data, configuration, trust | No archetype |

Holding this capability is equivalent to signing in as any eligible student of a quiz with portal launch enabled. Grant it only to the portal service account. The setup page creates the role "SEB exam portal service" with this capability and `webservice/rest:use`, assigned at system level. Holders of the capability are themselves never signed in with a key.

## Security

- Keys are random, expire, and are valid for one student and one quiz. By default they are also bound to the network address.
- Each condition is checked when the key is created and again when it is presented: active account, access to the course, permission to attempt the quiz, visibility of the quiz, and roles.
- Site administrators, holders of `moodle/site:config` and the portal account are never signed in with a key.
- A key can be presented again until its grace period ends. Keep the binding to the network address enabled, so that a copied link is of no use on another computer.
- Whoever holds the token of the exam portal can launch SEB as any eligible student of the quizzes that allow it. Restrict the token to the address of the portal server and store it as a secret.
- Refused requests are recorded with their reason in the event "Safe Exam Browser launch refused".

## Exam portal account

**Site administration > Plugins > Activity modules > Quiz > SEB auto-login: exam portal setup**

<img src="screenshots/portal-setup.png" alt="Set-up page of the exam portal" width="760">

The page creates a service account with a role that permits nothing except requesting launches, authorises it for the web service and issues a token. The token is shown once. The page can also change the permitted addresses, replace the token and revoke it.

## Pages of the plugin

| Path | Purpose |
|---|---|
| `launch.php?cmid=&sesskey=` | Launch from the quiz page (signed-in students). With an outdated `sesskey` it returns to the quiz page. |
| `autologin.php?id=&userid=&key=&next=` | Redeems a key inside SEB. `next=config` continues to the configuration download, `next=quiz` to the quiz. |
| `middleman.php?cmid=` | Hand-over page before the configuration download. |
| `userinfo.php` | Returns the signed-in user as `X-LMS-USER-ID`, `X-LMS-USER-USERNAME`, `X-LMS-USER-EMAIL` and `X-LMS-USER-IDNUMBER` headers for SEB clients; `0` when nobody is signed in. |

## Troubleshooting

| Observation | Probable cause | Measure |
|---|---|---|
| SEB asks for the sign-in although the quiz allows auto-login | The student holds an excluded role, or the site does not run on https | Check the role settings and the address of the site |
| "The launch link has expired" | SEB needed longer to start than the grace period allows | Extend the grace period |
| "The launch link was created for another network address" | The browser and SEB use different addresses, for example IPv4 and IPv6 or a proxy | Switch off the binding to the address |
| The switch is not available in the quiz | The quiz does not use SEB, or uses the SEB client configuration | Choose a mode in which Moodle provides the configuration |

## Uninstalling

Uninstall the plugin under **Site administration > Plugins > Plugins overview**. This removes its settings, keys and web service, and the service account of the exam portal with its role and token.

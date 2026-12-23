# Exam portal integration

This guide is for the developers and administrators who connect an exam portal to Moodle. It covers the setup on both sides and the runtime flow. Working examples for Node.js, PHP and Python with Microsoft Entra ID are in [portal-examples.md](portal-examples.md).

## Overview

```mermaid
flowchart LR
    subgraph SD ["Student device"]
        BR["Usual browser"]
        SEB["Safe Exam Browser"]
    end
    subgraph Portal
        P["Portal backend"]
        IDP[("Identity provider e.g. Entra ID")]
    end
    subgraph Moodle
        WS["REST web service get_seb_config"]
        AL["autologin.php"]
        CFG["SEB config.php"]
        Q["Quiz"]
    end
    BR -- "(1) sign in" --> IDP
    BR -- "(2) click start" --> P
    P -- "(3) token + cmid + user + IP" --> WS
    WS -- "(4) launchurl / sebxml" --> P
    P -- "(5) redirect sebs:// or stream .seb" --> BR
    BR -- "(6) opens" --> SEB
    SEB -- "(7) redeem key" --> AL
    AL -- "(8a) launch link" --> CFG
    CFG --> Q
    AL -- "(8b) config file" --> Q
```

## Setup

Both sides must be set up before the first launch. The Moodle side is done once per site; the quiz switch is set per exam.

```mermaid
flowchart TD
    subgraph M ["Moodle administrator"]
        M1["Install or upgrade the plugin"] --> M2["Open the page Site administration, Plugins, Activity modules, Quiz, SEB auto-login: exam portal setup"]
        M2 --> M3["Enter the portal server IP addresses and click 'Set up or repair'"]
        M3 --> M4["Moodle enables web services, REST and the webservice auth plugin, creates the service account, its role, the service authorisation and the token"]
        M4 --> M5["Copy the token. It is shown only once"]
        M5 --> M6["Settings: 'Match portal users by' = username, e-mail or ID number"]
        M6 --> M7["Settings: 'What the portal receives' = launch link, configuration file or both"]
        M7 --> M8["Each exam quiz: require SEB and set 'Allow launches from an exam portal' = Yes"]
        M8 --> M9["Note the quiz course module id cmid from the quiz URL view.php?id=cmid"]
    end
    subgraph PS ["Portal developer"]
        P1["Store MOODLE_URL and MOODLE_WS_TOKEN as server-side secrets"] --> P2["Map each portal exam to its Moodle cmid"]
        P2 --> P3["Pick the identity claim that matches 'Match portal users by', e.g. UPN or e-mail"]
        P3 --> P4["Choose the delivery per exam: launch link, or .seb file for client configuration quizzes"]
        P4 --> P5["Build the start endpoint, see runtime flow"]
        P5 --> P6["Test with the smoke test in portal-examples.md"]
    end
    M5 -. "token, over a secure channel" .-> P1
    M9 -. "cmid list" .-> P2
    M6 -. "matching field" .-> P3
    M7 -. "allowed delivery" .-> P4
```

Checklist for the Moodle side, all visible on the setup page as status checks:

- Web services and the REST protocol are enabled.
- The `webservice` authentication plugin is enabled (required for token users from Moodle 5.3).
- The service "SEB Autologin Portal Service" is enabled and the account `seb_portal_api` is an authorised user.
- The account holds the role "SEB exam portal service" (capabilities `quizaccess/seb_autologin:generateconfig` and `webservice/rest:use`).
- A token exists and is restricted to the portal server IP addresses.

## Runtime flow

```mermaid
sequenceDiagram
    autonumber
    actor S as Student
    participant B as Browser
    participant P as Portal backend
    participant M as Moodle web service
    participant SEB as Safe Exam Browser
    participant A as Moodle autologin.php

    S->>B: Open portal
    B->>P: GET /exams
    P-->>B: Redirect to identity provider if needed
    S->>B: Click 'Start exam'
    B->>P: GET /exam/{cmid}/launch
    P->>P: Check portal session and that the student may take this exam
    P->>M: POST server.php wsfunction=quizaccess_seb_autologin_get_seb_config wstoken, cmid, username, ipaddress
    alt Student not eligible
        M-->>P: error error:noquizaccess
        P-->>B: Show a clear message, no SEB start
    else Launch link (manual, template or upload quizzes)
        M-->>P: launchurl (sebs://...autologin.php?...&next=config), expiresat
        P-->>B: 302 Location: launchurl
        B->>SEB: Open sebs:// link
        SEB->>A: GET autologin.php?id&userid&key&next=config
        A->>A: Redeem key, check user again, sign in
        A-->>SEB: Hand-over page, then config.php
        SEB->>SEB: Reconfigure with the unchanged quiz settings (Config Key valid)
        SEB->>A: Quiz opens, signed in
    else Configuration file (client configuration quizzes)
        M-->>P: sebxml with startURL = autologin.php?...&next=quiz
        P-->>B: 302 to /seb-config/{download id}
        B->>P: GET /seb-config/{download id}
        P-->>B: sebxml, Content-Type: application/seb
        B->>SEB: Open .seb file
        SEB->>A: GET startURL
        A->>A: Redeem key, sign in
        A-->>SEB: Redirect to the quiz
    end
```

## Rules for the portal

- **Call the web service on every click.** Each call returns a new key valid for five minutes by default (setting "Portal key lifetime"). Never cache or reuse `launchurl` or `sebxml`. Do not place them in the list of exams and do not send them by email.
- **Make the start button a plain link to your launch endpoint** (`/exam/{cmid}/launch`), not to the `sebs://` link. A student whose SEB crashed clicks again and receives a new key, without reloading the portal page.
- **Optional: lock the button for a few seconds after a click** to prevent double starts, then re-enable it with a label such as "Start again". Earlier unused keys stay valid (up to five pending keys per student), so a double click does not break the first launch.
- **Send `ipaddress`** with the student's address as your server sees it, so the key only works from that device. Leave it empty when students reach Moodle through a different NAT or proxy than the portal.
- **Authenticate students yourself** before calling the service. The token can start exams for any eligible student of quizzes with portal launch enabled. Keep it server-side, restrict it to the portal server IP addresses, and regenerate it on the setup page if it leaks.
- **Handle errors** by showing the student a short message based on `errorcode` (see [Web service reference](#web-service-reference)) and logging the rest. Use a request timeout of about 10 seconds.
- **Let SEB fetch the `.seb` file more than once**: SEB for Windows sends a `HEAD` and then `GET` requests, each without cookies. Put the file behind a random download id that expires after about a minute, not after the first request, answer `HEAD` with status 200, and send `Content-Type: application/seb` and `Cache-Control: no-store`.

## Example start button

```html
<a class="btn btn-primary" href="/exam/123/launch" data-exam-start>Start exam</a>
<script>
document.querySelectorAll('[data-exam-start]').forEach((link) => {
    link.addEventListener('click', (e) => {
        if (link.dataset.busy) {
            e.preventDefault();
            return;
        }
        link.dataset.busy = '1';
        link.setAttribute('aria-disabled', 'true');
        link.textContent = 'Starting Safe Exam Browser...';
        setTimeout(() => {
            delete link.dataset.busy;
            link.removeAttribute('aria-disabled');
            link.textContent = 'Start exam again';
        }, 10000);
    });
});
</script>
```

## Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| `invalidtoken` | Token revoked, regenerated or mistyped | Copy the current token from the setup page. |
| `accessexception` or `wsaccessusernologin` | Token not allowed from this IP, or `webservice` auth disabled | Check the IP restriction and the status checks on the setup page. |
| `error:portalnotenabled` | Quiz switch off or SEB not required | Edit the quiz settings. |
| `error:usernotfound` | Claim does not match "Match portal users by" | Send the right claim or change the setting. |
| SEB shows "Automatic sign-in did not work" | Key used, expired, or from another IP | Click start in the portal again; check the IP binding settings. |
| SEB asks for a quit or settings password, or reports a wrong Config Key | Per-student `.seb` file used on a manual or template quiz | Use the launch link for those quizzes. |

## Web service reference

Function `quizaccess_seb_autologin_get_seb_config`. Mints a short-lived key for a student and returns the launch data. Service: "SEB Autologin Portal Service" (`quizaccess_seb_autologin_portal`), restricted to authorised users, REST, POST.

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
| `error:noquizaccess` | No access to the course, cannot attempt the quiz, or the quiz is hidden from the student. |
| `error:rolenotallowed` | Excluded by the allowed or denied roles. |
| `error:httpsrequired` | The site does not run on https. |
| `error:nodelivery` | Only launch links are allowed and the quiz uses client configuration. |
| `invalidparameter` | Missing parameter or invalid `ipaddress`. |
| `nopermissions`, `invalidtoken`, ... | Standard web service errors. |

## Choosing the delivery

SEB computes the Config Key over the whole configuration file, including `startURL`. A per-student file therefore has a per-student Config Key (and Browser Exam Key) that the quiz cannot know.

| Quiz setting "Require the use of Safe Exam Browser" | Launch link (`launchurl`) | Configuration file (`sebxml`) |
|---|---|---|
| Yes, configure manually | Works, Config Key checked | Config Key check fails |
| Yes, use an existing template | Works, Config Key checked | Config Key check fails |
| Yes, upload my own config | Works, Config Key checked | Fails; encrypted uploads cannot be rewritten at all |
| Yes, use SEB client configuration | Not available | Works when no Browser Exam Keys are listed; SEB defaults apply |

Use the launch link wherever possible. Use the configuration file only for quizzes in client configuration mode, protect it with a settings password in the SEB Config Tool, and add network restrictions or a quiz password for defence in depth. The setting "What the portal receives" limits the response to one delivery.

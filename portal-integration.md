<!--
SEB auto-login (quizaccess_seb_autologin), exam portal integration guide.
Copyright 2024 ETH Zurich. Author: Nexterday (https://github.com/Nexterday). GNU GPL v3 or later.
-->

# Exam portal integration (mode 2)

This guide is for the developers and administrators who connect an exam portal to Moodle. It covers the setup on both sides and the runtime flow. Working examples for Node.js, PHP and Python with Microsoft Entra ID are in the `portal-examples` folder delivered with the plugin (outside the Moodle web root on purpose).

## Overview

```mermaid
flowchart LR
    subgraph Student device
        BR[Normal browser]
        SEB[Safe Exam Browser]
    end
    subgraph Portal
        P[Portal backend]
        IDP[(Identity provider<br/>e.g. Entra ID)]
    end
    subgraph Moodle
        WS[REST web service<br/>get_seb_config]
        AL[autologin.php]
        CFG[SEB config.php]
        Q[Quiz]
    end
    BR -- 1. sign in --> IDP
    BR -- 2. click start --> P
    P -- 3. token + cmid + user + IP --> WS
    WS -- 4. launchurl / sebxml --> P
    P -- 5. redirect sebs:// or stream .seb --> BR
    BR -- 6. opens --> SEB
    SEB -- 7. redeem key --> AL
    AL -- 8a. launch link --> CFG
    CFG --> Q
    AL -- 8b. config file --> Q
```

## Setup

Both sides must be set up before the first launch. The Moodle side is done once per site; the quiz switch is set per exam.

```mermaid
flowchart TD
    subgraph M [Moodle administrator]
        M1[Install or upgrade the plugin] --> M2[Site administration > Plugins > Activity modules ><br/>Quiz > SEB auto-login: exam portal setup]
        M2 --> M3[Enter the portal server IP addresses<br/>and click &quot;Set up or repair&quot;]
        M3 --> M4[Moodle enables web services, REST and the<br/>webservice auth plugin, creates the service account,<br/>its role, the service authorisation and the token]
        M4 --> M5[Copy the token. It is shown only once]
        M5 --> M6[Settings: &quot;Match portal users by&quot; =<br/>username, e-mail or ID number]
        M6 --> M7[Settings: &quot;What the portal receives&quot; =<br/>launch link, configuration file or both]
        M7 --> M8[Each exam quiz: require SEB and set<br/>&quot;Allow launches from an exam portal&quot; = Yes]
        M8 --> M9[Note the quiz course module id cmid<br/>from the quiz URL view.php?id=cmid]
    end
    subgraph PS [Portal developer]
        P1[Store MOODLE_URL and MOODLE_WS_TOKEN<br/>as server-side secrets] --> P2[Map each portal exam to its Moodle cmid]
        P2 --> P3[Pick the identity claim that matches<br/>&quot;Match portal users by&quot;, e.g. UPN or e-mail]
        P3 --> P4[Choose the delivery per exam:<br/>launch link, or .seb file for client configuration quizzes]
        P4 --> P5[Build the start endpoint, see runtime flow]
        P5 --> P6[Test with portal-examples/test-launch.sh]
    end
    M5 -. token, over a secure channel .-> P1
    M9 -. cmid list .-> P2
    M6 -. matching field .-> P3
    M7 -. allowed delivery .-> P4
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
    S->>B: Click "Start exam"
    B->>P: GET /exam/{cmid}/launch
    P->>P: Check portal session and that the student may take this exam
    P->>M: POST server.php wsfunction=quizaccess_seb_autologin_get_seb_config<br/>wstoken, cmid, username, ipaddress
    alt Student not eligible
        M-->>P: {"errorcode": "error:noquizaccess", ...}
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
        P-->>B: 302 to /seb-config/{one-time id}
        B->>P: GET /seb-config/{one-time id}
        P-->>B: sebxml, Content-Type: application/seb
        B->>SEB: Open .seb file
        SEB->>A: GET startURL
        A->>A: Redeem key, sign in
        A-->>SEB: Redirect to the quiz
    end
```

## Rules for the portal

- **Call the web service on every click.** Each call returns a new single-use key valid for about a minute (setting "Portal key lifetime"). Never cache or reuse `launchurl` or `sebxml`, never put them in the exam list page, and never email them.
- **Make the start button a plain link to your launch endpoint** (`/exam/{cmid}/launch`), not to the `sebs://` link. A student whose SEB crashed simply clicks again and gets a new key, without reloading the portal page.
- **Optional: lock the button for a few seconds after a click** to prevent double starts, then re-enable it with a label such as "Start again". Earlier unused keys stay valid (up to five pending keys per student), so a double click does not break the first launch.
- **Send `ipaddress`** with the student's address as your server sees it, so the key only works from that device. Leave it empty when students reach Moodle through a different NAT or proxy than the portal.
- **Authenticate students yourself** before calling the service. The token can start exams for any eligible student of quizzes with portal launch enabled. Keep it server-side, restrict it to the portal server IP addresses, and regenerate it on the setup page if it leaks.
- **Handle errors** by showing the student a short message based on `errorcode` (see the README table) and logging the rest. Use a request timeout (10 seconds is plenty).
- **Serve the `.seb` file only once**: keep `sebxml` in memory or a short-lived store under a random one-time id, delete it on first download, and send it with `Content-Type: application/seb` and `Cache-Control: no-store`.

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

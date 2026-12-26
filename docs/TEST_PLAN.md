# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  SEB and operating system: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3 on **https** with a certificate that the test computers trust. SEB does not keep the session on http
- A Windows computer and a Mac with Safe Exam Browser 3. Both are needed: they open a launch link in different ways
- The plugin with its default settings, and cron

| Test data | |
|---|---|
| Quiz A | SEB: configured manually, launch from the page on |
| Quiz B | SEB: template, launch from the page and from the portal on |
| Quiz C | SEB: uploaded configuration, portal only |
| Quiz D | SEB client configuration |
| Students | Mara, Yannick, and Lea with an account that is suspended |
| Tim | student and teaching assistant ("non-editing teacher") in the course |
| Teacher, administrator | |
| Portal | the service account of the set-up page, and a computer to send requests |

A portal request without a portal:

```sh
curl "https://moodle.example.org/webservice/rest/server.php" \
  --data-urlencode "wstoken=$TOKEN" \
  -d "wsfunction=quizaccess_seb_autologin_get_seb_config&moodlewsrestformat=json" \
  -d "cmid=42" -d "username=mara"
```

The parameters are explained in [portal-integration.md](portal-integration.md).

## Automatic tests

| What | Command from the Moodle root |
|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite quizaccess_seb_autologin_testsuite` |
| One class | `vendor/bin/phpunit --filter rule_test` |

They cover keys, conditions and the web service. They cannot start SEB, so the cases marked **SEB** always need a real computer.

## Short round

Once on Windows and once on the Mac:

- [ ] TP-01 **SEB** As Mara, open quiz A and click **Launch Safe Exam Browser**. SEB opens the quiz, Mara is signed in, no form to sign in
  was shown.
- [ ] TP-02 **SEB** The page "one moment" appears for some seconds on the way. SEB then restarts with the settings of the quiz.
- [ ] TP-03 **SEB** Start the attempt, answer a question, submit.
- [ ] TP-04 **SEB** End SEB with force during the attempt and launch again without reloading the page. The attempt continues.
- [ ] TP-05 The button is locked after a click and then says **Launch Safe Exam Browser again**.
- [ ] TP-06 **SEB** Quiz D: SEB asks for the sign-in as usual, and the switch is not offered in the settings of the quiz.
- [ ] TP-07 Open the quiz in the usual browser. An attempt is not possible there.

## Launch link

- [ ] TP-10 **SEB** Windows: a computer that needs 60 seconds to start SEB. The sign-in still works.
- [ ] TP-11 Set the grace period to 0. On Windows the sign-in fails with an explanation, on the Mac it works. Set it back to 5 minutes.
- [ ] TP-12 **SEB** Copy a link, wait for 16 minutes, open it. "The launch link has expired" and the normal sign-in.
- [ ] TP-13 Open the link of Mara on another computer. Refused because of the address, with an entry in the log.
- [ ] TP-14 Click six times. The newest five links are valid.
- [ ] TP-15 Leave the page of the quiz open until the session ends, then click. The page asks to sign in and does not show an error.
- [ ] TP-16 **SEB** Click **Sign in manually** on the help page. The quiz opens after the sign-in.

## Portal

- [ ] TP-20 **SEB** Request a launch for Mara in quiz C and open the link. SEB opens the quiz.
- [ ] TP-21 **SEB** The same with the configuration file instead of the link.
- [ ] TP-22 Quiz A does not allow the portal: an error message, no link.
- [ ] TP-23 An unknown user name, a user in no course, and an e-mail address that two accounts share: an error message for each.
- [ ] TP-24 Send the address of the student with the request. The link works only from there.
- [ ] TP-25 Replace the token in the set-up page. The old one is refused at once.

## Who is refused

- [ ] TP-30 Tim gets SEB without automatic sign-in, because one of the roles is on the list of denied roles.
- [ ] TP-31 The administrator and the teacher as well. Also through the portal.
- [ ] TP-32 Lea is refused, and so is Yannick after the end of the enrolment, with a link that was made before.
- [ ] TP-33 Hide quiz B after the link was made. Refused.
- [ ] TP-34 Change the user number in the link, then the number of the quiz, then one letter of the key. Refused each time.
- [ ] TP-35 Change `next` in the link to a foreign address. The browser stays on Moodle.
- [ ] TP-36 Each refusal is in the log as "Safe Exam Browser launch refused" with its reason and without the key.

## Settings

- [ ] TP-40 Switch the plugin off. All quizzes work with the normal sign-in, and their settings are kept.
- [ ] TP-41 Copy quiz B, and restore a backup of the course. The two switches are the same, and no keys are in the backup.
- [ ] TP-42 `userinfo.php` returns the user in SEB, and `0` without a session.
- [ ] TP-43 Uninstall on a copy of the site. The service account, its role and the token are gone.

## Real test

A mock exam before the first real one, in the room and with the computers of the exam:

1. At least 30 students, Windows and Mac, half of them with accounts that sign in through the login service of the organisation.
2. All of them launch within one minute.
3. Three pull the network cable while SEB starts, three end SEB during the attempt.
4. Pass: everybody is in the own attempt within three minutes, nobody had to type a password in SEB, and the log has no refusal without an
   explanation.

## Figures

| Version | What | Value |
|---|---|---|
| 2.2.0 | 300 students start within a minute, Moodle 5.3 | everybody in their own account, median 0.6 s, slowest 0.8 s |
| 2.2.0 | the same on Moodle 5.0 | median 0.9 s, slowest 2.0 s |
| 2.2.0 | the same on Moodle 4.5 | median 0.6 s, slowest 1.0 s |
| 2.2.0 | 300 students start within five seconds, Moodle 5.3, 24 requests at a time | everybody in their own account, median 24 s, slowest 27 s |
| 2.2.0 | requests of SEB for Windows and macOS repeated by a script, Moodle 4.5, 5.0 and 5.3, and attempts at abuse | 351 checks, all as expected |

The time is from the click to the open quiz, without the start of SEB and its waiting time. All of it ran on one computer, with the requests that
SEB for Windows sends. SEB itself was not part of these figures.

## Tracing a problem

- The log of Moodle: "Safe Exam Browser launch refused" names the reason. No entry at all means that SEB never reached Moodle.
- The log of SEB is on Windows in `%LocalAppData%\SafeExamBrowser\Logs`, and on the Mac in the folder that its settings name.
- Windows only: does `middleman.php` appear? A proxy that shortens or changes this page breaks the sign-in, because SEB keeps the session
  only after a complete web page.
- More causes are in the [guide for administrators](administration.md#troubleshooting).
- A report needs the versions of Moodle, the plugin, SEB and the operating system, the way of launching and the time of the attempt. No
  links with keys.

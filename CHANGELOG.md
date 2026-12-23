# Changelog

## 2.2.0

This is a pre-release. Test the sign-in with SEB on your own exam computers before you use it in an exam.

### Fixed

- Launch links work again with Safe Exam Browser for Windows when it takes longer than 10 seconds to start. SEB requests the link up to three times without cookies, and the key expired after the first request.
- The exam portal can no longer be matched to a different account whose username, e-mail address or ID number differs only in accents.
- Changing the portal IP addresses, or regenerating the token, now updates the account and its token together. The portal could be locked out before.
- Quizzes saved without the auto-login fields keep their stored values, and new quizzes get the site default.
- Students with access to the course through a category role can use auto-login again.
- The exam portal examples accept the repeated download requests of SEB for Windows.

### Changed

- `HEAD` requests on the sign-in link no longer sign anyone in.
- Default key times: 15 minutes for the launch button, 5 minutes for exam portals, 5 minutes after the first use.
- Any role that can attempt the quiz may be signed in by default. Teachers and managers still sign in themselves.
- The web service refuses launches when the site does not run on https.
- The exam portal examples moved to `docs/portal-examples.md`, so no example code is executable below the web root.

### Removed

- `sebclientautologin.php`, `classes/external/user.php` and `lib.php`, which were announced as removed in 2.0.0 but still present.

## 2.1.0

- Launch button states, sign-in help page inside SEB, guides for students and exam portals.

## 2.0.0

- Launches requested by an exam portal, site settings including the default for new quizzes, events, privacy provider and scheduled key cleanup.

## 0.1

- Auto-login from the quiz page.

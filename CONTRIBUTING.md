# Contributing

## Reporting problems and proposing features

Open an [issue](https://github.com/ethz-let/moodle-quizaccess_seb_autologin/issues/new/choose) with one of the templates. For problems, state the versions of Moodle, the plugin, SEB and the operating system. The operating system matters, because SEB requests a launch link differently on Windows and macOS.

## Pull requests

1. Discuss larger changes in an issue first.
2. Create a branch from `main` and limit the pull request to one topic.
3. Follow the [Moodle coding style](https://moodledev.io/general/development/policies/codingstyle).
4. Add or adapt PHPUnit tests for each change in behaviour.
5. Record the change in `CHANGELOG.md`, and in `UPGRADING.md` if administrators need to act.
6. Test changes to the sign-in with SEB on Windows and macOS, and state the versions in the pull request. The cases are in the [test plan](docs/TEST_PLAN.md). Each corrected error adds or changes a case.

The checks in `.github/workflows/ci.yml` run on every pull request and must pass without warnings. To run the tests locally:

```sh
vendor/bin/phpunit --testsuite quizaccess_seb_autologin_testsuite
```

Contributions are licensed under the GNU GPL, version 3 or later. All participants follow the [code of conduct](CODE_OF_CONDUCT.md).

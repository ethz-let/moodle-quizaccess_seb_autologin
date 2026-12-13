#!/bin/sh
# Smoke test of the portal web service from the command line.
# Usage: MOODLE_URL=https://moodle.example.edu MOODLE_WS_TOKEN=... ./test-launch.sh <cmid> <username> [ipaddress]
#
# Copyright (C) 2026 Nexterday (https://github.com/nexterday)
# License: GNU General Public License v3.0 or later (GPL-3.0-or-later)
# Use at your own risk.
set -eu
curl -sS -X POST "$MOODLE_URL/webservice/rest/server.php" \
  --data-urlencode "wstoken=$MOODLE_WS_TOKEN" \
  --data-urlencode "wsfunction=quizaccess_seb_autologin_get_seb_config" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "cmid=$1" \
  --data-urlencode "username=$2" \
  --data-urlencode "ipaddress=${3:-}"
echo

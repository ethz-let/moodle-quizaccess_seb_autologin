# Exam portal examples

Starting points for the portal side, with Microsoft Entra ID as the identity provider. Run them on the portal server, never inside the Moodle directory. The [integration guide](portal-integration.md) explains the flow and the rules.

## Smoke test from the command line

```sh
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
```

## Node.js (Express)

```js
/**
 * Exam portal example (Node.js, Express, Microsoft Entra ID) for quizaccess_seb_autologin.
 *
 * The student signs in to the portal with Entra ID (Windows Hello, passkeys and MFA work in the normal
 * browser), clicks an exam, and the portal asks Moodle for a short-lived launch.
 *
 * SEB_DELIVERY=link   (default) redirect the browser to the sebs:// launch link returned by Moodle.
 *                     The quiz configuration and its Config Key stay unchanged.
 * SEB_DELIVERY=config stream the per-student .seb file. Only for quizzes that use the SEB client configuration.
 *
 * requireEntraAuth is your Entra ID middleware (for example MSAL Node) and must set req.auth.account.username.
 *
 * Copyright (C) 2026 Nexterday (https://github.com/nexterday)
 * License: GNU General Public License v3.0 or later (GPL-3.0-or-later)
 * Use at your own risk.
 */

const express = require('express');
const crypto = require('crypto');
const axios = require('axios');
const {requireEntraAuth} = require('./auth');

const app = express();
// Behind a reverse proxy, trust exactly that proxy, otherwise students can choose the address in req.ip themselves.
app.set('trust proxy', process.env.TRUSTED_PROXY || false);

const MOODLE_URL = process.env.MOODLE_URL;
const MOODLE_WS_TOKEN = process.env.MOODLE_WS_TOKEN;
const PORTAL_HOST = process.env.PORTAL_HOST; // Host name of this portal; never take it from the request.
const SEB_DELIVERY = process.env.SEB_DELIVERY || 'link';

// Short-lived download ids for the config delivery. SEB for Windows requests the file up to three times (HEAD, then GET),
// so they expire by time instead of on first use. Use a shared store (Redis) when the portal runs on several nodes.
const launchTokens = new Map();

/**
 * Ask Moodle for a launch.
 *
 * @param {number} cmid Course module id of the quiz.
 * @param {string} username Moodle username (or e-mail / ID number, see the plugin setting).
 * @param {string} ipaddress Student IP address, binds the key to it; empty to skip.
 * @returns {Promise<object>} sebxml, launchurl, expiresat, warnings.
 */
async function getSebLaunch(cmid, username, ipaddress) {
  const params = new URLSearchParams({
    wstoken: MOODLE_WS_TOKEN,
    wsfunction: 'quizaccess_seb_autologin_get_seb_config',
    moodlewsrestformat: 'json',
    cmid: String(cmid),
    username,
    ipaddress: ipaddress || '',
  });
  const {data} = await axios.post(`${MOODLE_URL}/webservice/rest/server.php`, params.toString(), {
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    timeout: 10000,
  });
  if (data.exception) {
    const error = new Error(data.message);
    error.code = data.errorcode;
    throw error;
  }
  return data;
}

app.get('/exam/:cmid/launch', requireEntraAuth, async (req, res) => {
  const cmid = parseInt(req.params.cmid, 10);
  if (!Number.isInteger(cmid) || cmid <= 0) {
    return res.status(400).send('Invalid exam.');
  }
  const moodleUsername = req.auth.account.username.toLowerCase();

  if (SEB_DELIVERY === 'link') {
    try {
      const data = await getSebLaunch(cmid, moodleUsername, req.ip);
      if (!data.launchurl) {
        return res.status(409).send('This exam needs the configuration file delivery.');
      }
      res.setHeader('Cache-Control', 'no-store');
      return res.redirect(303, data.launchurl);
    } catch (e) {
      return res.status(502).send(`Moodle refused the launch: ${e.message}`);
    }
  }

  // Config delivery: SEB itself downloads the file from the portal, without the portal session cookie,
  // so hand it a short-lived download id.
  const token = crypto.randomBytes(24).toString('hex');
  launchTokens.set(token, {cmid, username: moodleUsername, ip: req.ip, expiresAt: Date.now() + 60000});
  return res.redirect(303, `sebs://${PORTAL_HOST}/seb-config/${token}`);
});

app.get('/seb-config/:token', async (req, res) => {
  const entry = launchTokens.get(req.params.token);
  if (!entry || Date.now() > entry.expiresAt) {
    return res.status(403).send('Launch link expired.');
  }
  if (req.method === 'HEAD') {
    return res.type('application/seb').end();
  }
  try {
    const data = await getSebLaunch(entry.cmid, entry.username, entry.ip);
    if (!data.sebxml) {
      return res.status(409).send('Moodle returned no configuration file for this exam.');
    }
    res.setHeader('Content-Type', 'application/seb');
    res.setHeader('Content-Disposition', `attachment; filename="exam-${entry.cmid}.seb"`);
    res.setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');
    return res.send(data.sebxml);
  } catch (e) {
    return res.status(502).send(`Moodle refused the launch: ${e.message}`);
  }
});

// Drop expired download ids.
setInterval(() => {
  const now = Date.now();
  for (const [token, entry] of launchTokens) {
    if (entry.expiresAt < now) {
      launchTokens.delete(token);
    }
  }
}, 60000).unref();

module.exports = app;
```

## PHP

```php
<?php
/**
 * Exam portal example (plain PHP, OIDC with Microsoft Entra ID) for quizaccess_seb_autologin.
 *
 * GET ?cmid=123   Student clicks an exam (needs the Entra ID session).
 * GET ?token=...  SEB downloads the configuration file (config delivery only).
 *
 * SEB_DELIVERY=link   (default) redirect to the sebs:// launch link from Moodle; the quiz Config Key stays valid.
 * SEB_DELIVERY=config stream the per-student .seb file; only for quizzes using the SEB client configuration.
 *
 * PORTAL_HOST is the host name of this portal; never take it from the request.
 * Requires the APCu extension for the download ids of the config delivery. SEB for Windows requests the file up to
 * three times (HEAD, then GET), so the ids expire by time instead of on first use.
 *
 * Copyright (C) 2026 Nexterday (https://github.com/nexterday)
 * License: GNU General Public License v3.0 or later (GPL-3.0-or-later)
 * Use at your own risk.
 */

session_start();

/**
 * Ask Moodle for a launch.
 *
 * @param int $cmid Course module id of the quiz.
 * @param string $username Moodle username.
 * @param string $ipaddress Student IP address, or empty.
 * @return array Decoded response.
 */
function seb_get_launch(int $cmid, string $username, string $ipaddress): array {
    $ch = curl_init(getenv('MOODLE_URL') . '/webservice/rest/server.php');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_POSTFIELDS => http_build_query([
            'wstoken' => getenv('MOODLE_WS_TOKEN'),
            'wsfunction' => 'quizaccess_seb_autologin_get_seb_config',
            'moodlewsrestformat' => 'json',
            'cmid' => $cmid,
            'username' => $username,
            'ipaddress' => $ipaddress,
        ]),
    ]);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = is_string($response) ? json_decode($response, true) : null;
    if ($status !== 200 || !is_array($data)) {
        return ['exception' => 'transport', 'message' => 'Moodle could not be reached.'];
    }
    return $data;
}

/**
 * Stop with an HTTP status and a plain text message.
 *
 * @param int $status HTTP status.
 * @param string $message Message.
 */
function seb_fail(int $status, string $message): void {
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

$delivery = getenv('SEB_DELIVERY') ?: 'link';

if (isset($_GET['token'])) {
    $token = preg_replace('/[^a-f0-9]/', '', (string)$_GET['token']);
    $cachekey = "seb_launch_{$token}";
    $entry = apcu_fetch($cachekey, $success);
    if (!$success || empty($entry)) {
        seb_fail(403, 'Launch token invalid or expired.');
    }

    if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
        header('Content-Type: application/seb');
        exit;
    }

    $data = seb_get_launch((int)$entry['cmid'], $entry['username'], $entry['ip']);
    if (!empty($data['exception']) || empty($data['sebxml'])) {
        seb_fail(502, 'Failed to fetch the SEB configuration from Moodle: ' . ($data['message'] ?? 'no configuration'));
    }

    header('Content-Type: application/seb');
    header('Content-Disposition: attachment; filename="exam-' . (int)$entry['cmid'] . '.seb"');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo $data['sebxml'];
    exit;
}

if (empty($_SESSION['entra_claims']['preferred_username'])) {
    seb_fail(401, 'Please sign in with Microsoft Entra ID first.');
}

$cmid = filter_input(INPUT_GET, 'cmid', FILTER_VALIDATE_INT);
if (!$cmid || $cmid < 1) {
    seb_fail(400, 'Invalid quiz ID.');
}

$moodleusername = strtolower(trim($_SESSION['entra_claims']['preferred_username']));
// Behind a reverse proxy, take the client address from the header your proxy sets.
$clientip = $_SERVER['REMOTE_ADDR'] ?? '';

if ($delivery === 'link') {
    $data = seb_get_launch($cmid, $moodleusername, $clientip);
    if (!empty($data['exception']) || empty($data['launchurl'])) {
        seb_fail(502, 'Moodle refused the launch: ' . ($data['message'] ?? 'no launch link for this exam'));
    }
    header('Cache-Control: no-store');
    header('Location: ' . $data['launchurl'], true, 303);
    exit;
}

$token = bin2hex(random_bytes(24));
apcu_store("seb_launch_{$token}", ['cmid' => $cmid, 'username' => $moodleusername, 'ip' => $clientip], 60);
header('Location: sebs://' . getenv('PORTAL_HOST') . strtok($_SERVER['REQUEST_URI'], '?') . '?token=' . $token, true, 303);
exit;
```

## Python (FastAPI)

```python
# Exam portal example (Python, FastAPI, Microsoft Entra ID) for quizaccess_seb_autologin.
#
# SEB_DELIVERY=link   (default) redirect to the sebs:// launch link from Moodle; the quiz Config Key stays valid.
# SEB_DELIVERY=config stream the per-student .seb file; only for quizzes using the SEB client configuration.
#
# The Entra ID login (for example with MSAL or Authlib) must store the claims in request.session["user"].
# Add SessionMiddleware to the app.
#
# Copyright (C) 2026 Nexterday (https://github.com/nexterday)
# License: GNU General Public License v3.0 or later (GPL-3.0-or-later)
# Use at your own risk.

import os
import secrets
import time

import httpx
from fastapi import Depends, FastAPI, HTTPException, Request
from fastapi.responses import RedirectResponse, Response

app = FastAPI()
MOODLE_URL = os.environ["MOODLE_URL"]
MOODLE_WS_TOKEN = os.environ["MOODLE_WS_TOKEN"]
PORTAL_HOST = os.environ["PORTAL_HOST"]  # Host name of this portal; never take it from the request.
SEB_DELIVERY = os.environ.get("SEB_DELIVERY", "link")

# Short-lived download ids for the config delivery. SEB for Windows requests the file up to three times (HEAD,
# then GET), so they expire by time instead of on first use. Use a shared store (Redis) with several workers.
launch_tokens: dict[str, dict] = {}


def get_entra_user(request: Request) -> dict:
    user = request.session.get("user")
    if not user:
        raise HTTPException(status_code=401, detail="Not authenticated with Entra ID")
    return user


async def get_seb_launch(cmid: int, username: str, ipaddress: str) -> dict:
    payload = {
        "wstoken": MOODLE_WS_TOKEN,
        "wsfunction": "quizaccess_seb_autologin_get_seb_config",
        "moodlewsrestformat": "json",
        "cmid": cmid,
        "username": username,
        "ipaddress": ipaddress or "",
    }
    async with httpx.AsyncClient(timeout=10.0) as client:
        resp = await client.post(f"{MOODLE_URL}/webservice/rest/server.php", data=payload)
        resp.raise_for_status()
        data = resp.json()
    if "exception" in data:
        raise HTTPException(status_code=502, detail=data.get("message", "Moodle API error"))
    return data


def purge_tokens() -> None:
    now = time.time()
    for token in [t for t, e in launch_tokens.items() if e["expires_at"] < now]:
        launch_tokens.pop(token, None)


@app.get("/exam/{cmid}/launch")
async def launch_exam(cmid: int, request: Request, user: dict = Depends(get_entra_user)):
    if cmid < 1:
        raise HTTPException(status_code=400, detail="Invalid exam")
    username = user["preferred_username"].lower()
    clientip = request.client.host if request.client else ""

    if SEB_DELIVERY == "link":
        data = await get_seb_launch(cmid, username, clientip)
        if not data.get("launchurl"):
            raise HTTPException(status_code=409, detail="This exam needs the configuration file delivery")
        return RedirectResponse(url=data["launchurl"], status_code=303, headers={"Cache-Control": "no-store"})

    purge_tokens()
    token = secrets.token_urlsafe(24)
    launch_tokens[token] = {"cmid": cmid, "username": username, "ip": clientip, "expires_at": time.time() + 60}
    return RedirectResponse(url=f"sebs://{PORTAL_HOST}/seb-config/{token}", status_code=303)


@app.api_route("/seb-config/{token}", methods=["GET", "HEAD"])
async def serve_seb_config(token: str, request: Request):
    entry = launch_tokens.get(token)
    if not entry or time.time() > entry["expires_at"]:
        raise HTTPException(status_code=403, detail="Launch token invalid or expired")
    if request.method == "HEAD":
        return Response(media_type="application/seb")

    data = await get_seb_launch(entry["cmid"], entry["username"], entry["ip"])
    if not data.get("sebxml"):
        raise HTTPException(status_code=409, detail="Moodle returned no configuration file for this exam")

    return Response(
        content=data["sebxml"],
        media_type="application/seb",
        headers={
            "Content-Disposition": f'attachment; filename="exam-{entry["cmid"]}.seb"',
            "Cache-Control": "no-store, no-cache, must-revalidate",
        },
    )
```

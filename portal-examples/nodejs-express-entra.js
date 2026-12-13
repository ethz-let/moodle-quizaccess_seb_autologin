/**
 * Exam portal example (Node.js, Express, Microsoft Entra ID) for quizaccess_seb_autologin mode 2.
 *
 * The student signs in to the portal with Entra ID (Windows Hello, passkeys and MFA work in the normal
 * browser), clicks an exam, and the portal asks Moodle for a single-use launch.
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
app.set('trust proxy', true); // Needed for req.ip behind a reverse proxy.

const MOODLE_URL = process.env.MOODLE_URL;
const MOODLE_WS_TOKEN = process.env.MOODLE_WS_TOKEN;
const SEB_DELIVERY = process.env.SEB_DELIVERY || 'link';

// One-time tokens for the config delivery. Use a shared store (Redis) when the portal runs on several nodes.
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
  // so hand it a short-lived one-time token.
  const token = crypto.randomBytes(24).toString('hex');
  launchTokens.set(token, {cmid, username: moodleUsername, ip: req.ip, expiresAt: Date.now() + 30000});
  return res.redirect(303, `sebs://${req.get('host')}/seb-config/${token}`);
});

app.get('/seb-config/:token', async (req, res) => {
  const entry = launchTokens.get(req.params.token);
  launchTokens.delete(req.params.token);
  if (!entry || Date.now() > entry.expiresAt) {
    return res.status(403).send('Launch link expired or already used.');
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

// Drop expired one-time tokens.
setInterval(() => {
  const now = Date.now();
  for (const [token, entry] of launchTokens) {
    if (entry.expiresAt < now) {
      launchTokens.delete(token);
    }
  }
}, 60000).unref();

module.exports = app;

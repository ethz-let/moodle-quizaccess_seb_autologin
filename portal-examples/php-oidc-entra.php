<?php
/**
 * Exam portal example (plain PHP, OIDC with Microsoft Entra ID) for quizaccess_seb_autologin mode 2.
 *
 * GET ?cmid=123   Student clicks an exam (needs the Entra ID session).
 * GET ?token=...  SEB downloads the configuration file (config delivery only).
 *
 * SEB_DELIVERY=link   (default) redirect to the sebs:// launch link from Moodle; the quiz Config Key stays valid.
 * SEB_DELIVERY=config stream the per-student .seb file; only for quizzes using the SEB client configuration.
 *
 * Requires the APCu extension for the one-time tokens of the config delivery.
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
    apcu_delete($cachekey);
    if (!$success || empty($entry)) {
        seb_fail(403, 'Launch token invalid or expired.');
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
apcu_store("seb_launch_{$token}", ['cmid' => $cmid, 'username' => $moodleusername, 'ip' => $clientip], 30);
header('Location: sebs://' . $_SERVER['HTTP_HOST'] . strtok($_SERVER['REQUEST_URI'], '?') . '?token=' . $token, true, 303);
exit;

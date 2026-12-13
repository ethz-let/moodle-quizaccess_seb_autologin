<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Admin page that creates the exam portal service account, role and token (mode 2).
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use quizaccess_seb_autologin\form\portal_setup_form;
use quizaccess_seb_autologin\local\portal_setup;

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('quizaccess_seb_autologin_portalsetup');

$component = 'quizaccess_seb_autologin';
$pageurl = new \core\url('/mod/quiz/accessrule/seb_autologin/portalsetup.php');
$status = portal_setup::status();

$form = new portal_setup_form($pageurl, [
    'hasuser' => !empty($status->user),
    'hastoken' => !empty($status->tokens),
]);
$form->set_data(['iprestriction' => $status->authorised->iprestriction ?? '']);

$newtoken = null;
if ($data = $form->get_data()) {
    $iprestriction = trim((string)$data->iprestriction);
    if (!empty($data->setup)) {
        $newtoken = portal_setup::setup($iprestriction);
        $message = get_string('portalsetupdone', $component);
    } else if (!empty($data->regenerate)) {
        $newtoken = portal_setup::regenerate_token($iprestriction);
        $message = get_string('portaltokenregenerated', $component);
    } else if (!empty($data->revoke)) {
        portal_setup::revoke_tokens();
        $message = get_string('portaltokenrevoked', $component);
    }
    if ($newtoken === null) {
        redirect($pageurl, $message ?? '', null, \core\output\notification::NOTIFY_SUCCESS);
    }
    // A new token is shown once, on this response only, and never stored in the session or the log.
    \core\notification::success($message);
    $status = portal_setup::status();
    $form = new portal_setup_form($pageurl, ['hasuser' => true, 'hastoken' => true]);
    $form->set_data(['iprestriction' => $iprestriction]);
}

$yes = static fn(bool $ok): array => ['ok' => $ok, 'label' => get_string($ok ? 'yes' : 'no')];
$service = $status->service;
$context = [
    'complete' => portal_setup::is_complete($status),
    'newtoken' => $newtoken,
    'checks' => [
        ['name' => get_string('portalcheckwebservices', $component)] + $yes($status->webservices),
        ['name' => get_string('portalcheckrest', $component)] + $yes($status->rest),
        ['name' => get_string('portalcheckauth', $component)] + $yes($status->authwebservice),
        ['name' => get_string('portalcheckportalenabled', $component)] + $yes($status->portalenabled),
        ['name' => get_string('portalcheckservice', $component)] + $yes($status->serviceenabled),
        ['name' => get_string('portalcheckuser', $component)] + $yes(!empty($status->user)),
        ['name' => get_string('portalcheckrole', $component)] + $yes($status->roleassigned),
        ['name' => get_string('portalcheckauthorised', $component)] + $yes(!empty($status->authorised)),
        ['name' => get_string('portalchecktoken', $component)] + $yes(!empty($status->tokens)),
    ],
    'username' => $status->user ? s($status->user->username) : null,
    'userurl' => $status->user ? (new \core\url('/user/profile.php', ['id' => $status->user->id]))->out(false) : null,
    'serviceurl' => $service
        ? (new \core\url('/admin/webservice/service_users.php', ['id' => $service->id]))->out(false) : null,
    'tokens' => array_map(static fn(stdClass $token): array => [
        'ending' => '…' . substr($token->token, -6),
        'iprestriction' => $token->iprestriction ?: get_string('any'),
        'created' => userdate((int)$token->timecreated),
        'lastaccess' => $token->lastaccess ? userdate((int)$token->lastaccess) : get_string('never'),
    ], $status->tokens),
    'endpoint' => (new \core\url('/webservice/rest/server.php'))->out(false),
    'function' => 'quizaccess_seb_autologin_get_seb_config',
];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('portalsetup', $component));
echo $OUTPUT->render_from_template('quizaccess_seb_autologin/portal_setup', $context);
$form->display();
echo $OUTPUT->footer();

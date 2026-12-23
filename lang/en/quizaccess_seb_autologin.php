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
 * English strings of quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['autologinfailed'] = 'Automatic sign-in did not work';
$string['autologinfailed_help'] = 'Close Safe Exam Browser and start it again from the quiz page or the exam portal. Every start creates a new sign-in link, so you do not need to reload the page first. You can also sign in here with your Moodle account.';
$string['enableportal'] = 'Allow launches from an exam portal';
$string['enableportal_help'] = 'When enabled, an exam portal connected through the "SEB Autologin Portal Service" can request a Safe Exam Browser launch for an enrolled student of this quiz (mode 2). The portal authenticates the student itself, then receives a short-lived launch link or configuration file from Moodle.

With the launch link, the quiz configuration stays unchanged and Config Key checks keep working. A per-student configuration file only passes the SEB checks when the quiz uses "Use an existing SEB client configuration".';
$string['enableseb_autologin'] = 'Sign in automatically when launched from this page';
$string['enableseb_autologin_help'] = 'When enabled, the "Launch Safe Exam Browser" button on the quiz page signs the student in inside Safe Exam Browser (mode 1). The student authenticates in the normal browser first, including single sign-on, multi-factor authentication, Windows Hello or passkeys, so no login prompt is needed inside SEB.

The button creates a key that is only valid for a short time. Site administrators and other privileged accounts always sign in manually.

Available when the quiz configures SEB manually, from a template or with an uploaded configuration, because Moodle then serves the configuration file.';
$string['error:disabled'] = 'Automatic sign-in for Safe Exam Browser is disabled on this site.';
$string['error:expiredkey'] = 'The launch link has expired. Go back to the quiz page or the exam portal and launch Safe Exam Browser again.';
$string['error:httpsrequired'] = 'Automatic sign-in for Safe Exam Browser requires the site to run on https.';
$string['error:invalidkey'] = 'The launch link is not valid or has already been used. Go back to the quiz page or the exam portal and launch Safe Exam Browser again.';
$string['error:ipmismatch'] = 'The launch link was created for another network address. Launch Safe Exam Browser again from this computer.';
$string['error:iprestriction'] = '"{$a}" is not a valid IP address or subnet.';
$string['error:keymismatch'] = 'The launch link does not belong to this account.';
$string['error:nodelivery'] = 'The site only allows launch links for exam portals, and this quiz uses the SEB client configuration, for which Moodle serves no configuration.';
$string['error:noquizaccess'] = 'The account cannot attempt this quiz.';
$string['error:otheruserloggedin'] = 'Another account is already signed in. Sign out and launch Safe Exam Browser again.';
$string['error:portaldisabled'] = 'Launches from exam portals are disabled on this site.';
$string['error:portalnotenabled'] = 'Launches from exam portals are not enabled for this quiz, or the quiz does not require Safe Exam Browser.';
$string['error:privileged'] = 'Automatic sign-in is not available for administrators and other privileged accounts. Sign in manually.';
$string['error:rolenotallowed'] = 'Automatic sign-in is not available for the roles of this account in the course.';
$string['error:servicemissing'] = 'The "SEB Autologin Portal Service" does not exist. Run the upgrade from the notifications page first.';
$string['error:setupincomplete'] = 'Set up the service account first.';
$string['error:usernotactive'] = 'The account is suspended, locked, not confirmed or cannot sign in.';
$string['error:usernotfound'] = 'No single account matches the given identifier.';
$string['eventautologincompleted'] = 'Signed in to Safe Exam Browser with a launch key';
$string['eventautologinfailed'] = 'Safe Exam Browser launch refused';
$string['eventexpiredkeyspurged'] = 'Expired Safe Exam Browser launch keys deleted';
$string['eventlaunchkeycreated'] = 'Safe Exam Browser launched with auto-login';
$string['eventportallaunchcreated'] = 'Safe Exam Browser launch requested by exam portal';
$string['eventportalsetupchanged'] = 'Exam portal service account changed';
$string['handover'] = 'Signed in. Loading the exam configuration...';
$string['launchagain'] = 'Launch Safe Exam Browser again';
$string['launchagainhelp'] = 'Safe Exam Browser did not open, was closed or stopped? Click the button again. Each click creates a new sign-in link, no page reload needed.';
$string['launchdisabledsite'] = 'Launching from the quiz page is disabled in the site administration.';
$string['launchrefreshed'] = 'The quiz page was out of date. Click "Launch Safe Exam Browser" again.';
$string['launchseb'] = 'Launch Safe Exam Browser';
$string['launchstarting'] = 'Starting Safe Exam Browser...';
$string['launchstartinghelp'] = 'Safe Exam Browser is starting and signs you in automatically. Allow the browser to open it if asked.';
$string['pluginname'] = 'SEB auto-login';
$string['portalaccount'] = 'Service account';
$string['portalcheck'] = 'Check';
$string['portalcheckauth'] = 'Web services authentication enabled';
$string['portalcheckauthorised'] = 'Account authorised for the service';
$string['portalcheckportalenabled'] = 'Exam portal launches enabled';
$string['portalcheckrest'] = 'REST protocol enabled';
$string['portalcheckrole'] = 'Role assigned to the account';
$string['portalcheckservice'] = 'SEB Autologin Portal Service enabled';
$string['portalchecktoken'] = 'Token issued';
$string['portalcheckuser'] = 'Service account exists';
$string['portalcheckwebservices'] = 'Web services enabled';
$string['portalcomplete'] = 'The exam portal can connect. Enable "Allow launches from an exam portal" in the settings of each quiz it may launch.';
$string['portaldisabledsite'] = 'Exam portal launches are disabled in the site administration.';
$string['portalendpoint'] = 'REST endpoint';
$string['portalfunction'] = 'Function';
$string['portalincomplete'] = 'Some parts are missing. "Set up or repair" creates them; existing parts are kept.';
$string['portaliprestriction'] = 'Portal IP addresses';
$string['portaliprestriction_help'] = 'Addresses or subnets the exam portal server calls Moodle from, separated by commas, for example 10.20.0.15 or 10.20.0.0/16. The token only works from these addresses. Leave empty to allow any address, which is not recommended in production.';
$string['portalroledescription'] = 'Role of the exam portal service account. It can request Safe Exam Browser launches for students through the quizaccess_seb_autologin web service and has no other rights. Created by the SEB auto-login access rule.';
$string['portalrolename'] = 'SEB exam portal service';
$string['portalservice'] = 'Service';
$string['portalserviceusers'] = 'Authorised users';
$string['portalsetup'] = 'SEB auto-login: exam portal setup';
$string['portalsetupdone'] = 'The exam portal service account is set up.';
$string['portalsetupintro'] = 'An exam portal that authenticates students itself can start Safe Exam Browser for them with the quizaccess_seb_autologin_get_seb_config web service. This page creates a dedicated account with a minimal role, authorises it for the service and issues its token. Web services, the REST protocol and the web services authentication plugin are enabled when needed.';
$string['portalsetuprun'] = 'Set up or repair';
$string['portalstatus'] = 'Setup status';
$string['portaltoken'] = 'Token';
$string['portaltokencreated'] = 'Created';
$string['portaltokenlastaccess'] = 'Last used';
$string['portaltokenname'] = 'SEB exam portal';
$string['portaltokennew'] = 'Copy this token into the configuration of the exam portal now. It is not shown again; regenerate it if it gets lost.';
$string['portaltokenregenerate'] = 'Regenerate token';
$string['portaltokenregenerated'] = 'A new token was issued and the previous one no longer works.';
$string['portaltokenrevoke'] = 'Revoke token';
$string['portaltokenrevoked'] = 'The token was revoked. The exam portal can no longer request launches.';
$string['portaltokens'] = 'Tokens';
$string['portaluserdescription'] = 'Service account of the exam portal, created by the SEB auto-login access rule. It cannot sign in interactively.';
$string['portaluserfirstname'] = 'SEB exam portal';
$string['portaluserlastname'] = 'Service';
$string['privacy:metadata:core_userkey'] = 'Short-lived keys that sign a student in inside Safe Exam Browser. They expire after a short time and are deleted when used or by a scheduled task.';
$string['privacy:metadata:examportal'] = 'When an exam portal requests a launch, Moodle returns a launch link or configuration file that identifies the student.';
$string['privacy:metadata:examportal:key'] = 'The short-lived launch key.';
$string['privacy:metadata:examportal:userid'] = 'The Moodle id of the student.';
$string['seb_autologin:generateconfig'] = 'Request Safe Exam Browser launches for students (exam portal)';
$string['settings:allowedroles'] = 'Roles that can be signed in automatically';
$string['settings:allowedroles_desc'] = 'Only users with at least one of these roles in the quiz, its course or a parent category are signed in automatically. Select none to allow any role that can attempt the quiz.';
$string['settings:bindlaunchip'] = 'Bind launch keys to the IP address';
$string['settings:bindlaunchip_desc'] = 'Keys created from the quiz page only work from the address of the browser that created them. Turn this off only when the normal browser and Safe Exam Browser reach Moodle through different addresses.';
$string['settings:bindportalip'] = 'Bind portal keys to the student IP address';
$string['settings:bindportalip_desc'] = 'When the portal sends the student address in the ipaddress parameter, the key only works from that address.';
$string['settings:defaultlaunch'] = 'Enable for new quizzes';
$string['settings:defaultlaunch_desc'] = 'Default of "Sign in automatically when launched from this page" in the settings of new quizzes.';
$string['settings:defaultportal'] = 'Enable for new quizzes';
$string['settings:defaultportal_desc'] = 'Default of "Allow launches from an exam portal" in the settings of new quizzes.';
$string['settings:deniedroles'] = 'Roles that are never signed in automatically';
$string['settings:deniedroles_desc'] = 'Users with any of these roles in the quiz, its course or a parent category always sign in manually, even if they also hold an allowed role. Site administrators and holders of moodle/site:config are always excluded.';
$string['settings:enabled'] = 'Enable';
$string['settings:enabled_desc'] = 'Switch automatic sign-in off for the whole site. The settings of each quiz are kept.';
$string['settings:general'] = 'General';
$string['settings:general_desc'] = 'Students authenticate in their normal browser, where single sign-on, multi-factor authentication, Windows Hello and passkeys work, and are then signed in inside Safe Exam Browser with a short-lived key. Administrators and other privileged accounts are never signed in automatically.';
$string['settings:launch'] = 'Mode 1: launch from the quiz page';
$string['settings:launch_desc'] = 'The student is signed in to Moodle and uses the "Launch Safe Exam Browser" button of the quiz.';
$string['settings:launchenabled'] = 'Enable launches from the quiz page';
$string['settings:launchenabled_desc'] = 'Allow the "Launch Safe Exam Browser" button to sign students in. Each quiz must allow it too.';
$string['settings:launchkeylifetime'] = 'Launch key lifetime';
$string['settings:launchkeylifetime_desc'] = 'How long a key created by the launch button stays valid. It has to cover the time Safe Exam Browser needs to start on slow computers. Between 10 seconds and 15 minutes.';
$string['settings:portal'] = 'Mode 2: launch from an exam portal';
$string['settings:portal_desc'] = 'An external exam portal authenticates the student and requests the launch from Moodle. Use the <a href="{$a}">exam portal setup</a> to create the service account and token.';
$string['settings:portaldelivery'] = 'What the portal receives';
$string['settings:portaldelivery_both'] = 'Launch link and configuration file';
$string['settings:portaldelivery_config'] = 'Configuration file only';
$string['settings:portaldelivery_desc'] = 'The launch link keeps the quiz configuration and its Config Key unchanged and works when Moodle serves the configuration (manual, template or uploaded). The configuration file carries the key in its start URL and is the only option for quizzes that use the SEB client configuration.';
$string['settings:portaldelivery_link'] = 'Launch link only';
$string['settings:portalenabled'] = 'Enable exam portal launches';
$string['settings:portalenabled_desc'] = 'Allow the quizaccess_seb_autologin_get_seb_config web service to create launches. Each quiz must allow it too.';
$string['settings:portalkeylifetime'] = 'Portal key lifetime';
$string['settings:portalkeylifetime_desc'] = 'How long a key created for an exam portal stays valid. Between 10 seconds and 15 minutes.';
$string['settings:portaluserfield'] = 'Match portal users by';
$string['settings:portaluserfield_desc'] = 'User field compared with the identifier the portal sends, for example the user principal name of Microsoft Entra ID. E-mail addresses are compared without case and must be unique.';
$string['settings:redeemgrace'] = 'Grace period after first use';
$string['settings:redeemgrace_desc'] = 'Safe Exam Browser for Windows requests a launch link up to three times while it starts, each time as a new visitor. A used key stays valid for this time, then it is removed. Below about one minute, students on slow computers may have to sign in manually. 0 makes keys strictly single-use and stops launch links from working on Windows. At most 15 minutes.';
$string['settings:redirectdelay'] = 'Hand-over delay';
$string['settings:redirectdelay_desc'] = 'Time the hand-over page waits before Safe Exam Browser loads the quiz configuration, after signing in from a launch link.';
$string['settings:relaunchcooldown'] = 'Launch button pause';
$string['settings:relaunchcooldown_desc'] = 'After a click, the launch button shows "Starting Safe Exam Browser..." for this time and ignores further clicks, then offers to launch again. Every launch creates a new key, so students never need to reload the quiz page. Between 1 and 60 seconds.';
$string['settings:userinfoenabled'] = 'User information for SEB clients';
$string['settings:userinfoenabled_desc'] = 'Answer requests to /mod/quiz/accessrule/seb_autologin/userinfo.php with the id, username, e-mail and ID number of the signed-in user, in X-LMS-USER-* headers.';
$string['signinmanually'] = 'Sign in manually';
$string['studentinfo'] = 'Safe Exam Browser signs you in automatically when you start it with the button on this page. If it closes, click the button again; no page reload is needed.';
$string['taskpurgeexpiredkeys'] = 'Delete expired Safe Exam Browser launch keys';
$string['tokencopied'] = 'Token copied to clipboard';
$string['warning:configkeychanged'] = 'The configuration file contains a per-student start URL, so its Config Key differs from the one the quiz expects. Use the launch link, or set the quiz to use the SEB client configuration.';
$string['warning:configunreadable'] = 'The quiz configuration could not be read (for example an encrypted upload). Use the launch link.';
$string['warning:nolaunchurl'] = 'The quiz uses the SEB client configuration, so there is no launch link. Deliver the returned configuration file (sebxml) instead.';

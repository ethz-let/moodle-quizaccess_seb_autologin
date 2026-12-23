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
 * German strings of quizaccess_seb_autologin.
 *
 * @package    quizaccess_seb_autologin
 * @copyright  2024 ETH Zurich (moodle@id.ethz.ch)
 * @author     Nexterday {@link https://github.com/Nexterday}
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['autologinfailed'] = 'Die automatische Anmeldung hat nicht funktioniert';
$string['autologinfailed_help'] = 'Schliessen Sie den Safe Exam Browser und starten Sie ihn erneut über die Testseite oder das Prüfungsportal. Jeder Start erzeugt einen neuen Anmeldelink, die Seite muss dafür nicht neu geladen werden. Sie können sich auch hier mit Ihrem Moodle-Konto anmelden.';
$string['enableportal'] = 'Starts aus einem Prüfungsportal erlauben';
$string['enableportal_help'] = 'Wenn aktiviert, kann ein über den «SEB Autologin Portal Service» verbundenes Prüfungsportal für eingeschriebene Teilnehmende dieses Tests einen Start des Safe Exam Browser anfordern (Modus 2). Das Portal authentifiziert die Person selbst und erhält von Moodle einen kurz gültigen Startlink oder eine Konfigurationsdatei.

Mit dem Startlink bleibt die Testkonfiguration unverändert und die Prüfung des Config Key funktioniert weiter. Eine personenbezogene Konfigurationsdatei besteht die SEB-Prüfung nur, wenn der Test «Vorhandene SEB-Client-Konfiguration verwenden» nutzt.';
$string['enableseb_autologin'] = 'Beim Start von dieser Seite automatisch anmelden';
$string['enableseb_autologin_help'] = 'Wenn aktiviert, meldet die Schaltfläche «Safe Exam Browser starten» auf der Testseite die Person im Safe Exam Browser automatisch an (Modus 1). Die Anmeldung erfolgt vorher im normalen Browser, inklusive Single Sign-on, Mehrfaktor-Authentifizierung, Windows Hello oder Passkeys, sodass im SEB keine Anmeldung nötig ist.

Die Schaltfläche erzeugt einen nur kurz gültigen Schlüssel. Administrator/innen und andere privilegierte Konten melden sich immer selbst an.

Verfügbar, wenn der Test SEB manuell, über eine Vorlage oder mit einer hochgeladenen Konfiguration einrichtet, weil Moodle dann die Konfigurationsdatei ausliefert.';
$string['error:disabled'] = 'Die automatische Anmeldung für den Safe Exam Browser ist auf dieser Website deaktiviert.';
$string['error:expiredkey'] = 'Der Startlink ist abgelaufen. Gehen Sie zurück zur Testseite oder zum Prüfungsportal und starten Sie den Safe Exam Browser erneut.';
$string['error:httpsrequired'] = 'Die automatische Anmeldung für den Safe Exam Browser setzt https voraus.';
$string['error:invalidkey'] = 'Der Startlink ist ungültig oder wurde bereits verwendet. Gehen Sie zurück zur Testseite oder zum Prüfungsportal und starten Sie den Safe Exam Browser erneut.';
$string['error:ipmismatch'] = 'Der Startlink wurde für eine andere Netzwerkadresse erstellt. Starten Sie den Safe Exam Browser auf diesem Computer erneut.';
$string['error:iprestriction'] = '«{$a}» ist keine gültige IP-Adresse und kein gültiges Subnetz.';
$string['error:keymismatch'] = 'Der Startlink gehört nicht zu diesem Konto.';
$string['error:nodelivery'] = 'Für Prüfungsportale sind nur Startlinks erlaubt, dieser Test nutzt aber die SEB-Client-Konfiguration, für die Moodle keine Konfiguration ausliefert.';
$string['error:noquizaccess'] = 'Das Konto kann diesen Test nicht durchführen.';
$string['error:otheruserloggedin'] = 'Ein anderes Konto ist bereits angemeldet. Melden Sie sich ab und starten Sie den Safe Exam Browser erneut.';
$string['error:portaldisabled'] = 'Starts aus Prüfungsportalen sind auf dieser Website deaktiviert.';
$string['error:portalnotenabled'] = 'Starts aus Prüfungsportalen sind für diesen Test nicht erlaubt, oder der Test verlangt keinen Safe Exam Browser.';
$string['error:privileged'] = 'Für Administrator/innen und andere privilegierte Konten gibt es keine automatische Anmeldung. Melden Sie sich selbst an.';
$string['error:rolenotallowed'] = 'Für die Rollen dieses Kontos im Kurs ist keine automatische Anmeldung vorgesehen.';
$string['error:servicemissing'] = 'Der «SEB Autologin Portal Service» existiert nicht. Führen Sie zuerst die Aktualisierung über die Seite «Mitteilungen» aus.';
$string['error:setupincomplete'] = 'Richten Sie zuerst das Dienstkonto ein.';
$string['error:usernotactive'] = 'Das Konto ist gesperrt, blockiert, nicht bestätigt oder kann sich nicht anmelden.';
$string['error:usernotfound'] = 'Kein eindeutiges Konto passt zur übermittelten Kennung.';
$string['eventautologincompleted'] = 'Mit Startschlüssel im Safe Exam Browser angemeldet';
$string['eventautologinfailed'] = 'Start des Safe Exam Browser abgelehnt';
$string['eventexpiredkeyspurged'] = 'Abgelaufene Startschlüssel für den Safe Exam Browser gelöscht';
$string['eventlaunchkeycreated'] = 'Safe Exam Browser mit automatischer Anmeldung gestartet';
$string['eventportallaunchcreated'] = 'Start des Safe Exam Browser vom Prüfungsportal angefordert';
$string['eventportalsetupchanged'] = 'Dienstkonto des Prüfungsportals geändert';
$string['handover'] = 'Angemeldet. Die Prüfungskonfiguration wird geladen...';
$string['launchagain'] = 'Safe Exam Browser erneut starten';
$string['launchagainhelp'] = 'Der Safe Exam Browser hat sich nicht geöffnet, wurde geschlossen oder ist abgebrochen? Klicken Sie erneut auf die Schaltfläche. Jeder Klick erzeugt einen neuen Anmeldelink, ohne dass die Seite neu geladen werden muss.';
$string['launchdisabledsite'] = 'Starts von der Testseite sind in der Website-Administration deaktiviert.';
$string['launchrefreshed'] = 'Die Testseite war veraltet. Klicken Sie erneut auf «Safe Exam Browser starten».';
$string['launchseb'] = 'Safe Exam Browser starten';
$string['launchstarting'] = 'Safe Exam Browser wird gestartet...';
$string['launchstartinghelp'] = 'Der Safe Exam Browser startet und meldet Sie automatisch an. Erlauben Sie dem Browser, ihn zu öffnen, falls er nachfragt.';
$string['pluginname'] = 'SEB-Auto-Login';
$string['portalaccount'] = 'Dienstkonto';
$string['portalcheck'] = 'Prüfung';
$string['portalcheckauth'] = 'Webservice-Authentifizierung aktiviert';
$string['portalcheckauthorised'] = 'Konto für den Dienst berechtigt';
$string['portalcheckportalenabled'] = 'Starts aus Prüfungsportalen aktiviert';
$string['portalcheckrest'] = 'REST-Protokoll aktiviert';
$string['portalcheckrole'] = 'Rolle dem Konto zugewiesen';
$string['portalcheckservice'] = 'SEB Autologin Portal Service aktiviert';
$string['portalchecktoken'] = 'Token ausgestellt';
$string['portalcheckuser'] = 'Dienstkonto vorhanden';
$string['portalcheckwebservices'] = 'Webservices aktiviert';
$string['portalcomplete'] = 'Das Prüfungsportal kann sich verbinden. Aktivieren Sie «Starts aus einem Prüfungsportal erlauben» in den Einstellungen jedes Tests, den es starten darf.';
$string['portaldisabledsite'] = 'Starts aus Prüfungsportalen sind in der Website-Administration deaktiviert.';
$string['portalendpoint'] = 'REST-Endpunkt';
$string['portalfunction'] = 'Funktion';
$string['portalincomplete'] = 'Einige Teile fehlen. «Einrichten oder reparieren» erstellt sie; vorhandene Teile bleiben erhalten.';
$string['portaliprestriction'] = 'IP-Adressen des Portals';
$string['portaliprestriction_help'] = 'Adressen oder Subnetze, von denen der Server des Prüfungsportals Moodle aufruft, durch Kommas getrennt, zum Beispiel 10.20.0.15 oder 10.20.0.0/16. Das Token funktioniert nur von diesen Adressen aus. Leer lassen erlaubt jede Adresse, was im Produktivbetrieb nicht empfohlen ist.';
$string['portalroledescription'] = 'Rolle des Dienstkontos des Prüfungsportals. Sie kann über den Webservice quizaccess_seb_autologin Starts des Safe Exam Browser für Teilnehmende anfordern und hat keine weiteren Rechte. Erstellt von der Zugriffsregel SEB-Auto-Login.';
$string['portalrolename'] = 'SEB-Prüfungsportal-Dienst';
$string['portalservice'] = 'Dienst';
$string['portalserviceusers'] = 'Berechtigte Nutzer/innen';
$string['portalsetup'] = 'SEB-Auto-Login: Prüfungsportal einrichten';
$string['portalsetupdone'] = 'Das Dienstkonto des Prüfungsportals ist eingerichtet.';
$string['portalsetupintro'] = 'Ein Prüfungsportal, das Teilnehmende selbst authentifiziert, kann den Safe Exam Browser für sie über den Webservice quizaccess_seb_autologin_get_seb_config starten. Diese Seite erstellt ein eigenes Konto mit einer minimalen Rolle, berechtigt es für den Dienst und stellt sein Token aus. Webservices, das REST-Protokoll und die Webservice-Authentifizierung werden bei Bedarf aktiviert.';
$string['portalsetuprun'] = 'Einrichten oder reparieren';
$string['portalstatus'] = 'Stand der Einrichtung';
$string['portaltoken'] = 'Token';
$string['portaltokencreated'] = 'Erstellt';
$string['portaltokenlastaccess'] = 'Zuletzt verwendet';
$string['portaltokenname'] = 'SEB-Prüfungsportal';
$string['portaltokennew'] = 'Übernehmen Sie dieses Token jetzt in die Konfiguration des Prüfungsportals. Es wird nicht erneut angezeigt; erzeugen Sie ein neues, falls es verloren geht.';
$string['portaltokenregenerate'] = 'Token neu erzeugen';
$string['portaltokenregenerated'] = 'Ein neues Token wurde ausgestellt, das bisherige funktioniert nicht mehr.';
$string['portaltokenrevoke'] = 'Token widerrufen';
$string['portaltokenrevoked'] = 'Das Token wurde widerrufen. Das Prüfungsportal kann keine Starts mehr anfordern.';
$string['portaltokens'] = 'Tokens';
$string['portaluserdescription'] = 'Dienstkonto des Prüfungsportals, erstellt von der Zugriffsregel SEB-Auto-Login. Es kann sich nicht interaktiv anmelden.';
$string['portaluserfirstname'] = 'SEB-Prüfungsportal';
$string['portaluserlastname'] = 'Dienst';
$string['privacy:metadata:core_userkey'] = 'Kurz gültige Schlüssel, die eine Person im Safe Exam Browser anmelden. Sie laufen nach kurzer Zeit ab und werden bei Verwendung oder durch eine geplante Aufgabe gelöscht.';
$string['privacy:metadata:examportal'] = 'Fordert ein Prüfungsportal einen Start an, gibt Moodle einen Startlink oder eine Konfigurationsdatei zurück, die die Person identifiziert.';
$string['privacy:metadata:examportal:key'] = 'Der kurz gültige Startschlüssel.';
$string['privacy:metadata:examportal:userid'] = 'Die Moodle-ID der Person.';
$string['seb_autologin:generateconfig'] = 'Starts des Safe Exam Browser für Teilnehmende anfordern (Prüfungsportal)';
$string['settings:allowedroles'] = 'Rollen mit automatischer Anmeldung';
$string['settings:allowedroles_desc'] = 'Nur Personen mit mindestens einer dieser Rollen im Test, seinem Kurs oder einem übergeordneten Kursbereich werden automatisch angemeldet. Keine Auswahl erlaubt jede Rolle, die den Test durchführen kann.';
$string['settings:bindlaunchip'] = 'Startschlüssel an die IP-Adresse binden';
$string['settings:bindlaunchip_desc'] = 'Auf der Testseite erzeugte Schlüssel funktionieren nur von der Adresse des Browsers aus, der sie erzeugt hat. Deaktivieren Sie dies nur, wenn normaler Browser und Safe Exam Browser Moodle über verschiedene Adressen erreichen.';
$string['settings:bindportalip'] = 'Portalschlüssel an die IP-Adresse der Person binden';
$string['settings:bindportalip_desc'] = 'Übermittelt das Portal die Adresse der Person im Parameter ipaddress, funktioniert der Schlüssel nur von dieser Adresse aus.';
$string['settings:defaultlaunch'] = 'Für neue Tests aktivieren';
$string['settings:defaultlaunch_desc'] = 'Standardwert von «Beim Start von dieser Seite automatisch anmelden» in den Einstellungen neuer Tests.';
$string['settings:defaultportal'] = 'Für neue Tests aktivieren';
$string['settings:defaultportal_desc'] = 'Standardwert von «Starts aus einem Prüfungsportal erlauben» in den Einstellungen neuer Tests.';
$string['settings:deniedroles'] = 'Rollen ohne automatische Anmeldung';
$string['settings:deniedroles_desc'] = 'Personen mit einer dieser Rollen im Test, seinem Kurs oder einem übergeordneten Kursbereich melden sich immer selbst an, auch wenn sie zusätzlich eine erlaubte Rolle haben. Administrator/innen und Inhaber/innen von moodle/site:config sind immer ausgeschlossen.';
$string['settings:enabled'] = 'Aktivieren';
$string['settings:enabled_desc'] = 'Schaltet die automatische Anmeldung für die ganze Website aus. Die Einstellungen der Tests bleiben erhalten.';
$string['settings:general'] = 'Allgemein';
$string['settings:general_desc'] = 'Teilnehmende melden sich in ihrem normalen Browser an, wo Single Sign-on, Mehrfaktor-Authentifizierung, Windows Hello und Passkeys funktionieren, und werden danach mit einem kurz gültigen Schlüssel im Safe Exam Browser angemeldet. Administrator/innen und andere privilegierte Konten werden nie automatisch angemeldet.';
$string['settings:launch'] = 'Modus 1: Start von der Testseite';
$string['settings:launch_desc'] = 'Die Person ist in Moodle angemeldet und verwendet die Schaltfläche «Safe Exam Browser starten» des Tests.';
$string['settings:launchenabled'] = 'Starts von der Testseite aktivieren';
$string['settings:launchenabled_desc'] = 'Erlaubt der Schaltfläche «Safe Exam Browser starten», Teilnehmende anzumelden. Jeder Test muss es ebenfalls erlauben.';
$string['settings:launchkeylifetime'] = 'Gültigkeit des Startschlüssels';
$string['settings:launchkeylifetime_desc'] = 'Wie lange ein von der Startschaltfläche erzeugter Schlüssel gültig bleibt. Die Zeit muss reichen, bis der Safe Exam Browser auch auf langsamen Computern gestartet ist. Zwischen 10 Sekunden und 15 Minuten.';
$string['settings:portal'] = 'Modus 2: Start aus einem Prüfungsportal';
$string['settings:portal_desc'] = 'Ein externes Prüfungsportal authentifiziert die Person und fordert den Start bei Moodle an. Verwenden Sie die <a href="{$a}">Einrichtung des Prüfungsportals</a>, um Dienstkonto und Token zu erstellen.';
$string['settings:portaldelivery'] = 'Was das Portal erhält';
$string['settings:portaldelivery_both'] = 'Startlink und Konfigurationsdatei';
$string['settings:portaldelivery_config'] = 'Nur Konfigurationsdatei';
$string['settings:portaldelivery_desc'] = 'Der Startlink lässt die Testkonfiguration und ihren Config Key unverändert und funktioniert, wenn Moodle die Konfiguration ausliefert (manuell, Vorlage oder hochgeladen). Die Konfigurationsdatei enthält den Schlüssel in ihrer Start-URL und ist die einzige Möglichkeit für Tests mit SEB-Client-Konfiguration.';
$string['settings:portaldelivery_link'] = 'Nur Startlink';
$string['settings:portalenabled'] = 'Starts aus Prüfungsportalen aktivieren';
$string['settings:portalenabled_desc'] = 'Erlaubt dem Webservice quizaccess_seb_autologin_get_seb_config, Starts zu erzeugen. Jeder Test muss es ebenfalls erlauben.';
$string['settings:portalkeylifetime'] = 'Gültigkeit des Portalschlüssels';
$string['settings:portalkeylifetime_desc'] = 'Wie lange ein für ein Prüfungsportal erzeugter Schlüssel gültig bleibt. Zwischen 10 Sekunden und 15 Minuten.';
$string['settings:portaluserfield'] = 'Portalkonten zuordnen über';
$string['settings:portaluserfield_desc'] = 'Nutzerfeld, mit dem die vom Portal gesendete Kennung verglichen wird, zum Beispiel der User Principal Name aus Microsoft Entra ID. E-Mail-Adressen werden ohne Gross-/Kleinschreibung verglichen und müssen eindeutig sein.';
$string['settings:redeemgrace'] = 'Nachfrist nach erster Verwendung';
$string['settings:redeemgrace_desc'] = 'Der Safe Exam Browser für Windows ruft einen Startlink beim Starten bis zu dreimal ab, jedes Mal als neue Besucherin oder neuer Besucher. Ein verwendeter Schlüssel bleibt so lange gültig und wird danach entfernt. Unter etwa einer Minute müssen sich Personen an langsamen Computern eventuell manuell anmelden. 0 macht Schlüssel strikt einmal verwendbar, Startlinks funktionieren dann unter Windows nicht. Höchstens 15 Minuten.';
$string['settings:redirectdelay'] = 'Verzögerung der Übergabeseite';
$string['settings:redirectdelay_desc'] = 'Wartezeit der Übergabeseite, bevor der Safe Exam Browser nach der Anmeldung über einen Startlink die Testkonfiguration lädt.';
$string['settings:relaunchcooldown'] = 'Pause der Startschaltfläche';
$string['settings:relaunchcooldown_desc'] = 'Nach einem Klick zeigt die Startschaltfläche für diese Zeit «Safe Exam Browser wird gestartet...» und ignoriert weitere Klicks, danach bietet sie einen erneuten Start an. Jeder Start erzeugt einen neuen Schlüssel, die Testseite muss nie neu geladen werden. Zwischen 1 und 60 Sekunden.';
$string['settings:userinfoenabled'] = 'Nutzerinformationen für SEB-Clients';
$string['settings:userinfoenabled_desc'] = 'Beantwortet Anfragen an /mod/quiz/accessrule/seb_autologin/userinfo.php mit ID, Anmeldename, E-Mail und ID-Nummer der angemeldeten Person in X-LMS-USER-*-Headern.';
$string['signinmanually'] = 'Selbst anmelden';
$string['studentinfo'] = 'Der Safe Exam Browser meldet Sie automatisch an, wenn Sie ihn mit der Schaltfläche auf dieser Seite starten. Schliesst er sich, klicken Sie einfach erneut auf die Schaltfläche; die Seite muss nicht neu geladen werden.';
$string['taskpurgeexpiredkeys'] = 'Abgelaufene Startschlüssel für den Safe Exam Browser löschen';
$string['tokencopied'] = 'Token in die Zwischenablage kopiert';
$string['warning:configkeychanged'] = 'Die Konfigurationsdatei enthält eine personenbezogene Start-URL, daher weicht ihr Config Key vom erwarteten Wert des Tests ab. Verwenden Sie den Startlink oder stellen Sie den Test auf die SEB-Client-Konfiguration um.';
$string['warning:configunreadable'] = 'Die Testkonfiguration konnte nicht gelesen werden (zum Beispiel ein verschlüsselter Upload). Verwenden Sie den Startlink.';
$string['warning:nolaunchurl'] = 'Der Test verwendet die SEB-Client-Konfiguration, daher gibt es keinen Startlink. Liefern Sie stattdessen die zurückgegebene Konfigurationsdatei (sebxml) aus.';

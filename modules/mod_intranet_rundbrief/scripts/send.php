<?php

/*
This file is part of VCMS.

VCMS is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

VCMS is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with VCMS. If not, see <http://www.gnu.org/licenses/>.
*/

use vcms\LibAssociation;
use vcms\LibAuth;
use vcms\LibDb;
use vcms\LibMail;
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


echo '<h1>Versand der Nachricht</h1>';

$stmt = LibDb::prepare('SELECT email FROM base_person WHERE id=:id');
$stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
$stmt->execute();
$email = LibDb::fetchValue($stmt, 'email');


if (!isset($_POST['message']) || $_POST['message'] == '' || !isset($_POST['subject'])) {
    LibMessages::addError('Es wurde kein Nachrichtentext eingegeben.');
} else {
    $subjectGroups = [];

    if (isset($_POST['fuchsia']) && $_POST['fuchsia'] == 'on') {
        $subjectGroups[] = 'Füchse';
    }

    if (isset($_POST['burschen']) && $_POST['burschen'] == 'on') {
        $subjectGroups[] = 'Burschen';
    }

    if (isset($_POST['ahah_interested']) && $_POST['ahah_interested'] == 'on' && (!isset($_POST['ahah']) || $_POST['ahah'] != 'on')) {
        $subjectGroups[] = 'Int. AHAH';
    }

    if (isset($_POST['ahah']) && $_POST['ahah'] == 'on') {
        $subjectGroups[] = 'AHAH';
    }

    if (isset($_POST['residents']) && $_POST['residents'] == 'on') {
        $subjectGroups[] = 'Hausbewohner';
    }

    if (isset($_POST['couleurdamen']) && $_POST['couleurdamen'] == 'on') {
        $subjectGroups[] = 'Couleurdamen';
    }

    if (isset($_POST['gattinnen_interested']) && $_POST['gattinnen_interested'] == 'on' && (!isset($_POST['gattinnen']) || $_POST['gattinnen'] != 'on')) {
        $subjectGroups[] = 'Int. Gattinnen';
    }

    if (isset($_POST['gattinnen']) && $_POST['gattinnen'] == 'on') {
        $subjectGroups[] = 'Gattinnen';
    }

    if (count($subjectGroups) == 0) {
        LibMessages::addError('Es wurde keine Adressatengruppe ausgewählt.');
    }

    $subjectGroupsString = '[' .implode(', ', $subjectGroups). '] ';
    $subjectRegionsString = '';

    if (isset($_POST['region']) && $_POST['region'] != '' && $_POST['region'] != 'NULL') {
        $stmt = LibDb::prepare('SELECT bezeichnung FROM base_region WHERE id=:id');
        $stmt->bindValue(':id', $_POST['region'], PDO::PARAM_INT);
        $stmt->execute();
        $region = LibDb::fetchValue($stmt, 'bezeichnung');

        if ($region != '') {
            $subjectRegionsString = '[' .$region. '] ';
        }
    }

    /*
    * build subject
    */
    $subject = '[' .LibSystemConfig::get()->verbindungName. '] ' .$subjectGroupsString . $subjectRegionsString . LibValue::string($_POST['subject']);

    /*
    * start output
    */
    echo '<p>' .LibString::protectXss($subject). '</p>';
    echo '<p>' .nl2br(LibString::protectXss($_POST['message'])). '</p>';

    /*
    * build and send mail
    */
    $sqlGroups = [];

    if (isset($_POST['fuchsia']) && $_POST['fuchsia'] == 'on') {
        $sqlGroups[] = "gruppe='F'";
    }

    if (isset($_POST['burschen']) && $_POST['burschen'] == 'on') {
        $sqlGroups[] = "gruppe='B'";
    }

    if (isset($_POST['ahah_interested']) && $_POST['ahah_interested'] == 'on') {
        $sqlGroups[] = "(gruppe = 'P' AND interessiert = 1)";
    }

    if (isset($_POST['ahah']) && $_POST['ahah'] == 'on') {
        $sqlGroups[] = "gruppe='P'";
    }

    if (isset($_POST['residents']) && $_POST['residents'] == 'on') {
        $sqlGroups[] = "((gruppe='F' OR gruppe='B') AND plz1=:plz AND strasse1 LIKE :street)";
    }

    if (isset($_POST['couleurdamen']) && $_POST['couleurdamen'] == 'on') {
        $sqlGroups[] = "gruppe='C'";
    }

    if (isset($_POST['gattinnen_interested']) && $_POST['gattinnen_interested'] == 'on') {
        $sqlGroups[] = "((gruppe='G' OR gruppe='W') AND interessiert = 1)";
    }

    if (isset($_POST['gattinnen']) && $_POST['gattinnen'] == 'on') {
        $sqlGroups[] = "(gruppe='G' OR gruppe='W')";
    }

    $sqlGroupsString = ' AND ('.implode(' OR ', $sqlGroups).') ';

    //evaluate regional restrictions
    $regionString = '';

    if (isset($_POST['region']) && $_POST['region'] != '' && $_POST['region'] != 'NULL') {
        $regionString = " AND (region1=:region OR region2=:region) ";
    }

    //build array of receivers
    $recipientsArray = [];

    //add receivers
    $sql = "SELECT anrede, titel, rang, vorname, praefix, name, suffix, email FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 ".$regionString.$sqlGroupsString ." AND gruppe != 'X' AND gruppe != 'T' AND gruppe != 'V' ORDER BY name";
    $stmt = LibDb::prepare($sql);

    if ($regionString != '') {
        $stmt->bindValue(':region', $_POST['region'], PDO::PARAM_INT);
    }

    if (isset($_POST['residents']) && $_POST['residents'] == 'on') {
        $streetNormalized = LibString::normalizeStreet(LibSystemConfig::get()->verbindungStrasse);

        $stmt->bindValue(':plz', LibSystemConfig::get()->verbindungPlz);
        $stmt->bindValue(':street', '%' .$streetNormalized. '%');
    }

    $stmt->execute();

    $i = 0;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $recipientsArray[$i][0] = $row['email'];
        $recipientsArray[$i][1] = LibPerson::formatNameString(LibValue::text($row['anrede']), LibValue::text($row['titel']), LibValue::text($row['rang']), LibValue::text($row['vorname']), LibValue::text($row['praefix']), LibValue::text($row['name']), LibValue::text($row['suffix']), 0);
        $i++;
    }

    //add Fuchsmajor
    if (isset($_POST['fuchsia']) && $_POST['fuchsia'] == 'on' && (!isset($_POST['burschen']) || $_POST['burschen'] != 'on')) {
        $board = LibAssociation::getContactableActiveBoardIds();

        $stmt = LibDb::prepare("SELECT anrede, titel, rang, vorname, praefix, name, suffix, email FROM base_person, mod_rundbrief_empfaenger WHERE (base_person.id = :fuchsmajor OR base_person.id = :fuchsmajor2) AND base_person.id = mod_rundbrief_empfaenger.id AND gruppe != 'X' AND gruppe != 'T' AND gruppe != 'V' AND empfaenger=1");
        $stmt->bindValue(':fuchsmajor', $board['fuchsmajor'], PDO::PARAM_INT);
        $stmt->bindValue(':fuchsmajor2', $board['fuchsmajor2'], PDO::PARAM_INT);
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['email'] != '') {
                $recipientsArray[$i][0] = $row['email'];
                $recipientsArray[$i][1] = LibPerson::formatNameString(LibValue::text($row['anrede']), LibValue::text($row['titel']), LibValue::text($row['rang']), LibValue::text($row['vorname']), LibValue::text($row['praefix']), LibValue::text($row['name']), LibValue::text($row['suffix']), 0);
                $i++;
            }
        }
    }

    //attachement
    $attachementFile = '';
    $attachementName = '';

    $attachement = LibValue::array($_FILES['anhang'] ?? null);

    if (isset($attachement['tmp_name']) && isset($attachement['name'])) {
        $attachementFile = LibValue::string($attachement['tmp_name']);
        $attachementName = LibValue::string($attachement['name']);
    }

    $recipientsPerMail = 15;
    $numberOfMails = ceil(count($recipientsArray) / $recipientsPerMail);

    for ($j = 0; $j < $numberOfMails; $j++) {
        $mailNumber = $j + 1;
        $subRecipientsArray = array_slice($recipientsArray, $j * $recipientsPerMail, $recipientsPerMail);

        echo '<hr />';
        echo '<p>Sende E-Mail ' .$mailNumber;

        if (is_file($attachementFile)) {
            echo ' mit Anhang';
        }

        echo ' an:</p>';
        echo '<p>';

        foreach ($subRecipientsArray as $recipient) {
            echo LibString::protectXSS($recipient[1]). ' &lt;' .LibString::protectXSS($recipient[0]). '&gt;<br />';
        }

        echo '</p>';

        sendMail(
            LibPerson::formatNameString(LibAuth::getSalutation(), LibAuth::getTitle(), '', LibAuth::getFirstName(), LibAuth::getPrefix(), LibAuth::getLastName(), LibAuth::getSuffix(), 4),
            $subject,
            LibValue::text($email),
            LibValue::text($_POST['message']),
            $subRecipientsArray,
            $attachementFile,
            $attachementName
        );
    }
}

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();


/** @param array<int, array{0: int|float|string|null, 1: string}> $recipientsArray */
function sendMail(?string $fromName, ?string $subject, ?string $replyEmail, ?string $message, array $recipientsArray, ?string $attachementFile, ?string $attachementName): void
{
    $mail = LibMail::createPHPMailer($fromName);

    $mail->Subject = (string) $subject;
    $mail->isHTML(false);
    $mail->addReplyTo((string) $replyEmail);
    $mail->Body = stripslashes((string) $message);

    if (!isOnBoard(LibAuth::getOffices())) {
        // low priority
        $mail->Priority = 5;
    }

    foreach ($recipientsArray as $recipient) {
        $mail->addBCC(LibValue::string($recipient[0]));
    }

    if ($attachementFile !== null && is_file($attachementFile)) {
        $mail->addAttachment($attachementFile, (string) $attachementName);
    }

    if (!$mail->send()) {
        echo '<p>Fehler beim Versand: ' .LibString::protectXSS($mail->ErrorInfo). '</p>';
    }
}

/** @param list<string> $offices */
function isOnBoard(array $offices): bool
{
    $boardOffices = ['senior', 'consenior', 'fuchsmajor', 'fuchsmajor2', 'scriptor', 'quaestor', 'jubelsenior', 'ahv_senior', 'ahv_consenior', 'ahv_keilbeauftragter', 'ahv_scriptor', 'ahv_quaestor'];
    $boardOfficesOfPerson = array_intersect($offices, $boardOffices);

    if (count($boardOfficesOfPerson) > 0) {
        return true;
    } else {
        return false;
    }
}

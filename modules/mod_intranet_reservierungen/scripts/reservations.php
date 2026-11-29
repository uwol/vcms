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

use vcms\LibAuth;
use vcms\LibDb;
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

$lastInsertId = '';

if (isset($_POST['datum']) && $_POST['datum'] < @date('Y-m-d')) {
    LibMessages::addError('Das Datum liegt in der Vergangenheit.');
} elseif (isset($_POST['datum']) && isset($_POST['beschreibung'])) {
    $stmt = LibDb::prepare('INSERT INTO mod_reservierung_reservierung (datum, beschreibung, person) VALUES (:datum, :beschreibung, :person)');
    $stmt->bindValue(':datum', LibTime::assureMysqlDate($_POST['datum']));
    $stmt->bindValue(':beschreibung', $_POST['beschreibung']);
    $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
    $stmt->execute();

    $lastInsertId = LibDb::lastInsertId();

    LibMessages::addNotification('Die Reservierung wurde gespeichert.');
}

if (isset($_POST['action']) && $_POST['action'] == 'delete' && isset($_POST['id']) && $_POST['id'] != '') {
    $stmt = LibDb::prepare('DELETE FROM mod_reservierung_reservierung WHERE id=:id AND person=:person');
    $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
    $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
    $stmt->execute();

    LibMessages::addNotification('Die Reservierung wurde gelöscht.');
}

/*
* Output
*/
echo '<h1>Reservierungen</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<div class="flex flex-wrap justify-start gap-2">';
echo '<a href="index.php?pid=intranet_reservation_book" class="ui-btn ui-btn-outline-secondary"><i class="fa fa-plus" aria-hidden="true"></i> Eine Reservierung hinzufügen</a>';
echo '</div>';
echo '</div>';
echo '</div>';

$stmt = LibDb::prepare('SELECT id, datum, beschreibung, person FROM mod_reservierung_reservierung WHERE datum >= :datum ORDER BY datum');
$stmt->bindValue(':datum', date('Y-m-d'));
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<div id="' . $row['id'] . '" class="ui-card' . LibString::getLastInsertId($lastInsertId, LibValue::id($row['id'])) . '">';
    echo '<div class="ui-card-header">';
    echo '<h3 class="ui-card-title inline">';
    echo LibTime::formatDateString(LibValue::text($row['datum']));
    echo ' ';
    echo '<a href="index.php?pid=intranet_person&amp;id=' . $row['person'] . '">';
    echo LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['person']), 0));
    echo '</a>';
    echo '</h3>';

    if (LibAuth::getId() == $row['person']) {
        echo ' ';
        echo '<form method="post" action="index.php?pid=intranet_reservations" class="inline" onsubmit="return confirm(\'Willst Du die Reservierung wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="id" value="' . $row['id'] . '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-fw fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
    }

    echo '</div>';

    echo '<div class="ui-card-body">';
    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<div class="col-span-12 sm:col-span-9 md:col-span-10">';
    echo nl2br(LibString::protectXSS((string) $row['beschreibung']));
    echo '</div>';

    echo '<div class="hidden sm:block col-span-12 sm:col-span-3 md:col-span-2">';
    echo LibPerson::getSignature(LibValue::id($row['person']));
    echo '</div>';

    echo '</div>';
    echo '</div>';
    echo '</div>';
}

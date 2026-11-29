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
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


$lastInsertId = '';

if (isset($_POST['category']) && isset($_POST['betroffenesmitglied']) && isset($_POST['text']) && trim(LibValue::string($_POST['text'])) != '') {
    $affectedMember = null;

    if (is_numeric($_POST['betroffenesmitglied']) && $_POST['betroffenesmitglied'] > 0) {
        $affectedMember = $_POST['betroffenesmitglied'];
    }

    $stmt = LibDb::prepare('INSERT INTO mod_news_news (kategorieid, eingabedatum, text, betroffenesmitglied, autor) VALUES (:kategorieid, NOW(), :text, :betroffenesmitglied, :autor)');
    $stmt->bindValue(':kategorieid', $_POST['category'], PDO::PARAM_INT);
    $stmt->bindValue(':text', trim(LibValue::string($_POST['text'])));
    $stmt->bindValue(':betroffenesmitglied', $affectedMember, PDO::PARAM_INT);
    $stmt->bindValue(':autor', LibAuth::getId(), PDO::PARAM_INT);
    $stmt->execute();

    $lastInsertId = LibDb::lastInsertId();
    LibPerson::setIntranetActivity(LibAuth::getId(), 2, 0);

    LibMessages::addNotification('Der Beitrag wurde gespeichert.');
}

if (isset($_POST['action']) && $_POST['action'] == 'delete' && isset($_POST['id']) && $_POST['id'] != '') {
    $stmt = LibDb::prepare('SELECT *, DATEDIFF(NOW(), eingabedatum) AS datediff FROM mod_news_news WHERE id=:id');
    $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
    $stmt->execute();
    $newsRows = $stmt->fetch(PDO::FETCH_ASSOC);

    //can the news be deleted?
    if ((in_array('internetwart', LibAuth::getOffices()) || in_array('datenpflegewart', LibAuth::getOffices()))
        || (is_array($newsRows) && $newsRows['autor'] == LibAuth::getId() && $newsRows['datediff'] < 7)) {

        $stmt = LibDb::prepare('DELETE FROM mod_news_news WHERE id = :id');
        $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
        $stmt->execute();

        LibMessages::addNotification('Der Beitrag wurde gelöscht.');
    }
}


/*
* output
*/

echo '<h1>Neuigkeiten im ' .LibTime::getSemesterString(LibValue::text(LibRequest::getSemester())). '</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();


echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 md:col-span-6 max-md:empty:hidden">';

$stmt = LibDb::prepare("SELECT DATE_FORMAT(eingabedatum,'%Y-%m-01') AS eingabedatum FROM mod_news_news WHERE eingabedatum IS NOT NULL GROUP BY eingabedatum ORDER BY eingabedatum DESC");
$stmt->execute();

$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = $row['eingabedatum'];
}

echo LibTime::getSemesterMenu(LibTime::getSemestersFromDates($data), LibValue::text(LibRequest::getSemester()));

echo '</div>';
echo '<div class="col-span-12 md:col-span-6">';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<div class="flex flex-wrap justify-start gap-2">';
echo '<a href="index.php?pid=intranet_news_write" class="ui-btn ui-btn-outline-secondary"><i class="fa fa-plus" aria-hidden="true"></i> Einen Beitrag hinzufügen</a>';
echo '</div>';
echo '</div>';
echo '</div>';

echo '</div>';
echo '</div>';


$period = LibTime::getPeriod(LibValue::text(LibRequest::getSemester()));

$stmt = LibDb::prepare('SELECT mod_news_news.eingabedatum, mod_news_news.id, mod_news_kategorie.bezeichnung, mod_news_news.text, mod_news_news.betroffenesmitglied, mod_news_news.autor, DATEDIFF(NOW(), mod_news_news.eingabedatum) AS datediff FROM mod_news_news LEFT JOIN mod_news_kategorie ON mod_news_news.kategorieid = mod_news_kategorie.id WHERE DATEDIFF(mod_news_news.eingabedatum, :semesterstart) >= 0 AND DATEDIFF(mod_news_news.eingabedatum, :semesterende) <= 0 ORDER BY eingabedatum DESC');
$stmt->bindValue(':semesterstart', $period[0]);
$stmt->bindValue(':semesterende', $period[1]);
$stmt->execute();

$lastSetMonth = '';

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    //month name
    $inputDate = (string) $row['eingabedatum'];

    // Each month is a section of its own
    if ($lastSetMonth != substr($inputDate, 0, 7)) {
        if ($lastSetMonth != '') {
            echo '</section>';
        }

        echo '<section class="flex flex-col gap-4">';
        echo '<h2>' .LibTime::getMonth(LibTime::formatMonthString($inputDate)). ' ' .substr($inputDate, 0, 4). '</h2>';
        $lastSetMonth = substr($inputDate, 0, 7);
    }

    echo '<div id="' .$row['id']. '" class="ui-card' .LibString::getLastInsertId($lastInsertId, LibValue::id($row['id'])). '">';
    echo '<div class="ui-card-header">';
    echo '<h3 class="ui-card-title inline">';
    echo LibTime::formatDateString(LibValue::text($row['eingabedatum']));
    echo ' ';
    echo LibString::protectXSS($row['bezeichnung']);
    echo '</h3>';

    if ((in_array('internetwart', LibAuth::getOffices()) || in_array('datenpflegewart', LibAuth::getOffices()))
            || ($row['autor'] == LibAuth::getId() && $row['datediff'] < 7)) {
        echo ' <form method="post" action="index.php?pid=intranet_news" class="inline" onsubmit="return confirm(\'Willst Du den Beitrag wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="semester" value="' .LibRequest::getSemester(). '" />';
        echo '<input type="hidden" name="id" value="' .$row['id']. '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-fw fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
    }

    echo '</div>';

    echo '<div class="ui-card-body">';
    echo '<div class="grid grid-cols-12 gap-x-6">';

    echo '<div class="col-span-12 sm:col-span-9 md:col-span-10">';
    echo nl2br(LibString::protectXSS((string) $row['text']));
    echo '</div>';

    if (($row['autor'] != '' && $row['autor'] > 0) || ($row['betroffenesmitglied'] != '' && $row['betroffenesmitglied'] > 0)) {
        echo '<div class="hidden sm:flex sm:flex-col gap-4 col-span-12 sm:col-span-3 md:col-span-2">';

        if ($row['autor'] != '' && $row['autor'] > 0) {
            echo LibPerson::getSignature(LibValue::id($row['autor']));
        }

        if ($row['betroffenesmitglied'] != '' && $row['betroffenesmitglied'] > 0) {
            echo LibPerson::getSignature(LibValue::id($row['betroffenesmitglied']));
        }

        echo '</div>';
    }

    echo '</div>';
    echo '</div>';
    echo '</div>';
}

if ($lastSetMonth != '') {
    echo '</section>';
}

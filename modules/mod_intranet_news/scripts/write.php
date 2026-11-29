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
use vcms\LibForm;
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

echo '<h1>Neuer Nachrichtenbeitrag</h1>';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_news" method="post">';
echo '<fieldset>';

LibForm::printTextarea('text', 'Nachricht', '');

echo '<div class="grid grid-cols-12 gap-x-6">';
echo '<label for="category" class="ui-col-form-label col-span-12 sm:col-span-3">Kategorie</label>';
echo '<div class="col-span-12 sm:col-span-9"><select id="category" name="category" class="ui-form-select">';

$stmt = LibDb::prepare('SELECT id, bezeichnung FROM mod_news_kategorie ORDER BY bezeichnung');
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<option value="' . $row['id'] . '">' . LibString::protectXSS($row['bezeichnung']) . '</option>';
}

echo '</select></div>';
echo '</div>';

LibForm::printMembersDropDownBox('betroffenesmitglied', 'Betroffenes Mitglied', '');
LibForm::printSubmitButton('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Beitrag speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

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

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

$numberOfLoginErrorsThreshold = 14;
$numberOfLoginErrorDaysThreshold = 14;

if (in_array('internetwart', LibAuth::getOffices()) || in_array('datenpflegewart', LibAuth::getOffices())) {
    $stmt = LibDb::prepare('SELECT COUNT(mitglied) AS errors FROM sys_log_intranet WHERE aktion = 2 AND DATEDIFF(NOW(), datum) < :days GROUP BY mitglied HAVING errors >= :errors');
    $stmt->bindValue(':days', $numberOfLoginErrorDaysThreshold, PDO::PARAM_INT);
    $stmt->bindValue(':errors', $numberOfLoginErrorsThreshold, PDO::PARAM_INT);
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'errors');

    if ($count > 0) {
        $text = 'Personen mit erfolglosen Intranet-Anmeldungen in den letzten ' . $numberOfLoginErrorDaysThreshold . ' Tagen: ';

        $stmt = LibDb::prepare('SELECT COUNT(mitglied) AS errors, mitglied FROM sys_log_intranet WHERE aktion = 2 AND DATEDIFF(NOW(), datum) < :days GROUP BY mitglied HAVING errors >= :errors ORDER BY errors DESC');
        $stmt->bindValue(':days', $numberOfLoginErrorDaysThreshold, PDO::PARAM_INT);
        $stmt->bindValue(':errors', $numberOfLoginErrorsThreshold, PDO::PARAM_INT);
        $stmt->execute();

        $members = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $id = (int) $row['mitglied'];

            $members[]
                = '<span class="ui-badge">' . ((int) $row['errors']) . '</span> '
                . '<a href="index.php?pid=intranet_person&amp;id=' . $id . '">'
                . LibString::protectXSS(LibPerson::getNameString($id, 4)) . '</a>';
        }

        // The member links make this message markup, so it cannot go through
        // errorTexts, which escapes its entries. Every dynamic part above is
        // escaped or cast to an integer instead.
        echo LibMessages::getErrorBoxHtml(LibString::protectXSS($text) . implode(', ', $members));
    }
}

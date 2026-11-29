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
use vcms\LibPerson;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

class LibSemesterTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return '';
    }

    public function isFullWidth(): bool
    {
        return true;
    }
}

/** @param array<mixed> $period */
function addSemesterTimelineEvent(\vcms\timeline\LibTimelineEventSet $timeline, array $period): void
{
    $stmt = LibDb::prepare('SELECT semester, senior, consenior, fuchsmajor, fuchsmajor2, scriptor, quaestor, jubelsenior, ahv_senior, ahv_consenior, ahv_keilbeauftragter, ahv_scriptor, ahv_quaestor, ahv_beisitzer1, ahv_beisitzer2, hv_vorsitzender, hv_kassierer, hv_beisitzer1, hv_beisitzer2, archivar, ausflugswart, bierwart, bootshauswart, couleurartikelwart, datenpflegewart, fechtwart, fotowart, hauswart, huettenwart, internetwart, kuehlschrankwart, musikwart, redaktionswart, technikwart, thekenwart, sportwart, stammtischwart, wichswart, wirtschaftskassenwart, ferienordner, dachverbandsberichterstatter, vop, vovp, vopxx, vopxxx, vopxxxx FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', LibRequest::getSemester());
    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // A semester without a record has no offices to show
    if (!is_array($row)) {
        return;
    }

    $title = LibTime::getSemesterString(LibValue::text($row['semester']));
    $url = 'index.php?pid=semesterprogramm&amp;semester=' . $row['semester'];
    $description = '';

    /**
     * Semester cover
     */
    $cover = LibTime::getSemesterCoverString(LibValue::text($row['semester']));

    if ($cover != '') {
        $description .= '<div class="grid grid-cols-12 gap-x-6">';
        $description .= '<div class="col-span-12 sm:col-start-3 md:col-start-4 sm:col-span-8 md:col-span-6">';
        $description .= $cover;
        $description .= '</div>';
        $description .= '</div>';
    }

    /**
     * Board. Below sm the cells are stacked, so that empty cells and the spacer columns are hidden
     * there, otherwise each of them would add a gap.
     */
    $description .= '<div class="grid grid-cols-12 gap-6">';
    $description .= '<div class="hidden sm:block col-span-12 sm:col-span-1"></div>';
    $description .= '<div class="col-span-12 sm:col-span-2 max-sm:empty:hidden">';

    if ($row['senior']) {
        $description .= '<div class="grid grid-cols-12 gap-x-6 gap-y-4 sm:flex sm:flex-col">';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['senior'] . '">';
        $description .= LibPerson::getSignature(LibValue::id($row['senior']));
        $description .= '</a>';

        $description .= '</div>';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<p>';
        $description .= 'Senior<br/>';
        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['senior'] . '">';
        $description .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['senior']), 0));
        $description .= '</a>';
        $description .= '</p>';

        $description .= '</div>';
        $description .= '</div>';
    }

    $description .= '</div>';
    $description .= '<div class="col-span-12 sm:col-span-2 max-sm:empty:hidden">';

    if ($row['consenior']) {
        $description .= '<div class="grid grid-cols-12 gap-x-6 gap-y-4 sm:flex sm:flex-col">';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['consenior'] . '">';
        $description .= LibPerson::getSignature(LibValue::id($row['consenior']));
        $description .= '</a>';

        $description .= '</div>';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<p>';
        $description .= 'Consenior<br/>';
        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['consenior'] . '">';
        $description .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['consenior']), 0));
        $description .= '</a>';
        $description .= '</p>';

        $description .= '</div>';
        $description .= '</div>';
    }

    $description .= '</div>';
    $description .= '<div class="col-span-12 sm:col-span-2 max-sm:empty:hidden">';

    if ($row['fuchsmajor']) {
        $description .= '<div class="grid grid-cols-12 gap-x-6 gap-y-4 sm:flex sm:flex-col">';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['fuchsmajor'] . '">';
        $description .= LibPerson::getSignature(LibValue::id($row['fuchsmajor']));
        $description .= '</a>';

        $description .= '</div>';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<p>';
        $description .= 'Fuchsmajor<br/>';
        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['fuchsmajor'] . '">';
        $description .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['fuchsmajor']), 0));
        $description .= '</a>';
        $description .= '</p>';

        $description .= '</div>';
        $description .= '</div>';
    }

    $description .= '</div>';
    $description .= '<div class="col-span-12 sm:col-span-2 max-sm:empty:hidden">';

    if ($row['scriptor']) {
        $description .= '<div class="grid grid-cols-12 gap-x-6 gap-y-4 sm:flex sm:flex-col">';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['scriptor'] . '">';
        $description .= LibPerson::getSignature(LibValue::id($row['scriptor']));
        $description .= '</a>';

        $description .= '</div>';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<p>';
        $description .= 'Scriptor<br/>';
        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['scriptor'] . '">';
        $description .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['scriptor']), 0));
        $description .= '</a>';
        $description .= '</p>';

        $description .= '</div>';
        $description .= '</div>';
    }

    $description .= '</div>';
    $description .= '<div class="col-span-12 sm:col-span-2 max-sm:empty:hidden">';

    if ($row['quaestor']) {
        $description .= '<div class="grid grid-cols-12 gap-x-6 gap-y-4 sm:flex sm:flex-col">';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['quaestor'] . '">';
        $description .= LibPerson::getSignature(LibValue::id($row['quaestor']));
        $description .= '</a>';

        $description .= '</div>';
        $description .= '<div class="col-span-6 sm:col-span-12">';

        $description .= '<p>';
        $description .= 'Quaestor<br/>';
        $description .= '<a href="index.php?pid=intranet_person&amp;id=' . $row['quaestor'] . '">';
        $description .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['quaestor']), 0));
        $description .= '</a>';
        $description .= '</p>';

        $description .= '</div>';
        $description .= '</div>';
    }

    $description .= '</div>';
    $description .= '<div class="hidden sm:block col-span-12 sm:col-span-1"></div>';
    $description .= '</div>';

    /*
    * Offices
    */

    $description .= '<div class="grid grid-cols-12 gap-6">';
    $description .= '<div class="col-span-12 md:col-span-6 flex flex-col gap-6">';

    $description .= getOffice('Jubelsenior', LibValue::id($row['jubelsenior']));
    $description .= getOffice('Fuchsmajor 2', LibValue::id($row['fuchsmajor2']));

    /**
     * Receptions
     */
    $stmt2 = LibDb::prepare('SELECT id FROM base_person WHERE semester_reception=:semester');
    $stmt2->bindValue(':semester', $row['semester']);

    $description .= getAssociationGroup($stmt2, 'Receptionen');

    /**
     * Promotions
     */
    $stmt2 = LibDb::prepare('SELECT id FROM base_person WHERE semester_promotion = :semester');
    $stmt2->bindValue(':semester', $row['semester']);

    $description .= getAssociationGroup($stmt2, 'Promotionen');

    /**
     * Philistriations
     */
    $stmt2 = LibDb::prepare('SELECT id FROM base_person WHERE semester_philistrierung = :semester');
    $stmt2->bindValue(':semester', $row['semester']);

    $description .= getAssociationGroup($stmt2, 'Philistrierungen');

    /**
     * Admissions
     */
    $stmt2 = LibDb::prepare('SELECT id FROM base_person WHERE semester_aufnahme = :semester');
    $stmt2->bindValue(':semester', $row['semester']);

    $description .= getAssociationGroup($stmt2, 'Aufnahmen');

    /**
     * Mergers
     */
    $stmt2 = LibDb::prepare('SELECT id FROM base_person WHERE semester_fusion = :semester');
    $stmt2->bindValue(':semester', $row['semester']);

    $description .= getAssociationGroup($stmt2, 'Fusionierte');

    /**
     * Other offices
     */
    $description .= getOffice('VOP', LibValue::id($row['vop']));
    $description .= getOffice('VOVP', LibValue::id($row['vovp']));
    $description .= getOffice('VOPxx', LibValue::id($row['vopxx']));
    $description .= getOffice('VOPxxx', LibValue::id($row['vopxxx']));
    $description .= getOffice('VOPxxxx', LibValue::id($row['vopxxxx']));

    $description .= getOffice('Senior Altherrenvorstand', LibValue::id($row['ahv_senior']));
    $description .= getOffice('Consenior Altherrenvorstand', LibValue::id($row['ahv_consenior']));
    $description .= getOffice('Keilbeauftragter', LibValue::id($row['ahv_keilbeauftragter']));
    $description .= getOffice('Scriptor Altherrenvorstand', LibValue::id($row['ahv_scriptor']));
    $description .= getOffice('Quaestor Altherrenvorstand', LibValue::id($row['ahv_quaestor']));
    $description .= getOffice('Beisitzer 1 Altherrenvorstand', LibValue::id($row['ahv_beisitzer1']));
    $description .= getOffice('Beisitzer 2 Altherrenvorstand', LibValue::id($row['ahv_beisitzer2']));

    $description .= getOffice('Vorsitzender Hausverein', LibValue::id($row['hv_vorsitzender']));
    $description .= getOffice('Kassierer Hausverein', LibValue::id($row['hv_kassierer']));
    $description .= getOffice('Beisitzender 1 Hausverein', LibValue::id($row['hv_beisitzer1']));
    $description .= getOffice('Beisitzender 2 Hausverein', LibValue::id($row['hv_beisitzer2']));

    $description .= '</div>';
    $description .= '<div class="col-span-12 md:col-span-6 flex flex-col gap-6">';

    $description .= getOffice('Ausflugswart', LibValue::id($row['ausflugswart']));
    $description .= getOffice('Bierwart', LibValue::id($row['bierwart']));
    $description .= getOffice('Bootshauswart', LibValue::id($row['bootshauswart']));
    $description .= getOffice('Couleurartikelwart', LibValue::id($row['couleurartikelwart']));
    $description .= getOffice('Datenpflegewart', LibValue::id($row['datenpflegewart']));
    $description .= getOffice('Fechtwart', LibValue::id($row['fechtwart']));
    $description .= getOffice('Fotowart', LibValue::id($row['fotowart']));
    $description .= getOffice('Hauswart', LibValue::id($row['hauswart']));
    $description .= getOffice('Hüttenwart', LibValue::id($row['huettenwart']));
    $description .= getOffice('Internetwart', LibValue::id($row['internetwart']));
    $description .= getOffice('Kühlschrankwart', LibValue::id($row['kuehlschrankwart']));
    $description .= getOffice('Musikwart', LibValue::id($row['musikwart']));
    $description .= getOffice('Redaktionswart', LibValue::id($row['redaktionswart']));
    $description .= getOffice('Sportwart', LibValue::id($row['sportwart']));
    $description .= getOffice('Stammtischwart', LibValue::id($row['stammtischwart']));
    $description .= getOffice('Technikwart', LibValue::id($row['technikwart']));
    $description .= getOffice('Thekenwart', LibValue::id($row['thekenwart']));
    $description .= getOffice('Wichswart', LibValue::id($row['wichswart']));
    $description .= getOffice('Wirtschaftskassenwart', LibValue::id($row['wirtschaftskassenwart']));

    $description .= getOffice('Archivar', LibValue::id($row['archivar']));
    $description .= getOffice('Dachverbandsberichterstatter', LibValue::id($row['dachverbandsberichterstatter']));
    $description .= getOffice('Ferienordner', LibValue::id($row['ferienordner']));

    $description .= '</div>';
    $description .= '</div>';

    $event = new LibSemesterTimelineEvent();

    $event->setTitle($title);
    $event->setDatetime(LibValue::text($period[0]));
    $event->setDescription($description);
    $event->setUrl($url);

    $timeline->addEvent($event);
}

function getAssociationGroup(\PDOStatement $stmt, ?string $title): string
{
    $names = [];

    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $names[] = '<a href="index.php?pid=intranet_person&amp;id=' . $row['id'] . '">' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['id']), 0)) . '</a>';
    }

    $result = '';

    if (count($names) > 0) {
        $result .= '<p>';
        $result .= $title . '<br/>';
        $result .= implode(', ', $names);
        $result .= '</p>';
    }

    return $result;
}

function getOffice(?string $office, int|string|null $id): string
{
    $result = '';

    if ($id != '') {
        $result .= '<p>';
        $result .= $office . '<br/>';
        $result .= '<a href="index.php?pid=intranet_person&amp;id=' . (int) $id . '">' . LibString::protectXSS(LibPerson::getNameString($id, 0)) . '</a>';
        $result .= '</p>';
    }

    return $result;
}

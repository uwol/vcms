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

namespace vcms;

use PDO;

class LibPerson
{
    // Columns of base_person that the member lists read, see printPersons() in base_intranet_personen
    public const LIST_COLUMNS = 'id, anrede, titel, rang, vorname, praefix, name, suffix, status, beruf, ort1, tod_datum, datum_geburtstag, gruppe, leibmitglied';

    public static function getNameString(int|string|null $id, int|string|null $mode): string
    {
        $stmt = LibDb::prepare('SELECT anrede, titel, rang, vorname, praefix, name, suffix FROM base_person WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $person = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($person)) {
            return '';
        }

        $name = self::formatNameString(LibValue::text($person['anrede']), LibValue::text($person['titel']), LibValue::text($person['rang']), LibValue::text($person['vorname']), LibValue::text($person['praefix']), LibValue::text($person['name']), LibValue::text($person['suffix']), $mode);

        return $name;
    }

    public static function formatNameString(?string $salutation, ?string $title, ?string $rank, ?string $firstName, ?string $prefix, ?string $name, ?string $suffix, int|string|null $mode = 0): string
    {
        $salutation = (string) $salutation;
        $title = (string) $title;
        $rank = (string) $rank;
        $firstName = (string) $firstName;
        $prefix = (string) $prefix;
        $name = (string) $name;
        $suffix = (string) $suffix;

        $string = '';

        if ($suffix != '') {
            $suffix = ' ' . $suffix;
        } else {
            $suffix = '';
        }

        if ($mode == 0) { // Full name without Mr: Dr. Heinz van Husen LLM
            $string .= $title . ' ' . $firstName . ' ' . $prefix . ' ' . $name . $suffix;
        } elseif ($mode == 1) { // Reversed: van Husen LLM, Dr. Heinz
            $string .= $prefix . ' ' . $name . $suffix . ', ' . $title . ' ' . $firstName;
        } elseif ($mode == 2) { // Full salutation: Herr Dr. Professor Heinz van Husen LLM
            $string .= $salutation . ' ' . $title . ' ' . $rank . ' ' . $firstName . ' ' . $prefix . ' ' . $name . $suffix;
        } elseif ($mode == 3) { // First name: Heinz
            $string .= $firstName;
        } elseif ($mode == 4) { // Titled name, but only with the first of the given first names
            $firstNames = explode(' ', $firstName);
            $firstFirstName = $firstNames[0];
            $string .= $title . ' ' . $firstFirstName . ' ' . $prefix . ' ' . $name . $suffix;
        } elseif ($mode == 5) { // Name without Mr and title: Heinz van Husen LLM
            $string .= $firstName . ' ' . $prefix . ' ' . $name . $suffix;
        } elseif ($mode == 6) { // Full salutation without Mr: Dr. Professor Heinz van Husen LLM
            $string .= $title . ' ' . $rank . ' ' . $firstName . ' ' . $prefix . ' ' . $name . $suffix;
        } elseif ($mode == 7) { // Reversed without title: van Husen LLM, Heinz
            $string .= $prefix . ' ' . $name . $suffix . ', ' . $firstName;
        } elseif ($mode == 8) { // Abbreviated: M. Meyer
            $string .= mb_substr($firstName, 0, 1) . '. ' . $name;
        }

        $string = str_replace('  ', ' ', str_replace('  ', ' ', trim($string)));

        return $string;
    }

    public static function getIntranetActivity(int|string|null $id): int|float
    {
        $period = 14; // Days
        $limit = 1; // Points per day that count as 100% activity

        $stmt = LibDb::prepare('SELECT SUM(punkte) AS points FROM sys_log_intranet WHERE mitglied = :mitglied AND DATE_SUB(CURDATE(),INTERVAL :interval DAY) <= datum');
        $stmt->bindValue(':mitglied', $id, PDO::PARAM_INT);
        $stmt->bindValue(':interval', $period, PDO::PARAM_INT);
        $stmt->execute();
        $points = LibDb::fetchValue($stmt, 'points');

        $average = LibValue::number($points) / $period;

        $activity = min($average / $limit, 1);
        return $activity;
    }

    public static function getIntranetActivityBox(int|string|null $id): string
    {
        $stmt = LibDb::prepare('SELECT gruppe FROM base_person WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $group = LibDb::fetchValue($stmt, 'gruppe');

        $html = '<div class="person-activity-box">';

        if ($group != 'T' && $group != 'V') {
            // Widths in steps of 5 percent, as classes instead of style attributes
            $barWidthActivity = (int) (ceil(self::getIntranetActivity($id) * 20) * 5);
            $barWidthInactivity = 100 - $barWidthActivity;

            if ($barWidthActivity > 0) {
                $html .= '<span class="person-activity-bar person-activity-bar-active ' . LibString::getWidthClass($barWidthActivity) . '"></span>';
            }

            if ($barWidthInactivity > 0) {
                $html .= '<span class="person-activity-bar person-activity-bar-inactive ' . LibString::getWidthClass($barWidthInactivity) . '"></span>';
            }
        } else {
            // Required for the correct height of the cell in a grid row
            $html .= '<span class="person-activity-bar"></span>';
        }

        $html .= '</div>';

        return $html;
    }

    public static function getSignature(int|string|null $id): string
    {
        $html = '<div class="person-signature-box block mx-auto">';

        $html .= '<div class="img-box">';
        $html .= self::getImage($id);
        $html .= '</div>';

        $html .= self::getIntranetActivityBox($id);
        $html .= '</div>';

        return $html;
    }

    public static function getImage(int|string|null $id, ?string $size = 'md'): string
    {
        $id = (int) $id;

        $html = '<a href="index.php?pid=intranet_person&amp;id=' . $id . '" class="person-profile-link">';
        $class = '';

        switch ($size) {
            case 'xs':
                $class = 'person-img-xs';
                break;
            case 'lg':
                $class = 'person-img-lg';
                break;
            default:
                $class = 'person-img-md';
                break;
        }

        /*
        * No h-auto here: utilities win over the components, so it would override the fixed
        * height of person-img-xs. Images keep their aspect ratio without it anyway.
        */
        if (self::hasImageFile($id)) {
            $html .= '<img loading="lazy" decoding="async" src="api.php?iid=base_intranet_personenbild&amp;id=' . $id . '" class="max-w-full hvr-glow ' . $class . '" alt=""/>';
        } else {
            $html .= '<div class="max-w-full hvr-glow person-img-dummy ' . $class . '"></div>';
        }

        $html .= '</a>';

        return $html;
    }

    public static function hasImageFile(int|string|null $id): bool
    {
        return LibString::isDigits($id) && is_file(self::getImageFilePath($id));
    }

    public static function getImageFilePath(int|string|null $id): string
    {
        return LibFilesystem::getAbsolutePath('custom/intranet/mitgliederfotos/' . $id . '.jpg');
    }

    public static function setIntranetActivity(int|string|null $id, int|string|null $points, int|bool|null $enablelimit): void
    {
        if ($enablelimit) {
            $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_log_intranet WHERE mitglied=:mitglied AND DATE_SUB(CURDATE(),INTERVAL 0 DAY) <= datum');
            $stmt->bindValue(':mitglied', $id, PDO::PARAM_INT);
            $stmt->execute();
            $count = LibDb::fetchValue($stmt, 'number');

            if ($count < 2) {
                $stmt = LibDb::prepare('INSERT INTO sys_log_intranet (mitglied, datum, punkte) VALUES (:mitglied, NOW(), :punkte)');
                $stmt->bindValue(':mitglied', $id, PDO::PARAM_INT);
                $stmt->bindValue(':punkte', $points, PDO::PARAM_INT);
                $stmt->execute();
            }
        } else {
            $stmt = LibDb::prepare('INSERT INTO sys_log_intranet (mitglied, datum, punkte) VALUES (:mitglied, NOW(), :punkte)');
            $stmt->bindValue(':mitglied', $id, PDO::PARAM_INT);
            $stmt->bindValue(':punkte', $points, PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    public static function getChargenString(int|string|null $id): string
    {
        /*
        * Offices in the current semester
        */
        $stmt = LibDb::prepare('
			SELECT senior, consenior, fuchsmajor, fuchsmajor2, scriptor, quaestor, jubelsenior,
				ahv_senior, ahv_consenior, ahv_keilbeauftragter, ahv_scriptor, ahv_quaestor, hv_vorsitzender, hv_kassierer,
				archivar, redaktionswart, vop, vovp, vopxx, vopxxx, vopxxxx
			FROM base_semester
			WHERE ((base_semester.senior = :senior AND sen_dech = 0)
			OR (base_semester.jubelsenior = :jubelsenior AND jubelsen_dech = 0)
			OR (base_semester.consenior = :consenior AND con_dech = 0)
			OR (base_semester.fuchsmajor = :fuchsmajor AND fm_dech = 0)
			OR (base_semester.fuchsmajor2 = :fuchsmajor2 AND fm2_dech = 0)
			OR (base_semester.scriptor = :scriptor AND scr_dech = 0)
			OR (base_semester.quaestor = :quaestor AND quaes_dech = 0)
			OR base_semester.ahv_senior = :ahv_senior
			OR base_semester.ahv_consenior = :ahv_consenior
			OR base_semester.ahv_keilbeauftragter = :ahv_keilbeauftragter
			OR base_semester.ahv_scriptor = :ahv_scriptor
			OR base_semester.ahv_quaestor = :ahv_quaestor
			OR base_semester.hv_vorsitzender = :hv_vorsitzender
			OR base_semester.hv_kassierer = :hv_kassierer
			OR base_semester.archivar = :archivar
			OR base_semester.redaktionswart = :redaktionswart
			OR base_semester.vop = :vop
			OR base_semester.vovp = :vovp
			OR base_semester.vopxx = :vopxx
			OR base_semester.vopxxx = :vopxxx
			OR base_semester.vopxxxx = :vopxxxx)
			AND semester = :semester');
        $stmt->bindValue(':senior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':jubelsenior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':consenior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':fuchsmajor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':fuchsmajor2', $id, PDO::PARAM_INT);
        $stmt->bindValue(':scriptor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':quaestor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_senior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_consenior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_keilbeauftragter', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_scriptor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_quaestor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':hv_vorsitzender', $id, PDO::PARAM_INT);
        $stmt->bindValue(':hv_kassierer', $id, PDO::PARAM_INT);
        $stmt->bindValue(':archivar', $id, PDO::PARAM_INT);
        $stmt->bindValue(':redaktionswart', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vop', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vovp', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vopxx', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vopxxx', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vopxxxx', $id, PDO::PARAM_INT);
        $stmt->bindValue(':semester', LibTime::getSemesterName());
        $stmt->execute();

        $currentChargen = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['senior'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenSenior;
            }
            if ($row['jubelsenior'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenJubelSenior;
            }
            if ($row['consenior'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenConsenior;
            }
            if ($row['fuchsmajor'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenFuchsmajor;
            }
            if ($row['fuchsmajor2'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenFuchsmajor2;
            }
            if ($row['scriptor'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenScriptor;
            }
            if ($row['quaestor'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenQuaestor;
            }
            if ($row['ahv_senior'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenAHVSenior;
            }
            if ($row['ahv_consenior'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenAHVConsenior;
            }
            if ($row['ahv_keilbeauftragter'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenAHVKeilbeauftragter;
            }
            if ($row['ahv_scriptor'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenAHVScriptor;
            }
            if ($row['ahv_quaestor'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenAHVQuaestor;
            }
            if ($row['hv_vorsitzender'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenHVVorsitzender;
            }
            if ($row['hv_kassierer'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenHVKassierer;
            }
            if ($row['archivar'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenArchivar;
            }
            if ($row['redaktionswart'] == $id) {
                $currentChargen[] = LibSystemConfig::get()->chargenRedaktionswart;
            }
            if ($row['vop'] == $id) {
                if (isset(LibSystemConfig::get()->chargenVOP)) {
                    $currentChargen[] = LibSystemConfig::get()->chargenVOP;
                }
            }
            if ($row['vovp'] == $id) {
                if (isset(LibSystemConfig::get()->chargenVOVP)) {
                    $currentChargen[] = LibSystemConfig::get()->chargenVOVP;
                }
            }
            if ($row['vopxx'] == $id) {
                if (isset(LibSystemConfig::get()->chargenVOPxx)) {
                    $currentChargen[] = LibSystemConfig::get()->chargenVOPxx;
                }
            }
            if ($row['vopxxx'] == $id) {
                if (isset(LibSystemConfig::get()->chargenVOPxxx)) {
                    $currentChargen[] = LibSystemConfig::get()->chargenVOPxxx;
                }
            }
            if ($row['vopxxxx'] == $id) {
                if (isset(LibSystemConfig::get()->chargenVOPxxxx)) {
                    $currentChargen[] = LibSystemConfig::get()->chargenVOPxxxx;
                }
            }
        }

        $newCurrentChargen = [];

        foreach ($currentChargen as $value) {
            if ($value) {
                array_push($newCurrentChargen, $value);
            }
        }

        $current = implode(', ', $newCurrentChargen);

        /*
        * Offices of past semesters
        */
        $stmt = LibDb::prepare('
			SELECT senior, consenior, fuchsmajor, fuchsmajor2, scriptor, quaestor, jubelsenior,
				ahv_senior, ahv_consenior, ahv_keilbeauftragter, ahv_scriptor, ahv_quaestor, hv_vorsitzender, hv_kassierer,
				archivar, redaktionswart, vop, vovp, vopxx, vopxxx, vopxxxx
			FROM base_semester
			WHERE semester != :semester
			AND (
				(base_semester.senior = :senior AND sen_dech = 1)
				OR (base_semester.jubelsenior = :jubelsenior AND jubelsen_dech = 1)
				OR (base_semester.consenior = :consenior AND con_dech = 1)
				OR (base_semester.fuchsmajor = :fuchsmajor AND fm_dech = 1)
				OR (base_semester.fuchsmajor2 = :fuchsmajor2 AND fm2_dech = 1)
				OR (base_semester.scriptor = :scriptor AND scr_dech = 1)
				OR (base_semester.quaestor = :quaestor AND quaes_dech = 1)
				OR base_semester.ahv_senior = :ahv_senior
				OR base_semester.ahv_consenior = :ahv_consenior
				OR base_semester.ahv_keilbeauftragter = :ahv_keilbeauftragter
				OR base_semester.ahv_scriptor = :ahv_scriptor
				OR base_semester.ahv_quaestor = :ahv_quaestor
				OR base_semester.hv_vorsitzender = :hv_vorsitzender
				OR base_semester.hv_kassierer = :hv_kassierer
				OR base_semester.archivar = :archivar
				OR base_semester.redaktionswart = :redaktionswart
				OR base_semester.vop = :vop
				OR base_semester.vovp = :vovp
				OR base_semester.vopxx = :vopxx
				OR base_semester.vopxxx = :vopxxx
				OR base_semester.vopxxxx = :vopxxxx
			)
			ORDER BY SUBSTRING(semester,3)');
        $stmt->bindValue(':senior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':jubelsenior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':consenior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':fuchsmajor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':fuchsmajor2', $id, PDO::PARAM_INT);
        $stmt->bindValue(':scriptor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':quaestor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_senior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_consenior', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_keilbeauftragter', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_scriptor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':ahv_quaestor', $id, PDO::PARAM_INT);
        $stmt->bindValue(':hv_vorsitzender', $id, PDO::PARAM_INT);
        $stmt->bindValue(':hv_kassierer', $id, PDO::PARAM_INT);
        $stmt->bindValue(':archivar', $id, PDO::PARAM_INT);
        $stmt->bindValue(':redaktionswart', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vop', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vovp', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vopxx', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vopxxx', $id, PDO::PARAM_INT);
        $stmt->bindValue(':vopxxxx', $id, PDO::PARAM_INT);
        $stmt->bindValue(':semester', LibTime::getSemesterName());
        $stmt->execute();

        $chargen = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['senior'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenSenior;
            }
            if ($row['jubelsenior'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenJubelSenior;
            }
            if ($row['consenior'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenConsenior;
            }
            if ($row['fuchsmajor'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenFuchsmajor;
            }
            if ($row['fuchsmajor2'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenFuchsmajor2;
            }
            if ($row['scriptor'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenScriptor;
            }
            if ($row['quaestor'] == $id) {
                $chargen[] = LibSystemConfig::get()->chargenQuaestor;
            }
            if ($row['ahv_senior'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenAHVSenior, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenAHVSenior, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenAHVSenior;
                }
            }
            if ($row['ahv_consenior'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenAHVConsenior, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenAHVConsenior, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenAHVConsenior;
                }
            }
            if ($row['ahv_keilbeauftragter'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenAHVKeilbeauftragter, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenAHVKeilbeauftragter, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenAHVKeilbeauftragter;
                }
            }
            if ($row['ahv_scriptor'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenAHVScriptor, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenAHVScriptor, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenAHVScriptor;
                }
            }
            if ($row['ahv_quaestor'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenAHVQuaestor, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenAHVQuaestor, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenAHVQuaestor;
                }
            }
            if ($row['hv_vorsitzender'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenHVVorsitzender, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenHVVorsitzender, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenHVVorsitzender;
                }
            }
            if ($row['hv_kassierer'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenHVKassierer, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenHVKassierer, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenHVKassierer;
                }
            }
            if ($row['archivar'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenArchivar, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenArchivar, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenArchivar;
                }
            }
            if ($row['redaktionswart'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenRedaktionswart, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenRedaktionswart, $currentChargen)) {
                    $chargen[] = LibSystemConfig::get()->chargenRedaktionswart;
                }
            }
            if ($row['vop'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenVOP, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenVOP, $currentChargen)) {
                    if (isset(LibSystemConfig::get()->chargenVOP)) {
                        $chargen[] = LibSystemConfig::get()->chargenVOP;
                    }
                }
            }
            if ($row['vovp'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenVOVP, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenVOVP, $currentChargen)) {
                    if (isset(LibSystemConfig::get()->chargenVOVP)) {
                        $chargen[] = LibSystemConfig::get()->chargenVOVP;
                    }
                }
            }
            if ($row['vopxx'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenVOPxx, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenVOPxx, $currentChargen)) {
                    if (isset(LibSystemConfig::get()->chargenVOPxx)) {
                        $chargen[] = LibSystemConfig::get()->chargenVOPxx;
                    }
                }
            }
            if ($row['vopxxx'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenVOPxxx, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenVOPxxx, $currentChargen)) {
                    if (isset(LibSystemConfig::get()->chargenVOPxxx)) {
                        $chargen[] = LibSystemConfig::get()->chargenVOPxxx;
                    }
                }
            }
            if ($row['vopxxxx'] == $id) {
                if (!in_array(LibSystemConfig::get()->chargenVOPxxxx, $chargen)
                    && !in_array(LibSystemConfig::get()->chargenVOPxxxx, $currentChargen)) {
                    if (isset(LibSystemConfig::get()->chargenVOPxxxx)) {
                        $chargen[] = LibSystemConfig::get()->chargenVOPxxxx;
                    }
                }
            }
        }

        $newChargen = [];

        foreach ($chargen as $value) {
            if ($value) {
                array_push($newChargen, $value);
            }
        }

        $decharged = implode(', ', $newChargen);

        $result = $current;

        if ($decharged != '') {
            $result .= ' (' . $decharged . ')';
        }

        return $result;
    }

    public static function getAssociationsString(int|string|null $id): string
    {
        $stmt = LibDb::prepare('SELECT base_verein.id, base_verein.kuerzel, base_verein_mitgliedschaft.ehrenmitglied
			FROM base_verein, base_verein_mitgliedschaft
			WHERE base_verein_mitgliedschaft.mitglied = :mitglied
			AND base_verein_mitgliedschaft.verein = base_verein.id');
        $stmt->bindValue(':mitglied', $id, PDO::PARAM_INT);
        $stmt->execute();

        $html = '';

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($html != '') {
                $html .= ', ';
            }

            $honorary = '';

            if ($row['ehrenmitglied'] == 1) {
                $honorary = 'E.d. ';
            }

            $html .= '<a href="index.php?pid=verein&amp;id=' . (int) $row['id'] . '">' . $honorary . LibString::protectXSS($row['kuerzel']) . '</a>';
            unset($honorary);
        }

        if ($html != '') {
            return '(' . $html . ')';
        } else {
            return '';
        }
    }

    /*
    * Returns true if another person than $exceptId has the e-mail address. The address receives
    * the login links of an account, so it belongs to one person only, see the unique index.
    */
    public static function isEmailTaken(?string $email, int|string|null $exceptId): bool
    {
        if (trim((string) $email) == '') {
            return false;
        }

        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE email = :email AND id != :id');
        $stmt->bindValue(':email', strtolower(trim((string) $email)));
        $stmt->bindValue(':id', LibValue::int($exceptId), PDO::PARAM_INT);
        $stmt->execute();

        return LibValue::int(LibDb::fetchValue($stmt, 'number')) > 0;
    }

    // Returns true if setting $leibId as leibmitglied of $personId would close a cycle
    public static function createsLeibCycle(int|string|null $personId, int|string|null $leibId): bool
    {
        if ($leibId == '' || $personId == '') {
            return false;
        }

        $visited = [];
        $current = $leibId;

        while ($current != '' && !in_array($current, $visited)) {
            if ($current == $personId) {
                return true;
            }

            $visited[] = $current;

            $stmt = LibDb::prepare('SELECT leibmitglied FROM base_person WHERE id=:id');
            $stmt->bindValue(':id', $current, PDO::PARAM_INT);
            $stmt->execute();
            $current = (string) $stmt->fetchColumn();
        }

        return false;
    }

    /**
     * @param array<string, int|float|string|null> $row
     * @return array<mixed>
     */
    public static function getPersonSchema(array $row): array
    {
        $result = [];

        $result['@context'] = 'https://schema.org';
        $result['@type'] = 'Person';
        $result['honorificPrefix'] = $row['titel'];
        $result['givenName'] = $row['vorname'];
        $result['familyName'] = $row['name'];
        $result['jobTitle'] = $row['beruf'];
        $result['email'] = $row['email'];
        $result['telephone'] = $row['mobiltelefon'];
        $result['url'] = $row['webseite'];

        if ($row['datum_geburtstag'] != '') {
            $result['birthDate'] = LibTime::formatDateString(LibValue::text($row['datum_geburtstag']));
        }

        if ($row['tod_datum'] != '') {
            $result['deathDate'] = LibTime::formatDateString(LibValue::text($row['tod_datum']));
        }

        $address1 = [];
        $address1['@type'] = 'PostalAddress';
        $address1['streetAddress'] = $row['strasse1'];
        $address1['addressLocality'] = $row['ort1'];
        $address1['postalCode'] = $row['plz1'];
        $address1['addressCountry'] = $row['land1'];
        $address1['telephone'] = $row['telefon1'];

        $address2 = [];
        $address2['@type'] = 'PostalAddress';
        $address2['streetAddress'] = $row['strasse2'];
        $address2['addressLocality'] = $row['ort2'];
        $address2['postalCode'] = $row['plz2'];
        $address2['addressCountry'] = $row['land2'];
        $address2['telephone'] = $row['telefon2'];

        $result['contactPoint'] = [$address1, $address2];

        return $result;
    }
}

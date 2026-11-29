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

class LibAssociation
{
    public static function getColor(?string $color): string
    {
        $colors['blau']          = '0E65A8';
        $colors['dunkelblau']    = '000033';
        $colors['dunkelgrün']    = '003300';
        $colors['flieder']       = '336699';
        $colors['gelb']          = 'ffff00';
        $colors['gold']          = 'ffd700';
        $colors['grün']          = '009900';
        $colors['hellblau']      = '6392bf';
        $colors['hellgrün']      = '00ff00';
        $colors['hellrot']       = 'ff0000';
        $colors['himmelblau']    = '0066ff';
        $colors['moosgrün']      = '66ff66';
        $colors['orange']        = 'ff6600';
        $colors['purpur']        = '660066';
        $colors['rosa']          = 'ff99cc';
        $colors['rot']           = 'ff0000';
        $colors['schwarz']       = '000000';
        $colors['silber']        = 'C0C0C0';
        $colors['violett']       = 'B200CC';
        $colors['weinrot']       = '660000';
        $colors['weiß']          = 'FFFFFF';
        $colors['weiss']         = $colors['weiß'];
        $colors['zinnoberrot']   = 'cc0000';
        $colors['karmesinrot']   = '960018';
        $colors['grau']          = '808080';
        $colors['braun']         = 'A52A2A';
        $colors['saatgrün']      = '00FF00';
        $colors['kirschrot']     = 'FF0000';
        $colors['stahlblau']     = '30406A';
        $colors['purpur']        = 'FF0033';

        $color = strtolower((string) $color);

        if (isset($colors[$color])) {
            return '#'.$colors[$color];
        } else {
            return '#000000';
        }
    }

    public static function getFoundationString(?string $date): string
    {
        $date = (string) $date;
        $retstr = '';

        if ($date != '') {
            if (substr($date, 8, 2) != '00' && substr($date, 5, 2) != '00') {
                $retstr .= substr($date, 8, 2). '.';
            }

            if (substr($date, 5, 2) != '00') {
                $retstr .= substr($date, 5, 2). '.';
            }

            if (substr($date, 0, 4) != '0000') {
                $retstr .= substr($date, 0, 4);
            }
        }

        return $retstr;
    }

    public static function getAssociationNameString(int|string|null $associationId): string
    {
        $stmt = LibDb::prepare("SELECT titel, name FROM base_verein WHERE id = :id");
        $stmt->bindValue(':id', $associationId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return '';
        }

        return $row['titel']. ' ' .$row['name'];
    }

    public static function getDaughtersString(int|string|null $associationId, ?string $pid): string
    {
        $stmt = LibDb::prepare("SELECT tochter.id, tochter.titel, tochter.name FROM base_verein AS mutter, base_verein AS tochter WHERE mutter.id = tochter.mutterverein AND mutter.id = :id");
        $stmt->bindValue(':id', $associationId, PDO::PARAM_INT);
        $stmt->execute();

        $retstr = '';

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($retstr != '') {
                $retstr .= ', ';
            }

            if ($pid != '') {
                $retstr .= '<a href="index.php?pid=verein&amp;id=' .$row['id']. '">';
            }

            $retstr .= LibString::protectXSS($row['titel']). ' ' .LibString::protectXSS($row['name']);

            if ($pid != '') {
                $retstr .= '</a>';
            }
        }

        return $retstr;
    }

    public static function getMergedString(int|string|null $associationId, ?string $pid): string
    {
        $stmt = LibDb::prepare("SELECT fusionierend.id, fusionierend.titel, fusionierend.name FROM base_verein AS fusionierend, base_verein AS fusioniert WHERE fusioniert.id = fusionierend.fusioniertin AND fusioniert.id = :id");
        $stmt->bindValue(':id', $associationId, PDO::PARAM_INT);
        $stmt->execute();

        $retstr = '';

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($retstr != '') {
                $retstr .= ', ';
            }

            if ($pid != '') {
                $retstr .= '<a href="index.php?pid=verein&amp;id=' .$row['id']. '">';
            }

            $retstr .= LibString::protectXSS($row['titel']). ' ' .LibString::protectXSS($row['name']);

            if ($pid != '') {
                $retstr .= '</a>';
            }
        }

        return $retstr;
    }

    /**
     * Returns the ids of the board members by office, null for a vacant office or a board semester
     * without a record
     *
     * @return array<string, mixed>
     */
    public static function getContactableActiveBoardIds(): array
    {
        $currentMonth = @date('m');

        if ($currentMonth == 2 || $currentMonth == 3 || $currentMonth == 8 || $currentMonth == 9) {
            $boardSemester = LibTime::getFollowingSemesterName();
        } else {
            $boardSemester = LibTime::getSemesterName();
        }

        $stmt = LibDb::prepare("SELECT senior, jubelsenior, consenior, fuchsmajor, fuchsmajor2, scriptor, quaestor FROM base_semester WHERE semester = :semester");
        $stmt->bindValue(':semester', $boardSemester);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return array_fill_keys(['senior', 'jubelsenior', 'consenior', 'fuchsmajor', 'fuchsmajor2', 'scriptor', 'quaestor'], null);
        }

        return $row;
    }

    /**
     * @return array<int|string, int|float|string|null> The number of semesters by person id
     */
    public static function getValidInternetwarte(): array
    {
        // A valid Internetwart
        // 1. must have been listed as such in at least one semester
        // 2. must have an email address and a password hash
        // 3. must not be in group T or X (deceased or resigned)

        $internetwarte = [];

        $stmt = LibDb::prepare('SELECT COUNT(*) AS anzahlsemester, base_person.id FROM base_person, base_semester WHERE base_semester.internetwart = base_person.id AND gruppe != "X" AND gruppe != "T" AND gruppe != "C" AND gruppe != "W" AND gruppe != "G" AND email IS NOT NULL AND email != "" AND password_hash IS NOT NULL AND password_hash != "" GROUP BY id');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $internetwarte[LibValue::id($row['id']) ?? ''] = $row['anzahlsemester'];
        }

        return $internetwarte;
    }

    public static function importAssociations(): void
    {
        $mkHostname = LibGlobal::MK_HOSTNAME;
        $path = '/api.php?iid=vereine_json';
        $jsonUrl = 'https://' .$mkHostname.$path;
        $json = LibHttp::get($jsonUrl);

        if (empty($json)) {
            LibMessages::addError('Die Vereinsdaten konnten nicht von ' .$jsonUrl. ' geladen werden.');
        } else {
            if (!is_array($json)) {
                $json = json_decode(LibValue::string($json), true);
            }

            if (!is_array($json)) {
                LibMessages::addError('Die Vereinsdaten können nicht verarbeitet werden.');
            } else {
                LibMessages::addNotification('Importiere ' .count($json). ' Vereins-Datensätze.');

                foreach ($json as $association) {
                    if (self::isValidKvAssociation($association)) {
                        self::importAssociation($association);
                    }
                }
            }
        }
    }

    /**
     * The associations come as JSON from another website, so an entry may be anything
     *
     * @phpstan-assert-if-true array<string, mixed> $association
     */
    public static function isValidKvAssociation(mixed $association): bool
    {
        $result = is_array($association) && isset($association['id']) && is_numeric($association['id']) &&
                isset($association['name']) && !empty($association['name']) &&
                isset($association['dachverbandnr']) && is_numeric($association['dachverbandnr']);
        return $result;
    }

    /** @param array<string, mixed> $association */
    public static function importAssociation(array $association): void
    {
        $stmt = LibDb::prepare("SELECT COUNT(*) as number FROM base_verein WHERE name = :name AND dachverbandnr = :dachverbandnr");
        $stmt->bindValue(':name', $association['name']);
        $stmt->bindValue(':dachverbandnr', $association['dachverbandnr'], PDO::PARAM_INT);
        $stmt->execute();
        $number = LibDb::fetchValue($stmt, 'number');

        if ($number > 0) {
            $stmt = LibDb::prepare('UPDATE base_verein SET kuerzel=:kuerzel, aktivitas=:aktivitas, ahahschaft=:ahahschaft, titel=:titel, rang=:rang, dachverband=:dachverband, zusatz1=:zusatz1, strasse1=:strasse1, ort1=:ort1, plz1=:plz1, land1=:land1, telefon1=:telefon1, datum_gruendung=:datum_gruendung, webseite=:webseite, wahlspruch=:wahlspruch, farbenstrophe=:farbenstrophe, fuchsenstrophe=:fuchsenstrophe, bundeslied=:bundeslied, farbe1=:farbe1, farbe2=:farbe2, farbe3=:farbe3, farbe4=:farbe4 WHERE name=:name AND dachverbandnr=:dachverbandnr');

            $stmt->bindValue(':kuerzel', $association['kuerzel']);
            $stmt->bindValue(':aktivitas', $association['aktivitas'], PDO::PARAM_INT);
            $stmt->bindValue(':ahahschaft', $association['ahahschaft'], PDO::PARAM_INT);
            $stmt->bindValue(':titel', $association['titel']);
            $stmt->bindValue(':rang', $association['rang']);
            $stmt->bindValue(':dachverband', $association['dachverband']);
            $stmt->bindValue(':zusatz1', $association['zusatz1']);
            $stmt->bindValue(':strasse1', $association['strasse1']);
            $stmt->bindValue(':ort1', $association['ort1']);
            $stmt->bindValue(':plz1', $association['plz1']);
            $stmt->bindValue(':land1', $association['land1']);
            $stmt->bindValue(':telefon1', $association['telefon1']);
            $stmt->bindValue(':datum_gruendung', $association['datum_gruendung']);
            $stmt->bindValue(':webseite', $association['webseite']);
            $stmt->bindValue(':wahlspruch', $association['wahlspruch']);
            $stmt->bindValue(':farbenstrophe', $association['farbenstrophe']);
            $stmt->bindValue(':fuchsenstrophe', $association['fuchsenstrophe']);
            $stmt->bindValue(':bundeslied', $association['bundeslied']);
            $stmt->bindValue(':farbe1', $association['farbe1']);
            $stmt->bindValue(':farbe2', $association['farbe2']);
            $stmt->bindValue(':farbe3', $association['farbe3']);
            $stmt->bindValue(':farbe4', $association['farbe4']);

            $stmt->bindValue(':name', $association['name']);
            $stmt->bindValue(':dachverbandnr', $association['dachverbandnr'], PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = LibDb::prepare('INSERT INTO base_verein (name, kuerzel, aktivitas, ahahschaft, titel, rang, dachverband, dachverbandnr, zusatz1, strasse1, ort1, plz1, land1, telefon1, datum_gruendung, webseite, wahlspruch, farbenstrophe, fuchsenstrophe, bundeslied, farbe1, farbe2, farbe3, farbe4) VALUES (:name, :kuerzel, :aktivitas, :ahahschaft, :titel, :rang, :dachverband, :dachverbandnr, :zusatz1, :strasse1, :ort1, :plz1, :land1, :telefon1, :datum_gruendung, :webseite, :wahlspruch, :farbenstrophe, :fuchsenstrophe, :bundeslied, :farbe1, :farbe2, :farbe3, :farbe4)');

            $stmt->bindValue(':name', $association['name']);
            $stmt->bindValue(':kuerzel', $association['kuerzel']);
            $stmt->bindValue(':aktivitas', $association['aktivitas'], PDO::PARAM_INT);
            $stmt->bindValue(':ahahschaft', $association['ahahschaft'], PDO::PARAM_INT);
            $stmt->bindValue(':titel', $association['titel']);
            $stmt->bindValue(':rang', $association['rang']);
            $stmt->bindValue(':dachverband', $association['dachverband']);
            $stmt->bindValue(':dachverbandnr', $association['dachverbandnr'], PDO::PARAM_INT);
            $stmt->bindValue(':zusatz1', $association['zusatz1']);
            $stmt->bindValue(':strasse1', $association['strasse1']);
            $stmt->bindValue(':ort1', $association['ort1']);
            $stmt->bindValue(':plz1', $association['plz1']);
            $stmt->bindValue(':land1', $association['land1']);
            $stmt->bindValue(':telefon1', $association['telefon1']);
            $stmt->bindValue(':datum_gruendung', $association['datum_gruendung']);
            $stmt->bindValue(':webseite', $association['webseite']);
            $stmt->bindValue(':wahlspruch', $association['wahlspruch']);
            $stmt->bindValue(':farbenstrophe', $association['farbenstrophe']);
            $stmt->bindValue(':fuchsenstrophe', $association['fuchsenstrophe']);
            $stmt->bindValue(':bundeslied', $association['bundeslied']);
            $stmt->bindValue(':farbe1', $association['farbe1']);
            $stmt->bindValue(':farbe2', $association['farbe2']);
            $stmt->bindValue(':farbe3', $association['farbe3']);
            $stmt->bindValue(':farbe4', $association['farbe4']);

            $stmt->execute();
        }
    }

    /** @return array<mixed> */
    public static function getAssociationSchema(): array
    {
        $result = [];

        $result['@context'] = 'http://schema.org';
        $result['@type'] = 'Organization';
        $result['name'] = LibSystemConfig::get()->verbindungName;
        $result['url'] = LibGlobal::getSiteUrl();
        $result['email'] = LibSystemConfig::get()->emailInfo;
        $result['telephone'] = LibSystemConfig::get()->verbindungTelefon;
        $result['image'] = LibGlobal::getPageOgImageUrl();

        $address = [];
        $address['@type'] = 'PostalAddress';
        $address['streetAddress'] = LibSystemConfig::get()->verbindungStrasse;
        $address['postalCode'] = LibSystemConfig::get()->verbindungPlz;
        $address['addressLocality'] = LibSystemConfig::get()->verbindungOrt;
        $address['addressCountry'] = LibSystemConfig::get()->verbindungLand;
        $result['address'] = $address;

        $wikipediaUrl = LibGenericStorage::loadValue('mod_internet_home', 'wikipedia_url');

        if ($wikipediaUrl != '') {
            $result['sameAs'] = $wikipediaUrl;
        }

        return $result;
    }
}

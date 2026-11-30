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
    /*
    * A background class for a colour of the ribbon, e.g. 'grün'; black for an unknown colour. The
    * Content Security Policy admits no style attributes, and Tailwind emits only classes that occur
    * literally, hence a class per colour instead of getColor() in a style attribute.
    */
    public static function getColorClass(?string $color): string
    {
        $classes = [
            'blau' => 'bg-[#0e65a8]',
            'dunkelblau' => 'bg-[#000033]',
            'dunkelgrün' => 'bg-[#003300]',
            'flieder' => 'bg-[#336699]',
            'gelb' => 'bg-[#ffff00]',
            'gold' => 'bg-[#ffd700]',
            'grün' => 'bg-[#009900]',
            'hellblau' => 'bg-[#6392bf]',
            'hellgrün' => 'bg-[#00ff00]',
            'hellrot' => 'bg-[#ff0000]',
            'himmelblau' => 'bg-[#0066ff]',
            'moosgrün' => 'bg-[#66ff66]',
            'orange' => 'bg-[#ff6600]',
            'purpur' => 'bg-[#ff0033]',
            'rosa' => 'bg-[#ff99cc]',
            'rot' => 'bg-[#ff0000]',
            'schwarz' => 'bg-[#000000]',
            'silber' => 'bg-[#c0c0c0]',
            'violett' => 'bg-[#b200cc]',
            'weinrot' => 'bg-[#660000]',
            'weiß' => 'bg-[#ffffff]',
            'zinnoberrot' => 'bg-[#cc0000]',
            'karmesinrot' => 'bg-[#960018]',
            'grau' => 'bg-[#808080]',
            'braun' => 'bg-[#a52a2a]',
            'saatgrün' => 'bg-[#00ff00]',
            'kirschrot' => 'bg-[#ff0000]',
            'stahlblau' => 'bg-[#30406a]',
            'weiss' => 'bg-[#ffffff]',
        ];

        return $classes[mb_strtolower((string) $color)] ?? 'bg-[#000000]';
    }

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
            return '#' . $colors[$color];
        } else {
            return '#000000';
        }
    }

    public static function getFoundationString(?string $date): string
    {
        $date = (string) $date;
        $result = '';

        if ($date != '') {
            if (substr($date, 8, 2) != '00' && substr($date, 5, 2) != '00') {
                $result .= substr($date, 8, 2) . '.';
            }

            if (substr($date, 5, 2) != '00') {
                $result .= substr($date, 5, 2) . '.';
            }

            if (substr($date, 0, 4) != '0000') {
                $result .= substr($date, 0, 4);
            }
        }

        return $result;
    }

    public static function getAssociationNameString(int|string|null $id): string
    {
        $stmt = LibDb::prepare('SELECT titel, name FROM base_verein WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return '';
        }

        return $row['titel'] . ' ' . $row['name'];
    }

    public static function getDaughtersString(int|string|null $id, ?string $pid): string
    {
        $stmt = LibDb::prepare('SELECT daughter.id, daughter.titel, daughter.name FROM base_verein AS mother, base_verein AS daughter WHERE mother.id = daughter.mutterverein AND mother.id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $result = '';

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($result != '') {
                $result .= ', ';
            }

            if ($pid != '') {
                $result .= '<a href="index.php?pid=verein&amp;id=' . $row['id'] . '">';
            }

            $result .= LibString::protectXSS($row['titel']) . ' ' . LibString::protectXSS($row['name']);

            if ($pid != '') {
                $result .= '</a>';
            }
        }

        return $result;
    }

    public static function getMergedString(int|string|null $id, ?string $pid): string
    {
        $stmt = LibDb::prepare('SELECT merging.id, merging.titel, merging.name FROM base_verein AS merging, base_verein AS merged WHERE merged.id = merging.fusioniertin AND merged.id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $result = '';

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($result != '') {
                $result .= ', ';
            }

            if ($pid != '') {
                $result .= '<a href="index.php?pid=verein&amp;id=' . $row['id'] . '">';
            }

            $result .= LibString::protectXSS($row['titel']) . ' ' . LibString::protectXSS($row['name']);

            if ($pid != '') {
                $result .= '</a>';
            }
        }

        return $result;
    }

    /**
     * Returns the ids of the board members by office, null for a vacant office or a board semester
     * without a record
     *
     * @return array<string, mixed>
     */
    public static function getContactableActiveBoardIds(): array
    {
        $month = @date('m');

        if ($month == 2 || $month == 3 || $month == 8 || $month == 9) {
            $semester = LibTime::getFollowingSemesterName();
        } else {
            $semester = LibTime::getSemesterName();
        }

        $stmt = LibDb::prepare('SELECT senior, jubelsenior, consenior, fuchsmajor, fuchsmajor2, scriptor, quaestor FROM base_semester WHERE semester = :semester');
        $stmt->bindValue(':semester', $semester);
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
        // 2. must have an email address, to which the login links go
        // 3. must not be in group T, X, C, G or W (deceased, resigned, Couleurdame, Gattin, Witwe)

        $internetwarte = [];

        $stmt = LibDb::prepare('SELECT COUNT(*) AS semesters, base_person.id FROM base_person, base_semester WHERE base_semester.internetwart = base_person.id AND gruppe != "X" AND gruppe != "T" AND gruppe != "C" AND gruppe != "W" AND gruppe != "G" AND email IS NOT NULL AND email != "" GROUP BY id');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $internetwarte[LibValue::id($row['id']) ?? ''] = $row['semesters'];
        }

        return $internetwarte;
    }

    public static function importAssociations(): void
    {
        $hostname = LibGlobal::MK_HOSTNAME;
        $path = '/api.php?iid=vereine_json';
        $url = 'https://' . $hostname . $path;
        $json = LibHttp::get($url);

        if (empty($json)) {
            LibMessages::addError('Die Vereinsdaten konnten nicht von ' . $url . ' geladen werden.');
        } else {
            if (!is_array($json)) {
                $json = json_decode(LibValue::string($json), true);
            }

            if (!is_array($json)) {
                LibMessages::addError('Die Vereinsdaten können nicht verarbeitet werden.');
            } else {
                LibMessages::addNotification('Importiere ' . count($json) . ' Vereins-Datensätze.');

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
        $result = is_array($association) && isset($association['id']) && LibString::isDigits($association['id'])
                && isset($association['name']) && !empty($association['name'])
                && isset($association['dachverbandnr']) && LibString::isDigits($association['dachverbandnr']);
        return $result;
    }

    /** @param array<string, mixed> $association */
    public static function importAssociation(array $association): void
    {
        $stmt = LibDb::prepare('SELECT COUNT(*) as number FROM base_verein WHERE name = :name AND dachverbandnr = :dachverbandnr');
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

    /**
     * The id under which other schema.org nodes, such as the organizer of an event, reference
     * the association.
     */
    public static function getAssociationSchemaId(): string
    {
        return LibGlobal::getSiteUrl() . '/#organization';
    }

    /** @return array<string, string> */
    public static function getAddressSchema(): array
    {
        $result = [];
        $result['@type'] = 'PostalAddress';

        $fields = [
            'streetAddress' => LibSystemConfig::get()->verbindungStrasse,
            'postalCode' => LibSystemConfig::get()->verbindungPlz,
            'addressLocality' => LibSystemConfig::get()->verbindungOrt,
            'addressCountry' => LibSystemConfig::get()->verbindungLand,
        ];

        foreach ($fields as $key => $value) {
            if ((string) $value != '') {
                $result[$key] = (string) $value;
            }
        }

        return $result;
    }

    /** @return array<mixed> */
    public static function getAssociationSchema(): array
    {
        $result = [];

        $result['@context'] = 'https://schema.org';
        $result['@type'] = 'Organization';
        $result['@id'] = self::getAssociationSchemaId();
        $result['name'] = LibSystemConfig::get()->verbindungName;
        $result['url'] = LibGlobal::getSiteUrl() . '/';

        // The description is echoed into the meta tags unescaped and may therefore contain entities
        $description = html_entity_decode(strip_tags((string) LibSystemConfig::get()->seiteBeschreibung), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if ($description != '') {
            $result['description'] = $description;
        }

        if ((string) LibSystemConfig::get()->emailInfo != '') {
            $result['email'] = LibSystemConfig::get()->emailInfo;
        }

        if ((string) LibSystemConfig::get()->verbindungTelefon != '') {
            $result['telephone'] = LibSystemConfig::get()->verbindungTelefon;
        }

        $result['logo'] = LibGlobal::getPageOgImageUrl();
        $result['image'] = LibGlobal::getPageOgImageUrl();
        $result['address'] = self::getAddressSchema();

        $sameAs = [];

        foreach (['wikipedia_url', 'facebook_url', 'instagram_url', 'twitter_url'] as $key) {
            $url = LibString::assureHttpScheme(LibGenericStorage::loadValue('mod_internet_home', $key));

            if ($url != '') {
                $sameAs[] = $url;
            }
        }

        if (count($sameAs) > 0) {
            $result['sameAs'] = $sameAs;
        }

        return $result;
    }
}

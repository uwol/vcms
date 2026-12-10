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

/**
 * @phpstan-type Cell bool|int|float|string|null
 */
class LibTable
{
    /** @var array<int|string, Cell> */
    public array $header = [];
    /** @var array<int, mixed> Rows of cells; the property is public, so the writers check every row */
    public array $tableRows = [];

    /** @param array<int|string, Cell> $header */
    public function addHeader(array $header): void
    {
        $this->header = $header;
    }

    public function addTableByStatement(\PDOStatement $stmt): void
    {
        $index = 0;
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $this->tableRows[$index] = $row;
            $index++;
        }
    }

    /** @param array<int|string, Cell> $array */
    public function addRowByArray(array $array): void
    {
        $this->tableRows[count($this->tableRows)] = $array;
    }

    /** @param array<string, Cell> $row */
    public function addRow(array $row): void
    {
        $this->tableRows[count($this->tableRows)] = $row;
    }

    public function writeContentAsHtmlTable(?string $filename): void
    {
        $br = chr(13) . chr(10);

        header('Content-Type: application/octet-stream');
        header('Content-Type: application/force-download');
        header('Content-Type: application/download');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo '<?xml version="1.0" encoding="UTF-8"?' . ">\n";
        echo '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"

       "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">' . "\n";

        echo '<html xmlns="http://www.w3.org/1999/xhtml">' . "\n" . '<head>' . "\n" . '<title>Tabelle</title>' . "\n" . '<meta http-equiv="content-type" content="text/xhtml; charset=UTF-8" />' . "\n" . '</head>' . "\n";
        echo '<body><table>';

        if (count($this->header) > 0) {
            $cells = array_map(fn($cell) => LibString::xmlentities(self::toCell($cell)), $this->header);

            echo '<tr>' . $br . '<td>' . implode('</td>' . $br . '<td>', $cells) . '</td>' . $br . '</tr>' . $br;
        }

        foreach ($this->tableRows as $key => $row) {
            // The property is public, so a row may be anything else
            if (is_array($row) && count($row) > 0) {
                echo '<tr>' . $br;

                foreach ($row as $column => $field) {
                    echo '<td>' . LibString::xmlentities(self::toCell($field)) . '</td>' . $br;
                }

                echo '</tr>' . $br;
            }
        }

        echo '</table></body></html>';
    }

    public function writeContentAsCSV(?string $filename): void
    {
        header('Content-Type: application/csv');
        header('Content-Type: application/force-download');
        header('Content-Type: application/download');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Pragma: no-cache');
        header('Expires: 0');

        $fp = fopen('php://output', 'w');

        if ($fp) {
            if (count($this->header) > 0) {
                fputcsv($fp, array_map([self::class, 'toCell'], array_values($this->header)));
            }

            foreach ($this->tableRows as $key => $row) {
                // The property is public, so a row may be anything else
                if (is_array($row) && count($row) > 0) {
                    fputcsv($fp, array_map([self::class, 'toCell'], array_values($row)));
                }
            }

            fclose($fp);
        }
    }

    /*
    * A cell for fputcsv(), which accepts scalars and null only, with formulas neutralized
    */
    private static function toCell(mixed $value): bool|int|float|string|null
    {
        return self::neutralizeFormula(is_scalar($value) || $value === null ? $value : LibValue::string($value));
    }

    /*
    * Prefixes a text that a spreadsheet would run as a formula with an apostrophe, so that a value
    * a member entered, e.g. =HYPERLINK(...) as street, is shown as text when the export is opened.
    * Numbers stay numbers, also negative ones as text.
    */
    public static function neutralizeFormula(bool|int|float|string|null $value): bool|int|float|string|null
    {
        if (!is_string($value) || $value == '' || is_numeric($value)) {
            return $value;
        }

        return in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'" . $value : $value;
    }
}

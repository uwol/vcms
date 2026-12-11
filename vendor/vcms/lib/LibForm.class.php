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

class LibForm
{
    private const COL_LABEL = 3;

    private const COL_INPUT = 9;

    /*
    * Tailwind only emits classes that occur literally in the scanned files, so the column
    * classes of the form rows are looked up instead of being concatenated from the widths.
    */
    private const COLUMN_SPAN_CLASSES = [
        1 => 'sm:col-span-1', 2 => 'sm:col-span-2', 3 => 'sm:col-span-3', 4 => 'sm:col-span-4',
        5 => 'sm:col-span-5', 6 => 'sm:col-span-6', 7 => 'sm:col-span-7', 8 => 'sm:col-span-8',
        9 => 'sm:col-span-9', 10 => 'sm:col-span-10', 11 => 'sm:col-span-11', 12 => 'sm:col-span-12',
    ];

    private const COLUMN_START_CLASSES = [
        1 => 'sm:col-start-1', 2 => 'sm:col-start-2', 3 => 'sm:col-start-3', 4 => 'sm:col-start-4',
        5 => 'sm:col-start-5', 6 => 'sm:col-start-6', 7 => 'sm:col-start-7', 8 => 'sm:col-start-8',
        9 => 'sm:col-start-9', 10 => 'sm:col-start-10', 11 => 'sm:col-start-11', 12 => 'sm:col-start-12',
    ];

    public static function getLabelColumnClasses(): string
    {
        return 'col-span-12 ' . self::COLUMN_SPAN_CLASSES[self::COL_LABEL];
    }

    /**
     * With $offset the input column starts behind the label column, as for a submit button
     * without label.
     */
    public static function getInputColumnClasses(?bool $offset = false): string
    {
        $classes = 'col-span-12 ' . self::COLUMN_SPAN_CLASSES[self::COL_INPUT];

        if ($offset) {
            $classes .= ' ' . self::COLUMN_START_CLASSES[self::COL_LABEL + 1];
        }

        return $classes;
    }

    public static function printDisabledString(?bool $disabled): void
    {
        if ($disabled) {
            echo ' disabled';
        }
    }

    public static function printRequiredString(?bool $required): void
    {
        if ($required) {
            echo ' required';
        }
    }

    /** @param array<string>|null $classes */
    public static function printClassesString(?array $classes): void
    {
        if (!empty($classes)) {
            echo ' ' . implode(' ', $classes);
        }
    }

    /** @param array<string>|null $accepts */
    public static function printAcceptString(?array $accepts): void
    {
        if (!empty($accepts)) {
            echo ' accept="' . implode(', ', $accepts) . '"';
        }
    }

    /**
     * @param array<string>|null $classes
     * @param string|null $autocomplete value of the attribute autocomplete, e.g. 'username webauthn'
     * @param string|null $help plain text below the input, e.g. an example of a valid value
     */
    public static function printTextInput(?string $name, ?string $label, mixed $value, ?string $type = 'text', ?bool $disabled = false, ?bool $required = false, ?array $classes = [], ?string $autocomplete = '', ?string $help = ''): void
    {
        $value = LibString::protectXSS(LibValue::string($value));

        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . ' flex flex-col gap-1.5">';
        echo '<input type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . $value . '"';

        if ($autocomplete != '') {
            echo ' autocomplete="' . LibString::protectXSS($autocomplete) . '"';
        }

        self::printDisabledString($disabled);
        self::printRequiredString($required);

        echo ' class="ui-form-control';

        self::printClassesString($classes);

        echo '" />';

        if ($help != '') {
            echo '<p class="text-sm text-muted">' . LibString::protectXSS($help) . '</p>';
        }

        echo '</div>';
        echo '</div>';
    }

    public static function printMinMaxString(?string $min, ?string $max): void
    {
        if ($min != '') {
            echo ' min="' . $min . '"';
        }

        if ($max != '') {
            echo ' max="' . $max . '"';
        }
    }

    /**
     * HTML5 date field. The value is normalized to YYYY-MM-DD. Values that are not a
     * complete date (e.g. legacy data like 1985-00-00) are shown in a text field, so
     * that they remain visible and are not silently lost.
     * @param array<string>|null $classes
     */
    public static function printDateInput(?string $name, ?string $label, mixed $value, ?bool $disabled = false, ?bool $required = false, ?array $classes = [], ?string $min = '', ?string $max = ''): void
    {
        $type = 'date';
        $htmlValue = LibTime::formatHtmlDateString(LibValue::text($value));

        if ($htmlValue == '' && trim(LibValue::string($value)) != '') {
            $type = 'text';
            $htmlValue = LibValue::string($value);
            $min = '';
            $max = '';
        }

        self::printDateTimeInputInternal($name, $label, $htmlValue, $type, $disabled, $required, $classes, $min, $max);
    }

    /**
     * HTML5 field for date and time. The value is normalized to YYYY-MM-DDTHH:MM,
     * fallback as in printDateInput.
     * @param array<string>|null $classes
     */
    public static function printDateTimeInput(?string $name, ?string $label, mixed $value, ?bool $disabled = false, ?bool $required = false, ?array $classes = [], ?string $min = '', ?string $max = ''): void
    {
        $type = 'datetime-local';
        $htmlValue = LibTime::formatHtmlDateTimeString(LibValue::text($value));

        if ($htmlValue == '' && trim(LibValue::string($value)) != '') {
            $type = 'text';
            $htmlValue = LibValue::string($value);
            $min = '';
            $max = '';
        }

        self::printDateTimeInputInternal($name, $label, $htmlValue, $type, $disabled, $required, $classes, $min, $max);
    }

    /** @param array<string>|null $classes */
    public static function printDateTimeInputInternal(?string $name, ?string $label, mixed $value, ?string $type, ?bool $disabled, ?bool $required, ?array $classes, ?string $min, ?string $max): void
    {
        $value = LibString::protectXSS(LibValue::string($value));

        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '">';
        echo '<input type="' . $type . '" id="' . $name . '" name="' . $name . '" value="' . $value . '"';

        self::printMinMaxString($min, $max);
        self::printDisabledString($disabled);
        self::printRequiredString($required);

        echo ' class="ui-form-control';

        self::printClassesString($classes);

        echo '" />';
        echo '</div>';
        echo '</div>';
    }

    /** @param array<string>|null $classes */
    public static function printTextarea(?string $name, ?string $label, mixed $value, ?bool $disabled = false, ?bool $required = false, ?array $classes = []): void
    {
        $value = LibString::protectXSS(LibValue::string($value));

        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '">';
        echo '<textarea id="' . $name . '" name="' . $name . '" rows="10"';

        self::printDisabledString($disabled);
        self::printRequiredString($required);

        echo ' class="ui-form-control';

        self::printClassesString($classes);

        echo '">' . $value . '</textarea>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<string>|null $accepts
     * @param array<string>|null $classes
     */
    public static function printFileInput(?string $name, ?string $label, ?bool $disabled = false, ?bool $required = false, ?array $classes = [], ?array $accepts = []): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '">';
        // The input is visually hidden but stays focusable; the button shows its focus
        echo '<label class="ui-btn ui-btn-outline-secondary has-focus-visible:ring-3 has-focus-visible:ring-zinc-400/50';

        self::printClassesString($classes);

        echo '">Datei wählen';
        echo '<input type="file" id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);
        self::printRequiredString($required);
        self::printAcceptString($accepts);

        echo ' class="sr-only">';
        echo '</label>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * @param array<string>|null $accepts
     * @param array<string>|null $classes
     */
    public static function printFileUpload(?string $name, ?string $label, ?bool $disabled = false, ?bool $required = false, ?array $classes = [], ?array $accepts = []): void
    {
        /*
        * No grid row here: the button is the only element, and the eleven gaps of a twelve-column
        * grid would overflow narrow columns such as the photo column of the person admin.
        */
        echo '<div>';
        echo '<label class="block ui-btn ui-btn-outline-secondary';

        self::printClassesString($classes);

        echo '">' . $label;
        echo '<input type="file" name="' . $name . '" data-submit-on-change';

        self::printDisabledString($disabled);
        self::printRequiredString($required);
        self::printAcceptString($accepts);

        echo ' class="hidden">';
        echo '</label>';
        echo '</div>';
    }

    /** @param array<string>|null $classes */
    public static function printStaticText(?string $label, mixed $value, ?bool $disabled = false, ?bool $required = false, ?array $classes = []): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '">';
        echo '<p class="ui-form-control-plaintext';

        self::printClassesString($classes);

        echo '">';
        echo LibString::protectXSS(LibValue::string($value));
        echo '</p>';
        echo '</div>';
        echo '</div>';
    }

    /** @param array<string>|null $classes */
    public static function printSubmitButton(?string $label, ?array $classes = []): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<div class="' . self::getInputColumnClasses(true) . '">';
        echo '<button type="submit" class="ui-btn ui-btn-outline-secondary';

        self::printClassesString($classes);

        echo '">' . $label . '</button>';
        echo '</div>';
        echo '</div>';
    }

    /** @param array<string>|null $classes */
    public static function printSubmitButtonInline(?string $label, ?array $classes = []): void
    {
        echo '<button type="submit" class="ui-btn ui-btn-outline-secondary';

        self::printClassesString($classes);

        echo '">' . $label . '</button>';
    }

    public static function printMembersDropDownBox(?string $name, ?string $label, int|string|null $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT id, anrede, name, vorname, titel, rang, praefix, suffix, gruppe FROM base_person ORDER BY name, vorname');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . $row['id'] . '"';

            if ($selected == $row['id']) {
                echo ' selected="selected"';
            }

            echo '>' . LibString::protectXSS(LibPerson::formatNameString(LibValue::text($row['anrede']), LibValue::text($row['titel']), LibValue::text($row['rang']), LibValue::text($row['vorname']), LibValue::text($row['praefix']), LibValue::text($row['name']), LibValue::text($row['suffix']), 7)) . ' [' . LibString::protectXSS((string) $row['gruppe']) . ']</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printAssociationsDropDownBox(?string $name, ?string $label, int|string|null $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT id, titel, name FROM base_verein ORDER BY name');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . $row['id'] . '"';

            if ($selected == $row['id']) {
                echo ' selected="selected"';
            }

            echo '>' . LibString::protectXSS($row['name']) . ', ' . LibString::protectXSS((string) $row['titel']) . '</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printSemesterDropDownBox(?string $name, ?string $label, ?string $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT semester FROM base_semester ORDER BY SUBSTRING(semester, 3) DESC');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . LibString::protectXSS($row['semester']) . '"';

            if ($selected == $row['semester']) {
                echo ' selected="selected"';
            }

            echo '>' . LibString::protectXSS($row['semester']) . '</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printStatusDropDownBox(?string $name, ?string $label, ?string $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT bezeichnung, beschreibung FROM base_status ORDER BY bezeichnung');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . LibString::protectXSS($row['bezeichnung']) . '"';

            if ($selected == $row['bezeichnung']) {
                echo ' selected="selected"';
            }

            echo '>' . LibString::protectXSS($row['bezeichnung']) . ' - ' . LibString::protectXSS((string) $row['beschreibung']) . '</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printGroupDropDownBox(?string $name, ?string $label, ?string $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT bezeichnung, beschreibung FROM base_gruppe ORDER BY bezeichnung');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . LibString::protectXSS($row['bezeichnung']) . '"';

            if ($selected == $row['bezeichnung']) {
                echo ' selected="selected"';
            }

            echo '>' . LibString::protectXSS($row['bezeichnung']) . ' - ' . LibString::protectXSS((string) $row['beschreibung']) . '</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printRegionDropDownBox(?string $name, ?string $label, int|string|null $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT id, bezeichnung FROM base_region ORDER BY bezeichnung');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $stmt2 = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE region1 = :region1 OR region2 = :region2');
            $stmt2->bindValue(':region1', $row['id'], PDO::PARAM_INT);
            $stmt2->bindValue(':region2', $row['id'], PDO::PARAM_INT);
            $stmt2->execute();
            $count = LibDb::fetchValue($stmt2, 'number');

            echo '<option value="' . $row['id'] . '"';

            if ($selected == $row['id']) {
                echo ' selected="selected"';
            }

            echo '>' . LibString::protectXSS($row['bezeichnung']) . ' [' . (int) $count . ' Personen]</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printEventDropDownBox(?string $name, ?string $label, int|string|null $selected = '', ?bool $allowNull = true, ?bool $disabled = false): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select id="' . $name . '" name="' . $name . '"';

        self::printDisabledString($disabled);

        echo ' class="ui-form-select">';

        if ($allowNull) {
            echo '<option value=""></option>';
        }

        $stmt = LibDb::prepare('SELECT id, titel, datum FROM base_veranstaltung ORDER BY datum DESC');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<option value="' . $row['id'] . '"';

            if ($selected == $row['id']) {
                echo ' selected="selected"';
            }

            // Shortened by characters, not bytes, so that umlauts are not cut in half
            echo '>' . LibString::protectXSS(mb_strimwidth((string) $row['titel'], 0, 60, '…')) . ' [' . LibTime::formatDateString(LibValue::text($row['datum'])) . ']</option>';
        }

        echo '</select></div>';
        echo '</div>';
    }

    public static function printBoolSelectBox(?string $name, ?string $label, int|string|bool|null $selected = 0): void
    {
        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<label for="' . $name . '" class="' . self::getLabelColumnClasses() . ' ui-col-form-label">' . $label . '</label>';
        echo '<div class="' . self::getInputColumnClasses() . '"><select name="' . $name . '" class="ui-form-select">';
        echo '<option value="1"';

        if ($selected > 0) {
            echo ' selected="selected"';
        }

        echo '>Ja</option>';
        echo '<option value="0"';

        if ($selected == 0) {
            echo ' selected="selected"';
        }

        echo '>Nein</option>';
        echo '</select></div>';
        echo '</div>';
    }
}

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

class LibAuth
{
    private static int|string|null $id = null;
    private static ?string $salutation = null;
    private static ?string $title = null;
    private static ?string $prefix = null;
    private static ?string $firstName = null;
    private static ?string $suffix = null;
    private static ?string $lastName = null;

    private static ?string $group = null;
    /** @var list<string> */
    private static array $offices = [];
    /** @var list<int|float|string|null> */
    private static array $possibleGroups = [];

    private static bool $isLoggedIn = false;

    /*
    * Tries to login with email and password
    */
    public static function login(mixed $email, mixed $password): bool
    {
        $email = trim(strtolower(LibValue::string($email)));
        $password = trim(LibValue::string($password));

        self::reset();
        self::$possibleGroups = self::loadPossibleGroups();

        // 1. No email address
        if ($email == '') {
            LibMessages::addError('Die E-Mail-Adresse fehlt.');
            return false;
        }

        // 2. No password
        if ($password == '') {
            LibMessages::addError('Das Passwort fehlt.');
            return false;
        }

        $stmt = LibDb::prepare('SELECT id, anrede, titel, praefix, vorname, suffix, gruppe, name, email, password_hash FROM base_person WHERE email=:email');
        $stmt->bindValue(':email', $email);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // 3. No user with that email address
        if (!is_array($row) || !isset($row['id']) || !LibString::isDigits($row['id']) || $row['id'] == 0) {
            // Imprecise on purpose, so that it does not reveal whether the email address exists
            LibMessages::addError('E-Mail-Adresse oder Passwort falsch.');
            return false;
        }

        // 4. User in a group that may not log in
        if (!in_array($row['gruppe'], self::$possibleGroups)) {
            LibMessages::addError('Gruppe falsch.');
            return false;
        }

        // 5. No password hash
        if (trim((string) $row['password_hash']) == '') {
            LibMessages::addError('In der Datenbank ist kein Passwort-Hash vorhanden.');
            return false;
        }

        // 6. Against brute force, the account stays locked for 2^n seconds after the last of n failed attempts of the day
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_log_intranet WHERE mitglied=:mitglied AND aktion=2 AND DATEDIFF(NOW(), datum) = 0');
        $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
        $stmt->execute();
        $count = LibDb::fetchValue($stmt, 'number');

        if ($count > 0) {
            $stmt = LibDb::prepare('SELECT datum FROM sys_log_intranet WHERE mitglied=:mitglied AND aktion=2 AND DATEDIFF(NOW(), datum) = 0 ORDER BY datum DESC LIMIT 0,1');
            $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
            $stmt->execute();
            $lastMistakenLoginToday = LibDb::fetchValue($stmt, 'datum');

            $nextPossibleLoginTimestamp = strtotime((string) $lastMistakenLoginToday) + pow(2, LibValue::number($count));
            $seconds = $nextPossibleLoginTimestamp - time();

            if ($seconds > 0) {
                if ($seconds < 120) {
                    LibMessages::addError('Dieses Konto ist für die nächsten ' . $seconds . ' Sekunden gesperrt, da zu viele erfolglose Anmeldeversuche unternommen wurden.');
                } else {
                    $minutes = floor($seconds / 60);
                    LibMessages::addError('Dieses Konto ist für die nächsten ' . $minutes . ' Minuten gesperrt, da zu viele erfolglose Anmeldeversuche unternommen wurden.');
                }

                return false;
            }
        }

        // 7. Check password
        if (self::checkPassword($password, $row['password_hash'])) {
            // a. Load person, group and offices
            if (!self::loadPerson($row['id'])) {
                LibMessages::addError('E-Mail-Adresse oder Passwort falsch.');
                return false;
            }

            // b. Log successful login attempt
            $stmt = LibDb::prepare('INSERT INTO sys_log_intranet (mitglied, aktion, datum, punkte, ipadresse) VALUES (:mitglied, :aktion, NOW(), :punkte, :ipadresse)');
            $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
            $stmt->bindValue(':aktion', 1, PDO::PARAM_INT);
            $stmt->bindValue(':punkte', 0, PDO::PARAM_INT);
            $stmt->bindValue(':ipadresse', $_SERVER['REMOTE_ADDR']);
            $stmt->execute();

            LibPerson::setIntranetActivity($row['id'], 1, 1);

            return true;
        }

        // 8. Log mistaken login attempt
        $stmt = LibDb::prepare('INSERT INTO sys_log_intranet (mitglied, aktion, datum, punkte, ipadresse) VALUES (:mitglied, :aktion, NOW(), :punkte, :ipadresse)');
        $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
        $stmt->bindValue(':aktion', 2, PDO::PARAM_INT);
        $stmt->bindValue(':punkte', 0, PDO::PARAM_INT);
        $stmt->bindValue(':ipadresse', $_SERVER['REMOTE_ADDR']);
        $stmt->execute();

        // Imprecise on purpose, so that it does not reveal whether the email address exists
        LibMessages::addError('E-Mail-Adresse oder Passwort falsch.');
        return false;
    }

    /*
    * Restores the authentication context of a session from the person id stored at login.
    * Group and offices are loaded from the database on every request, so that a member who
    * leaves the association or loses an office loses the corresponding access immediately.
    */
    public static function restore(mixed $id): bool
    {
        self::reset();

        if (!LibString::isDigits($id) || $id == 0) {
            return false;
        }

        self::$possibleGroups = self::loadPossibleGroups();
        return self::loadPerson($id);
    }

    private static function reset(): void
    {
        self::$id = '';
        self::$salutation = '';
        self::$title = '';
        self::$prefix = '';
        self::$firstName = '';
        self::$suffix = '';
        self::$lastName = '';

        self::$group = '';
        self::$offices = [];
        self::$possibleGroups = [];

        self::$isLoggedIn = false;
    }

    /*
     * Groups whose members may log in; deceased and former members are excluded
     */
    /**
     * @return list<int|float|string|null>
     */
    private static function loadPossibleGroups(): array
    {
        $groups = [];

        $stmt = LibDb::prepare('SELECT bezeichnung FROM base_gruppe');
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['bezeichnung'] != 'T' && $row['bezeichnung'] != 'X' && $row['bezeichnung'] != 'V') {
                $groups[] = $row['bezeichnung'];
            }
        }

        return $groups;
    }

    /*
    * Loads name, group and offices of a person; requires the possible groups to be loaded
    */
    private static function loadPerson(int|string $id): bool
    {
        $stmt = LibDb::prepare('SELECT id, anrede, titel, praefix, vorname, suffix, gruppe, name FROM base_person WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || !in_array($row['gruppe'], self::$possibleGroups)) {
            return false;
        }

        self::$id = LibValue::id($row['id']);
        self::$salutation = LibValue::text($row['anrede']);
        self::$title = LibValue::text($row['titel']);
        self::$prefix = LibValue::text($row['praefix']);
        self::$firstName = LibValue::text($row['vorname']);
        self::$suffix = LibValue::text($row['suffix']);
        self::$lastName = LibValue::text($row['name']);
        self::$group = LibValue::text($row['gruppe']);
        self::$offices = self::loadOffices(LibValue::id($row['id']));

        self::$isLoggedIn = true;
        return true;
    }

    /** @return list<string> */
    private static function loadOffices(int|string|null $personId): array
    {
        $offices = [];

        // Offices in the current and the following semester
        $possibleOffices = LibSecurityManager::getPossibleOffices();

        $stmt = LibDb::prepare('SELECT ' . implode(', ', $possibleOffices) . ' FROM base_semester WHERE semester=:semester OR semester=:semester_next');
        $stmt->bindValue(':semester', LibTime::getSemesterName());
        $stmt->bindValue(':semester_next', LibTime::getFollowingSemesterName());
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            foreach ($possibleOffices as $office) {
                if (isset($row[$office]) && $row[$office] == $personId) {
                    $offices[] = $office;
                }
            }
        }

        // The most recent internetwart of the last 20 semesters keeps the office
        $previousSemesters = [];
        $semesterIterator = LibTime::getSemesterName();

        for ($i = 0; $i < 20; $i++) {
            $semesterIterator = LibTime::getPreviousSemesterNameOfSemester($semesterIterator);
            $previousSemesters[] = $semesterIterator;
        }

        $placeholders = implode(', ', array_fill(0, count($previousSemesters), '?'));
        $stmt = LibDb::prepare('SELECT semester, internetwart FROM base_semester WHERE semester IN (' . $placeholders . ')');
        $stmt->execute($previousSemesters);

        $internetwartBySemester = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $internetwartBySemester[LibValue::string($row['semester'])] = $row['internetwart'];
        }

        foreach ($previousSemesters as $semester) {
            if (!empty($internetwartBySemester[$semester])) {
                if ($internetwartBySemester[$semester] == $personId) {
                    $offices[] = 'internetwart';
                }

                break;
            }
        }

        // Remove offices held in several semesters
        return array_values(array_unique($offices));
    }

    public static function encryptPassword(string $password): string
    {
        $hasher = new \phpass\PasswordHash(12, false);

        // phpass declares no types; HashPassword() returns a string, '*' on failure
        return LibValue::string($hasher->HashPassword($password));
    }

    public static function savePassword(int|string|null $id, mixed $password, ?bool $quiet = false, ?bool $checkIsValidPassword = true): bool
    {
        // 1. Validate the person id
        if (!LibString::isDigits($id)) {
            return false;
        }

        // 2. Validate the password
        $password = trim(LibValue::string($password));

        // a. Empty password
        if ($password == '') {
            if (!$quiet) {
                LibMessages::addError('Das neue Passwort ist leer.');
            }

            return false;
        }

        // b. Too weak password
        if ($checkIsValidPassword) {
            if (!self::isValidPassword($password)) {
                if (!$quiet) {
                    LibMessages::addError('Das neue Passwort ist nicht komplex genug. ' . self::getPasswordRequirements());
                }

                return false;
            }
        }

        // 3. Hash the password
        $hash = self::encryptPassword($password);

        // 4. Save the hash
        $stmt = LibDb::prepare('UPDATE base_person SET password_hash = :password_hash WHERE id = :id');
        $stmt->bindValue(':password_hash', $hash);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        if (!$quiet) {
            LibMessages::addNotification('Das Passwort wurde gespeichert.');
        }

        return true;
    }

    public static function checkPassword(mixed $password, mixed $hash): bool
    {
        $password = trim(LibValue::string($password));
        $hash = trim(LibValue::string($hash));

        // Bcrypt via phpass
        if ($password != '' && $hash != '') {
            $hasher = new \phpass\PasswordHash(12, false);
            return $hasher->CheckPassword($password, $hash) === true;
        }

        return false;
    }

    public static function checkPasswordForPerson(int|string|null $id, mixed $password): bool
    {
        if (!LibString::isDigits($id)) {
            return false;
        }

        $stmt = LibDb::prepare('SELECT password_hash FROM base_person WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return false;
        }

        return self::checkPassword($password, $row['password_hash']);
    }

    public static function isValidPassword(mixed $password): int|false
    {
        // Min 1 digit, min 1 lowercase letter, min 1 uppercase letter, no space, min 10 characters
        return preg_match("/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?!.*\s).{10,}$/", trim(LibValue::string($password)));
    }

    public static function getPasswordRequirements(): string
    {
        return 'Das Passwort muss aus mindestens 10 Zeichen bestehen, mit mindestens einer Ziffer, mindestens einem Kleinbuchstaben und mindestens einem Großbuchstaben. Leerzeichen sind nicht erlaubt.';
    }

    // -------------------------------------------------------------------------

    public static function getId(): int|string|null
    {
        return self::$id;
    }

    public static function getSalutation(): ?string
    {
        return self::$salutation;
    }

    public static function getTitle(): ?string
    {
        return self::$title;
    }

    public static function getFirstName(): ?string
    {
        return self::$firstName;
    }

    public static function getPrefix(): ?string
    {
        return self::$prefix;
    }

    public static function getLastName(): ?string
    {
        return self::$lastName;
    }

    public static function getSuffix(): ?string
    {
        return self::$suffix;
    }

    public static function getGroup(): ?string
    {
        return self::$group;
    }

    /** @return list<string> */
    public static function getOffices(): array
    {
        return self::$offices;
    }

    public static function isLoggedin(): bool
    {
        if (self::$isLoggedIn && LibString::isDigits(self::$id)
                && self::$id > 0 && self::$group != ''
                && in_array(self::$group, self::$possibleGroups)) {
            return true;
        } else {
            return false;
        }
    }
}

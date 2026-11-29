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
    * Logs in a person whose identity another method has already verified, a passkey or a login
    * link, and logs the action. Fails for a person in a group that may not log in. There is no
    * login with password; the column base_person.password_hash is no longer used.
    */
    public static function loginVerifiedPerson(int|string $id, int $action): bool
    {
        self::reset();
        self::$possibleGroups = self::loadPossibleGroups();

        if (!self::loadPerson($id)) {
            return false;
        }

        self::log($id, $action);
        LibPerson::setIntranetActivity($id, 1, 1);
        return true;
    }

    /*
    * Logs in with the token of a login link, which can be used only once
    */
    public static function loginWithToken(mixed $token): bool
    {
        $id = self::getTokenPerson($token, 'login');

        if ($id === null) {
            self::reset();
            LibMessages::addError('Der Anmeldelink ist ungültig oder abgelaufen. Bitte fordere auf der Login-Seite einen neuen an.');
            return false;
        }

        self::deleteTokens($id, 'login');

        // An account with passkeys logs in with a passkey, also with a link sent before the first one
        if (LibPasskey::hasPasskeys($id)) {
            self::reset();
            LibMessages::addError('Für dieses Konto ist ein Passkey hinterlegt. Bitte melde Dich auf der Login-Seite mit Deinem Passkey an.');
            return false;
        }

        return self::loginVerifiedPerson($id, 12);
    }

    /*
    * Starts the session if it is not running yet, e.g. to keep a passkey challenge before login
    */
    public static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /*
    * Keeps the logged-in person in the session, with a new session id against session fixation
    */
    public static function storeInSession(): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION['authPersonId'] = self::$id;
    }

    /*
    * Writes an action of a person to sys_log_intranet, see mod_intranet_log for the codes
    */
    public static function log(int|string $id, int $action): void
    {
        $stmt = LibDb::prepare('INSERT INTO sys_log_intranet (mitglied, aktion, datum, punkte, ipadresse) VALUES (:mitglied, :aktion, NOW(), :punkte, :ipadresse)');
        $stmt->bindValue(':mitglied', $id, PDO::PARAM_INT);
        $stmt->bindValue(':aktion', $action, PDO::PARAM_INT);
        $stmt->bindValue(':punkte', 0, PDO::PARAM_INT);
        $stmt->bindValue(':ipadresse', LibValue::string($_SERVER['REMOTE_ADDR'] ?? ''));
        $stmt->execute();
    }

    /*
    * Creates a single-use token for a person, e.g. for a login link, and returns it.
    * Only its hash is stored, and it replaces earlier tokens of the person for the same purpose.
    */
    public static function createToken(int|string $id, string $purpose, int $lifetime): string
    {
        self::deleteTokens($id, $purpose);

        $token = bin2hex(random_bytes(32));

        $stmt = LibDb::prepare('INSERT INTO sys_auth_token (hash, person, purpose, expires) VALUES (:hash, :person, :purpose, DATE_ADD(NOW(), INTERVAL :lifetime SECOND))');
        $stmt->bindValue(':hash', hash('sha256', $token));
        $stmt->bindValue(':person', $id, PDO::PARAM_INT);
        $stmt->bindValue(':purpose', $purpose);
        $stmt->bindValue(':lifetime', $lifetime, PDO::PARAM_INT);
        $stmt->execute();

        return $token;
    }

    /*
    * Returns the id of the person a valid token belongs to, or null. The person has to be in a
    * group that may log in.
    */
    public static function getTokenPerson(mixed $token, string $purpose): int|string|null
    {
        $token = LibValue::string($token);

        if (preg_match('/^[0-9a-f]{64}$/', $token) !== 1) {
            return null;
        }

        $stmt = LibDb::prepare('SELECT base_person.id, base_person.gruppe FROM sys_auth_token, base_person WHERE sys_auth_token.hash = :hash AND sys_auth_token.purpose = :purpose AND sys_auth_token.expires > NOW() AND base_person.id = sys_auth_token.person');
        $stmt->bindValue(':hash', hash('sha256', $token));
        $stmt->bindValue(':purpose', $purpose);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || !LibString::isDigits($row['id']) || $row['id'] == 0
                || !in_array($row['gruppe'], self::loadPossibleGroups())) {
            return null;
        }

        return LibValue::id($row['id']);
    }

    public static function deleteTokens(int|string $id, string $purpose): void
    {
        $stmt = LibDb::prepare('DELETE FROM sys_auth_token WHERE person = :person AND purpose = :purpose');
        $stmt->bindValue(':person', $id, PDO::PARAM_INT);
        $stmt->bindValue(':purpose', $purpose);
        $stmt->execute();
    }

    public static function deleteExpiredTokens(): void
    {
        LibDb::query('DELETE FROM sys_auth_token WHERE expires IS NULL OR expires < NOW()');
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

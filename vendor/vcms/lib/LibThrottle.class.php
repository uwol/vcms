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

/*
* Delays requests of login links, of passkey options and of e-mail changes for an e-mail address,
* against mail bombing and the probing of e-mail addresses, and messages of the contact and
* registration forms, against spam.
* Requests are counted per e-mail address, per IP address and site-wide. Once a scope exceeds its
* free requests within its window, every further request has to wait 2^n seconds after the
* latest one, up to the cap of the scope. There is no hard lock, so an attacker can delay but not
* lock out a member.
*
* The e-mail address is counted whether an account exists for it or not, so that the delay does
* not reveal which accounts exist. It is stored as a hash only.
*/
class LibThrottle
{
    /*
    * Per purpose and scope: window and cap in seconds, free attempts within the window
    */
    private const LIMITS = [
        'link' => [
            'email' => ['window' => 86400, 'free' => 5, 'cap' => 3600],
            'ip' => ['window' => 86400, 'free' => 20, 'cap' => 3600],
            'site' => ['window' => 3600, 'free' => 60, 'cap' => 60],
        ],
        // Passkey options for an e-mail address, which reveal whether the account has passkeys
        'options' => [
            'email' => ['window' => 86400, 'free' => 10, 'cap' => 3600],
            'ip' => ['window' => 86400, 'free' => 30, 'cap' => 3600],
            'site' => ['window' => 3600, 'free' => 120, 'cap' => 60],
        ],
        // Messages of the contact form, counted per address of the sender, against spam
        'contact' => [
            'email' => ['window' => 86400, 'free' => 5, 'cap' => 3600],
            'ip' => ['window' => 86400, 'free' => 10, 'cap' => 3600],
            'site' => ['window' => 3600, 'free' => 30, 'cap' => 300],
        ],
        // Registration requests, counted per address of the applicant
        'registration' => [
            'email' => ['window' => 86400, 'free' => 3, 'cap' => 3600],
            'ip' => ['window' => 86400, 'free' => 5, 'cap' => 3600],
            'site' => ['window' => 3600, 'free' => 20, 'cap' => 300],
        ],
        // Confirmation links of e-mail changes, counted per new address
        'email_change' => [
            'email' => ['window' => 86400, 'free' => 3, 'cap' => 3600],
            'ip' => ['window' => 86400, 'free' => 10, 'cap' => 3600],
            'site' => ['window' => 3600, 'free' => 60, 'cap' => 60],
        ],
    ];

    /*
    * Attempts older than the longest window are no longer needed
    */
    private const RETENTION = 86400;

    /*
    * Seconds until the next attempt is allowed, 0 if it is allowed now
    */
    public static function getDelay(string $purpose, string $email): int
    {
        $delay = 0;

        foreach (self::LIMITS[$purpose] ?? [] as $scope => $limit) {
            $sql = 'SELECT COUNT(*) AS number, TIMESTAMPDIFF(SECOND, MAX(created), NOW()) AS elapsed FROM sys_auth_attempt WHERE purpose = :purpose AND created > DATE_SUB(NOW(), INTERVAL :window SECOND)';

            if ($scope == 'email') {
                $sql .= ' AND email_hash = :email_hash';
            } elseif ($scope == 'ip') {
                $sql .= ' AND ip = :ip';
            }

            $stmt = LibDb::prepare($sql);
            $stmt->bindValue(':purpose', $purpose);
            $stmt->bindValue(':window', $limit['window'], PDO::PARAM_INT);

            if ($scope == 'email') {
                $stmt->bindValue(':email_hash', self::hashEmail($email));
            } elseif ($scope == 'ip') {
                $stmt->bindValue(':ip', self::getIp());
            }

            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($row)) {
                continue;
            }

            $count = LibValue::int($row['number']);
            $elapsed = LibValue::int($row['elapsed']);

            if ($count >= $limit['free']) {
                $wait = (int) min(pow(2, min($count - $limit['free'], 30)), $limit['cap']);
                $delay = max($delay, $wait - $elapsed);
            }
        }

        return $delay;
    }

    public static function record(string $purpose, string $email): void
    {
        $stmt = LibDb::prepare('INSERT INTO sys_auth_attempt (purpose, email_hash, ip, created) VALUES (:purpose, :email_hash, :ip, NOW())');
        $stmt->bindValue(':purpose', $purpose);
        $stmt->bindValue(':email_hash', self::hashEmail($email));
        $stmt->bindValue(':ip', self::getIp());
        $stmt->execute();
    }

    public static function clean(): void
    {
        $stmt = LibDb::prepare('DELETE FROM sys_auth_attempt WHERE created IS NULL OR created < DATE_SUB(NOW(), INTERVAL :retention SECOND)');
        $stmt->bindValue(':retention', self::RETENTION, PDO::PARAM_INT);
        $stmt->execute();
    }

    /*
    * The delay as German text for messages
    */
    public static function formatDelay(int $seconds): string
    {
        if ($seconds == 1) {
            return '1 Sekunde';
        }

        if ($seconds < 120) {
            return $seconds . ' Sekunden';
        }

        return (int) ceil($seconds / 60) . ' Minuten';
    }

    private static function hashEmail(string $email): string
    {
        return hash('sha256', trim(strtolower($email)));
    }

    private static function getIp(): string
    {
        return LibValue::string($_SERVER['REMOTE_ADDR'] ?? '');
    }
}

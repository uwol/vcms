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

namespace vcms\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use vcms\LibMail;

/*
* LibMail::diagnose() turns the error of PHPMailer and the SMTP dialogue into a German hint at the
* setting to change. The errors are those that PHPMailer and PHP give for each cause.
*/
final class LibMailTest extends TestCase
{
    /** @return array<string, array{string, string, string, string}> */
    public static function diagnoseProvider(): array
    {
        return [
            'no host' => ['', 'SMTP Error: Could not connect to SMTP host.', '', 'kein SMTP-Server eingetragen'],
            'invalid sender' => ['smtp.example.org', 'Invalid address:  (From): kontakt', '', 'Absenderadresse "kontakt@example.net" ist ungültig'],
            'invalid host' => ['https://smtp.example.org', 'SMTP Error: Could not connect to SMTP host.', 'Invalid host: https://smtp.example.org', 'ist ungültig'],
            'dns' => ['smtp.exmaple.org', 'SMTP Error: Could not connect to SMTP host. Failed to connect to server', 'Connection failed. Error #2: stream_socket_client(): php_network_getaddresses: getaddrinfo for smtp.exmaple.org failed: Name or service not known', 'lässt sich nicht auflösen'],
            'refused' => ['smtp.example.org', 'SMTP Error: Could not connect to SMTP host. Failed to connect to server', 'SMTP ERROR: Failed to connect to server: Connection refused (111)', 'lehnt die Verbindung ab'],
            'timeout' => ['smtp.example.org', 'SMTP Error: Could not connect to SMTP host. Failed to connect to server', 'SMTP ERROR: Failed to connect to server: Connection timed out (110)', 'antwortet nicht'],
            'wrong encryption' => ['smtp.example.org', 'SMTP Error: Could not connect to SMTP host. Failed to connect to server', 'Connection failed. Error #2: stream_socket_client(): SSL operation failed with code 1. OpenSSL Error messages: error:0A00010B:SSL routines::wrong version number', 'andere Verschlüsselung'],
            'certificate' => ['mail.verein.de', 'SMTP Error: Could not connect to SMTP host. Connection failed. stream_socket_enable_crypto(): Peer certificate CN=`*.hoster.de\' did not match expected CN=`mail.verein.de\'', '', 'Zertifikat'],
            'no auth offered' => ['smtp.example.org', 'SMTP Error: Could not authenticate. Authentication is not allowed at this stage', '', 'bietet keine Anmeldung an'],
            'wrong password' => ['smtp.example.org', 'SMTP Error: Could not authenticate.', 'SERVER -> CLIENT: 535 5.7.8 Error: authentication failed', 'Benutzername oder Passwort abgelehnt'],
            'wrong password after a greeting with timeout' => ['smtp.example.org', 'SMTP Error: Could not authenticate.', "SERVER -> CLIENT: 220 mx.example.org ESMTP ready, idle timeout 300s\nCLIENT -> SERVER: EHLO example.net\nSERVER -> CLIENT: 535 5.7.8 Error: authentication failed", 'Benutzername oder Passwort abgelehnt'],
            'silent server' => ['smtp.example.org', 'SMTP Error: Could not connect to SMTP host.', "SERVER -> CLIENT: \nCLIENT -> SERVER: EHLO example.net\nSERVER -> CLIENT: ", 'antwortet nicht'],
            'sender rejected' => ['smtp.example.org', 'The following From address failed: kontakt@example.net : MAIL FROM command failed,Sender address rejected: not owned by user,553', '', 'akzeptiert die Absenderadresse'],
            'recipient rejected' => ['smtp.example.org', 'SMTP Error: The following recipients failed: a@example.com: Relay access denied', '', 'lehnt den Empfänger ab'],
            'data rejected' => ['smtp.example.org', 'SMTP Error: data not accepted.', 'SERVER -> CLIENT: 554 5.7.1 Message rejected as spam', 'nach der Übertragung abgelehnt'],
            'unknown' => ['smtp.example.org', 'Something unexpected', '', 'nicht automatisch erkennen'],
        ];
    }

    #[DataProvider('diagnoseProvider')]
    public function testDiagnose(string $host, string $error, string $dialogue, string $expected): void
    {
        self::assertStringContainsString($expected, LibMail::diagnose($error, $dialogue, $host, 587, 'kontakt@example.net'));
    }

    public function testDiagnoseNamesHostAndPort(): void
    {
        self::assertStringContainsString('smtp.example.org auf Port 465', LibMail::diagnose('SMTP Error: Could not authenticate.', '', 'smtp.example.org', 465, ''));
    }
}

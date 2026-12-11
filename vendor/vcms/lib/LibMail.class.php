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

class LibMail
{
    // Seconds a test mail waits for each answer of the SMTP server
    public const TEST_TIMEOUT = 10;

    // Seconds a request with a test mail may run, enough for a timeout of every SMTP command
    public const TEST_TIME_LIMIT = 120;

    public static function createPHPMailer(?string $fromName = ''): \PHPMailer\PHPMailer\PHPMailer
    {
        $port = LibGenericStorage::loadValue('base_core', 'smtp_port');

        $mail = new \PHPMailer\PHPMailer\PHPMailer();
        $mail->setFrom(LibSystemConfig::get()->emailInfo, (string) $fromName);
        $mail->CharSet = 'UTF-8';

        $mail->isSMTP();
        $mail->SMTPAuth = true;
        $mail->Host = LibValue::string(LibGenericStorage::loadValue('base_core', 'smtp_host'));

        // Without a configured port PHPMailer keeps its default, as it did for the former null
        if ($port !== null && $port !== '') {
            $mail->Port = LibValue::int($port);
        }

        $mail->Username = LibValue::string(LibGenericStorage::loadValue('base_core', 'smtp_username'));
        $mail->Password = LibValue::string(LibGenericStorage::loadValue('base_core', 'smtp_password'));

        if ($port == 465) {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($port == 587) {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        return $mail;
    }

    /*
    * Sends the mail. A failure goes to the PHP error log and is kept as the latest mail error, which
    * the Internetwart sees on the intranet home also where the hoster does not show the log. The
    * page of the visitor learns nothing beyond the result, as the error may name the recipient.
    */
    public static function send(\PHPMailer\PHPMailer\PHPMailer $mail, string $purpose): bool
    {
        if ($mail->send()) {
            if (LibGenericStorage::loadValue('base_core', 'mail_error') != '') {
                LibGenericStorage::saveValue('base_core', 'mail_error', '');
            }

            return true;
        }

        error_log('VCMS: The mail "' . $purpose . '" could not be sent: ' . $mail->ErrorInfo);
        LibGenericStorage::saveValue('base_core', 'mail_error', date('d.m.Y H:i') . ' (' . $purpose . '): ' . $mail->ErrorInfo);

        return false;
    }

    /*
    * Sends a test mail and returns the SMTP dialogue, which lets the Internetwart see why mails
    * fail. Only for the Internetwart and only to their own address: the dialogue contains the
    * whole mail, which in other mails may be a login link.
    */
    /** @return array{sent: bool, error: string, diagnosis: string, dialogue: string} */
    public static function sendTest(string $email): array
    {
        $dialogue = '';

        $mail = self::createPHPMailer();

        // PHPMailer waits 300 seconds for each answer by default, longer than PHP runs a request, so
        // that a blocked port would end the page without any message. The limit applies to each
        // answer, so the request gets time for several; hosters that forbid this keep their limit.
        $mail->Timeout = self::TEST_TIMEOUT;
        @set_time_limit(self::TEST_TIME_LIMIT);
        $mail->SMTPDebug = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
        $mail->Debugoutput = function (string $line) use (&$dialogue): void {
            $dialogue .= rtrim($line) . PHP_EOL;
        };

        $mail->addAddress($email);
        $mail->Subject = '[' . LibSystemConfig::get()->verbindungName . '] Test-E-Mail';
        $mail->Body = 'Diese Test-E-Mail wurde auf ' . LibGlobal::getSiteUrl() . ' verschickt. Der E-Mail-Versand funktioniert.';

        $sent = self::send($mail, 'Test-E-Mail');

        return [
            'sent' => $sent,
            'error' => $sent ? '' : $mail->ErrorInfo,
            'diagnosis' => $sent ? '' : self::diagnose($mail->ErrorInfo, $dialogue, $mail->Host, $mail->Port, $mail->From),
            'dialogue' => $dialogue,
        ];
    }

    /*
    * Explains in German why a mail failed, from the error of PHPMailer and the SMTP dialogue, so
    * that the Internetwart learns which setting to change without reading the protocol
    */
    public static function diagnose(string $error, string $dialogue, string $host, int $port, string $from): string
    {
        // The dialogue also holds the mail and the positive answers of the server, whose free text
        // (e.g. "idle timeout 300s" in a greeting) must not be taken for a cause
        $lines = array_filter(explode(PHP_EOL, $dialogue), fn(string $line): bool => preg_match('/^(CLIENT -> SERVER|SERVER -> CLIENT: [23]\d\d|[23]\d\d[ -])/', $line) !== 1);
        $text = $error . PHP_EOL . implode(PHP_EOL, $lines);
        $server = 'Der SMTP-Server ' . $host . ' auf Port ' . $port;

        if (trim($host) == '') {
            return 'Es ist kein SMTP-Server eingetragen.';
        }

        if (stripos($text, 'Invalid address') !== false && stripos($text, '(From)') !== false) {
            return 'Die Absenderadresse "' . $from . '" ist ungültig. Sie steht als emailInfo in custom/systemconfig.php.';
        }

        if (stripos($text, 'extension missing') !== false) {
            return 'Dem PHP des Servers fehlt die Erweiterung openssl, die für eine verschlüsselte Verbindung nötig ist. Sie muss beim Hoster aktiviert werden.';
        }

        if (stripos($text, 'Invalid host') !== false) {
            return 'Der Name des SMTP-Servers "' . $host . '" ist ungültig. Er wird ohne Protokoll und ohne Port angegeben, z. B. smtp.example.org.';
        }

        if (preg_match('/getaddrinfo|Name or service not known|nodename nor servname|No address associated|Temporary failure in name resolution|No such host/i', $text) === 1) {
            return 'Der Name des SMTP-Servers "' . $host . '" lässt sich nicht auflösen. Ist er richtig geschrieben?';
        }

        if (preg_match('/Connection refused/i', $text) === 1) {
            return $server . ' lehnt die Verbindung ab. Meist ist der Port falsch: üblich sind 587 (STARTTLS) und 465 (SSL).';
        }

        // A server that stays silent shows as an empty answer, as PHPMailer logs read timeouts only at its lowest level
        if (preg_match('/timed[ -]out|stream timeout|^SERVER -> CLIENT:\s*$/im', $text) === 1) {
            return $server . ' antwortet nicht. Entweder sind Server oder Port falsch, oder der Hoster sperrt ausgehende Verbindungen auf diesem Port; das lässt sich nur beim Hoster klären. Üblich sind die Ports 587 (STARTTLS) und 465 (SSL).';
        }

        if (preg_match('/wrong version number|unknown protocol|SSL routines|SSL operation failed|Unable to set private key/i', $text) === 1
                && preg_match('/certificate/i', $text) !== 1) {
            return $server . ' spricht eine andere Verschlüsselung als erwartet. Port 465 verschlüsselt von Anfang an (SSL), Port 587 erst nach dem Befehl STARTTLS. Passt der Port zum Server?';
        }

        if (preg_match('/certificate|peer name|CN=/i', $text) === 1) {
            return 'Das Zertifikat des SMTP-Servers ist ungültig oder passt nicht zum Namen "' . $host . '". Bitte den Servernamen eintragen, auf den das Zertifikat ausgestellt ist; das ist oft der Name des Hosters, nicht der eigenen Domain.';
        }

        if (preg_match('/Authentication is not allowed|not support authentication|AUTH.*not (available|supported)/i', $text) === 1) {
            return $server . ' bietet keine Anmeldung an. Häufig ist das ein Port ohne Verschlüsselung wie 25; Port 587 oder 465 versuchen.';
        }

        if (stripos($text, 'Could not authenticate') !== false || preg_match('/\b535\b/', $text) === 1) {
            return $server . ' hat Benutzername oder Passwort abgelehnt. Bitte beide prüfen; manche Anbieter wie Gmail oder Microsoft 365 verlangen ein eigenes App-Passwort.';
        }

        if (stripos($text, 'From address failed') !== false) {
            return $server . ' akzeptiert die Absenderadresse "' . $from . '" nicht. Sie muss meist zum SMTP-Konto gehören und steht als emailInfo in custom/systemconfig.php.';
        }

        if (stripos($text, 'recipients failed') !== false) {
            return $server . ' lehnt den Empfänger ab. Ist die Adresse richtig, und darf das Konto an fremde Domains senden?';
        }

        if (stripos($text, 'data not accepted') !== false) {
            return $server . ' hat die E-Mail nach der Übertragung abgelehnt, etwa wegen einer Spam- oder Absenderprüfung. Die Antwort des Servers steht im Protokoll.';
        }

        if (preg_match('/connect\(\) failed|Could not connect|Failed to connect/i', $text) === 1) {
            return 'Zum SMTP-Server ' . $host . ' auf Port ' . $port . ' ließ sich keine Verbindung aufbauen. Server und Port prüfen; üblich sind 587 (STARTTLS) und 465 (SSL).';
        }

        return 'Die Ursache ließ sich nicht automatisch erkennen. Das Protokoll unten zeigt die Antworten des Servers.';
    }

    /*
    * Returns the result of a test mail as text: whether the SMTP server accepted it, and if not, why
    */
    /** @param array{sent: bool, error: string, diagnosis: string, dialogue: string} $test */
    public static function getTestMessage(array $test, string $email): string
    {
        if ($test['sent']) {
            return 'Versand erfolgreich: Der SMTP-Server hat die Test-E-Mail an ' . $email . ' angenommen. Kommt sie nicht an, liegt das nicht an den SMTP-Einstellungen: Spam-Ordner prüfen, und den Hoster nach SPF und DKIM für die Absenderadresse fragen.';
        }

        return 'Versand fehlgeschlagen: ' . $test['diagnosis'] . ' Fehlermeldung: ' . $test['error'];
    }

    /*
    * Prints the SMTP dialogue of a test mail. Also used by the installer, which runs without login.
    */
    public static function printProtocol(string $dialogue): void
    {
        if (trim($dialogue) == '') {
            return;
        }

        $lines = array_map([LibString::class, 'protectXSS'], explode(PHP_EOL, trim($dialogue)));

        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Protokoll der Verbindung zum SMTP-Server</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p class="text-sm font-mono break-all">' . implode('<br />', $lines) . '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }
}

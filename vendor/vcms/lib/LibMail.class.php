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
    /** @return array{sent: bool, error: string, dialogue: string} */
    public static function sendTest(string $email): array
    {
        $dialogue = '';

        $mail = self::createPHPMailer();
        $mail->SMTPDebug = \PHPMailer\PHPMailer\SMTP::DEBUG_SERVER;
        $mail->Debugoutput = function (string $line) use (&$dialogue): void {
            $dialogue .= rtrim($line) . PHP_EOL;
        };

        $mail->addAddress($email);
        $mail->Subject = '[' . LibSystemConfig::get()->verbindungName . '] Test-E-Mail';
        $mail->Body = 'Diese Test-E-Mail wurde auf ' . LibGlobal::getSiteUrl() . ' in der Konfiguration verschickt. Der E-Mail-Versand funktioniert.';

        $sent = self::send($mail, 'Test-E-Mail');

        return ['sent' => $sent, 'error' => $sent ? '' : $mail->ErrorInfo, 'dialogue' => $dialogue];
    }
}

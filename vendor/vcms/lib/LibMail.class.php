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
        $smtpPort = LibGenericStorage::loadValue('base_core', 'smtp_port');

        $mail = new \PHPMailer\PHPMailer\PHPMailer();
        $mail->setFrom(LibSystemConfig::get()->emailInfo, (string) $fromName);
        $mail->CharSet = 'UTF-8';

        $mail->isSMTP();
        $mail->SMTPAuth = true;
        $mail->Host = LibValue::string(LibGenericStorage::loadValue('base_core', 'smtp_host'));

        // Without a configured port PHPMailer keeps its default, as it did for the former null
        if ($smtpPort !== null && $smtpPort !== '') {
            $mail->Port = LibValue::int($smtpPort);
        }

        $mail->Username = LibValue::string(LibGenericStorage::loadValue('base_core', 'smtp_username'));
        $mail->Password = LibValue::string(LibGenericStorage::loadValue('base_core', 'smtp_password'));

        if ($smtpPort == 465) {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($smtpPort == 587) {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        if (LibGenericStorage::loadValue('base_core', 'smtp_debug') == '1') {
            $mail->SMTPDebug = 2;
            $mail->Debugoutput = 'html';
        }

        return $mail;
    }
}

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

use lbuchs\WebAuthn\WebAuthn;
use lbuchs\WebAuthn\WebAuthnException;
use PDO;

/*
* Passkeys (WebAuthn) as login without password, verified with lbuchs/WebAuthn.
*
* Passkeys are discoverable credentials with user verification, so that the browser offers the
* passkeys of the site without an e-mail address and the device checks fingerprint, face or PIN.
* The relying party is the host of the site URL. Attestation is not requested, as the site does
* not restrict the authenticator models. Binary values travel base64url-encoded between browser
* and server; the challenge of a ceremony is kept in the session and can be used only once.
*/
class LibPasskey
{
    /*
    * Seconds for a ceremony, also the lifetime of its challenge; longer for login, as the
    * passkey autofill waits on the login page until a passkey is chosen
    */
    private const TIMEOUT = 120;

    private const LOGIN_TIMEOUT = 600;

    private const SESSION_KEY = 'passkeyChallenge';

    public static function isAvailable(): bool
    {
        return self::getRelyingPartyId() != '';
    }

    /*
    * Options for navigator.credentials.create() to add a passkey to the account of a person
    */
    public static function getRegistrationOptions(int|string $id): \stdClass
    {
        $stmt = LibDb::prepare('SELECT email FROM base_person WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $email = LibValue::string(LibDb::fetchValue($stmt, 'email'));

        $webAuthn = self::createWebAuthn();
        $options = $webAuthn->getCreateArgs((string) $id, $email, LibPerson::getNameString($id, 0), self::TIMEOUT, 'required', 'required', null, self::getCredentialIds($id));
        self::storeChallenge($webAuthn->getChallenge()->getBinaryString(), 'register', $id, self::TIMEOUT);

        return $options;
    }

    /*
    * Verifies the response of navigator.credentials.create() and saves the passkey; returns an
    * error message, or null on success
    */
    public static function register(int|string $id, mixed $clientDataJson, mixed $attestationObject, mixed $name): ?string
    {
        $challenge = self::takeChallenge('register', $id);

        if ($challenge === null) {
            return 'Die Anfrage ist abgelaufen. Bitte versuche es erneut.';
        }

        $clientDataJson = self::decode($clientDataJson);

        if (!self::isValidOrigin($clientDataJson)) {
            return 'Der Passkey gehört nicht zu dieser Seite.';
        }

        try {
            $data = self::createWebAuthn()->processCreate($clientDataJson, self::decode($attestationObject), $challenge, true, true, false);
        } catch (WebAuthnException $e) {
            error_log('VCMS: A passkey could not be registered: ' . $e->getMessage());
            return 'Der Passkey konnte nicht angelegt werden.';
        }

        $credentialId = LibValue::string($data->credentialId);
        $publicKey = LibValue::string($data->credentialPublicKey);

        if ($credentialId === '' || $publicKey === '') {
            return 'Der Passkey konnte nicht angelegt werden.';
        }

        if (self::findPasskey($credentialId) !== null) {
            return 'Dieser Passkey ist bereits angelegt.';
        }

        // At most 100 characters, counted as Unicode characters
        $name = preg_match('/^.{0,100}/su', trim(LibValue::string($name)), $matches) === 1 ? $matches[0] : '';

        if ($name == '') {
            $name = 'Passkey vom ' . date('d.m.Y');
        }

        $stmt = LibDb::prepare('INSERT INTO sys_auth_passkey (person, credential_hash, credential_id, public_key, sign_count, name, created) VALUES (:person, :credential_hash, :credential_id, :public_key, :sign_count, :name, NOW())');
        $stmt->bindValue(':person', $id, PDO::PARAM_INT);
        $stmt->bindValue(':credential_hash', hash('sha256', $credentialId));
        $stmt->bindValue(':credential_id', self::encode($credentialId));
        $stmt->bindValue(':public_key', $publicKey);
        $stmt->bindValue(':sign_count', LibValue::int($data->signatureCounter), PDO::PARAM_INT);
        $stmt->bindValue(':name', $name);
        $stmt->execute();

        LibAuth::log($id, 8);
        return null;
    }

    /*
    * Options for navigator.credentials.get() to log in with a passkey; without allowed
    * credentials, so that the browser offers all passkeys of the site
    */
    public static function getLoginOptions(): \stdClass
    {
        $webAuthn = self::createWebAuthn();
        $options = $webAuthn->getGetArgs([], self::LOGIN_TIMEOUT, true, true, true, true, true, 'required');
        self::storeChallenge($webAuthn->getChallenge()->getBinaryString(), 'login', null, self::LOGIN_TIMEOUT);

        return $options;
    }

    /*
    * Verifies the response of navigator.credentials.get() and logs in the owner of the passkey
    */
    public static function login(mixed $credentialId, mixed $clientDataJson, mixed $authenticatorData, mixed $signature, mixed $userHandle): bool
    {
        $challenge = self::takeChallenge('login', null);
        $passkey = self::findPasskey(self::decode($credentialId));

        if ($challenge === null || $passkey === null) {
            return false;
        }

        $person = LibValue::id($passkey['person']) ?? 0;
        $userHandle = self::decode($userHandle);
        $clientDataJson = self::decode($clientDataJson);
        $authenticatorData = self::decode($authenticatorData);

        // The user handle, if the authenticator returns it, is the id of the person the passkey was created for
        $isValid = ($userHandle === '' || $userHandle === (string) $person) && self::isValidOrigin($clientDataJson);
        $webAuthn = self::createWebAuthn();

        if ($isValid) {
            try {
                $isValid = $webAuthn->processGet($clientDataJson, $authenticatorData, self::decode($signature), LibValue::string($passkey['public_key']), $challenge, LibValue::int($passkey['sign_count']), true, true) === true;
            } catch (WebAuthnException $e) {
                error_log('VCMS: A passkey login failed: ' . $e->getMessage());
                $isValid = false;
            }
        }

        if (!$isValid || !LibAuth::loginVerifiedPerson($person, 6)) {
            LibAuth::log($person, 7);
            return false;
        }

        $stmt = LibDb::prepare('UPDATE sys_auth_passkey SET sign_count = :sign_count, last_used = NOW() WHERE id = :id');
        $stmt->bindValue(':sign_count', $webAuthn->getSignatureCounter() ?? LibValue::int($passkey['sign_count']), PDO::PARAM_INT);
        $stmt->bindValue(':id', $passkey['id'], PDO::PARAM_INT);
        $stmt->execute();

        return true;
    }

    /**
     * The passkeys of a person, newest first
     *
     * @return list<array<string, int|float|string|null>>
     */
    public static function getPasskeys(int|string $id): array
    {
        $stmt = LibDb::prepare('SELECT id, name, created, last_used FROM sys_auth_passkey WHERE person = :person ORDER BY created DESC, id DESC');
        $stmt->bindValue(':person', $id, PDO::PARAM_INT);
        $stmt->execute();

        $passkeys = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $passkeys[] = $row;
        }

        return $passkeys;
    }

    /*
    * Deletes a passkey of a person; a passkey of another person is left untouched
    */
    public static function deletePasskey(int|string $id, mixed $passkeyId): bool
    {
        if (!LibString::isDigits($passkeyId)) {
            return false;
        }

        $stmt = LibDb::prepare('DELETE FROM sys_auth_passkey WHERE id = :id AND person = :person');
        $stmt->bindValue(':id', $passkeyId, PDO::PARAM_INT);
        $stmt->bindValue(':person', $id, PDO::PARAM_INT);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            return false;
        }

        LibAuth::log($id, 9);
        return true;
    }

    private static function createWebAuthn(): WebAuthn
    {
        return new WebAuthn(LibSystemConfig::get()->verbindungName, self::getRelyingPartyId(), ['none'], true);
    }

    private static function getRelyingPartyId(): string
    {
        return strtolower(LibValue::string(LibGlobal::getSiteUrlHost()));
    }

    /*
    * The origin of the browser has to be the host of the relying party or one of its subdomains,
    * via https or on localhost. lbuchs/WebAuthn only compares the end of the host, without the
    * dot before the relying party.
    */
    private static function isValidOrigin(string $clientDataJson): bool
    {
        $clientData = json_decode($clientDataJson, true);

        if (!is_array($clientData) || !is_string($clientData['origin'] ?? null)) {
            return false;
        }

        $scheme = parse_url($clientData['origin'], PHP_URL_SCHEME);
        $host = strtolower((string) parse_url($clientData['origin'], PHP_URL_HOST));
        $relyingPartyId = self::getRelyingPartyId();

        if ($relyingPartyId == '' || ($scheme !== 'https' && $relyingPartyId !== 'localhost')) {
            return false;
        }

        return $host === $relyingPartyId || str_ends_with($host, '.' . $relyingPartyId);
    }

    /**
     * Ids of the passkeys of a person, binary, so that a device does not create a second passkey
     *
     * @return list<string>
     */
    private static function getCredentialIds(int|string $id): array
    {
        $stmt = LibDb::prepare('SELECT credential_id FROM sys_auth_passkey WHERE person = :person');
        $stmt->bindValue(':person', $id, PDO::PARAM_INT);
        $stmt->execute();

        $ids = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $ids[] = self::decode($row['credential_id']);
        }

        return $ids;
    }

    /**
     * @return array<string, int|float|string|null>|null
     */
    private static function findPasskey(string $credentialId): ?array
    {
        if ($credentialId === '') {
            return null;
        }

        $stmt = LibDb::prepare('SELECT id, person, public_key, sign_count FROM sys_auth_passkey WHERE credential_hash = :credential_hash');
        $stmt->bindValue(':credential_hash', hash('sha256', $credentialId));
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    private static function storeChallenge(string $challenge, string $purpose, int|string|null $id, int $lifetime): void
    {
        LibAuth::startSession();

        $_SESSION[self::SESSION_KEY] = [
            'challenge' => base64_encode($challenge),
            'purpose' => $purpose,
            'person' => (string) $id,
            'expires' => time() + $lifetime,
        ];
    }

    /*
    * Returns the challenge of the running ceremony and removes it from the session, so that it
    * cannot be used again; null if there is none for the purpose and person or it has expired
    */
    private static function takeChallenge(string $purpose, int|string|null $id): ?string
    {
        $stored = LibValue::array($_SESSION[self::SESSION_KEY] ?? null);
        unset($_SESSION[self::SESSION_KEY]);

        if (($stored['purpose'] ?? null) !== $purpose || ($stored['person'] ?? null) !== (string) $id
                || LibValue::int($stored['expires'] ?? 0) < time()) {
            return null;
        }

        $challenge = base64_decode(LibValue::string($stored['challenge'] ?? ''), true);
        return $challenge === false || $challenge === '' ? null : $challenge;
    }

    private static function encode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    /*
    * Decodes a base64url value from the browser; '' for anything else
    */
    private static function decode(mixed $value): string
    {
        $value = LibValue::string($value);

        if (preg_match('/^[A-Za-z0-9_-]*$/', $value) !== 1) {
            return '';
        }

        $binary = base64_decode(strtr($value, '-_', '+/'), true);
        return $binary === false ? '' : $binary;
    }
}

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

use SodiumException;

/*
* Ed25519 signatures of the packages of the VCMS repository. The repository server has no HTTPS,
* so the signature is the only protection against a manipulated package on the way.
*
* A package is signed over its name, its version and the SHA-256 hash of its file, so that neither
* a package of another module nor an older package under a newer version passes. The signature
* file <package>.tar.sig next to the package is JSON: {"version": "15.44", "signature": "<base64>"}.
* The secret key is kept offline by the maintainer and never on the repository server; packages
* are signed with bin/sign-package.
*/
final class LibSignature
{
    /*
    * Public key (base64) that the packages of the repository are verified with. As long as it is
    * empty, every package is rejected.
    */
    public const PUBLIC_KEY = '';

    private const CONTEXT = 'vcms-package-v1';

    /*
    * Returns the content of the signature file of a package
    */
    public static function sign(string $name, string $version, string $file, string $secretKey): string
    {
        $key = base64_decode($secretKey, true);
        $hash = hash_file('sha256', $file);

        if ($key === false || strlen($key) != SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new \InvalidArgumentException('The secret key is not a base64 encoded Ed25519 secret key.');
        }

        if ($hash === false) {
            throw new \InvalidArgumentException('The package ' . $file . ' cannot be read.');
        }

        $signature = sodium_crypto_sign_detached(self::getMessage($name, $version, $hash), $key);

        return (string) json_encode(['version' => $version, 'signature' => base64_encode($signature)], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    }

    /*
    * Returns the signed version of a package, or null if the signature does not match its name and
    * file or cannot be read
    */
    public static function verify(string $name, string $file, ?string $signature, string $publicKey = self::PUBLIC_KEY): ?string
    {
        $key = base64_decode($publicKey, true);

        if ($key === false || strlen($key) != SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return null;
        }

        $json = json_decode((string) $signature, true);

        if (!is_array($json) || !is_string($json['version'] ?? null) || !is_string($json['signature'] ?? null)) {
            return null;
        }

        $version = $json['version'];
        $bytes = base64_decode($json['signature'], true);

        // A version is a number, as the module manager compares versions as floats
        if (preg_match('/^\d+(\.\d+)?$/', $version) !== 1
                || $bytes === false || strlen($bytes) != SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }

        $hash = is_file($file) ? hash_file('sha256', $file) : false;

        if ($hash === false) {
            return null;
        }

        try {
            $valid = sodium_crypto_sign_verify_detached($bytes, self::getMessage($name, $version, $hash), $key);
        } catch (SodiumException $e) {
            return null;
        }

        return $valid ? $version : null;
    }

    /*
    * Returns the public key (base64) of a secret key (base64)
    */
    public static function getPublicKey(string $secretKey): string
    {
        $key = base64_decode($secretKey, true);

        if ($key === false || strlen($key) != SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new \InvalidArgumentException('The secret key is not a base64 encoded Ed25519 secret key.');
        }

        return base64_encode(sodium_crypto_sign_publickey_from_secretkey($key));
    }

    private static function getMessage(string $name, string $version, string $hash): string
    {
        return self::CONTEXT . "\n" . $name . "\n" . $version . "\n" . $hash;
    }
}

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
use vcms\LibSignature;

/*
* Packages of the repository are signed with Ed25519 over their name, version and SHA-256 hash, so
* that a manipulated package, a package under another name and an older package under a newer
* version are rejected
*/
final class LibSignatureTest extends TestCase
{
    private static string $file = '';
    private static string $secretKey = '';
    private static string $publicKey = '';

    public static function setUpBeforeClass(): void
    {
        $pair = sodium_crypto_sign_keypair();
        self::$secretKey = base64_encode(sodium_crypto_sign_secretkey($pair));
        self::$publicKey = base64_encode(sodium_crypto_sign_publickey($pair));

        self::$file = tempnam(sys_get_temp_dir(), 'vcms') ?: '';
        file_put_contents(self::$file, 'package content');
    }

    public static function tearDownAfterClass(): void
    {
        @unlink(self::$file);
    }

    public function testValidSignature(): void
    {
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);

        self::assertSame('1.05', LibSignature::verify('mod_test', self::$file, $signature, self::$publicKey));
    }

    public function testDerivesPublicKey(): void
    {
        self::assertSame(self::$publicKey, LibSignature::getPublicKey(self::$secretKey));
    }

    public function testManipulatedPackage(): void
    {
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);
        $file = tempnam(sys_get_temp_dir(), 'vcms') ?: '';
        file_put_contents($file, 'package content with a backdoor');

        try {
            self::assertNull(LibSignature::verify('mod_test', $file, $signature, self::$publicKey));
        } finally {
            @unlink($file);
        }
    }

    public function testOtherName(): void
    {
        // A signed package of one module must not be installed as another module
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);

        self::assertNull(LibSignature::verify('mod_other', self::$file, $signature, self::$publicKey));
    }

    public function testChangedVersion(): void
    {
        // An old package must not pass for a newer version
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);
        $json = json_decode($signature, true);
        self::assertIsArray($json);
        $json['version'] = '9.99';

        self::assertNull(LibSignature::verify('mod_test', self::$file, (string) json_encode($json), self::$publicKey));
    }

    public function testOtherKey(): void
    {
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);
        $otherKey = base64_encode(sodium_crypto_sign_publickey(sodium_crypto_sign_keypair()));

        self::assertNull(LibSignature::verify('mod_test', self::$file, $signature, $otherKey));
    }

    public function testMissingFile(): void
    {
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);

        self::assertNull(LibSignature::verify('mod_test', self::$file . '.missing', $signature, self::$publicKey));
    }

    /** @return array<string, array{?string}> */
    public static function invalidSignatureProvider(): array
    {
        return [
            'missing' => [null],
            'empty' => [''],
            'no json' => ['<html>Not found</html>'],
            'json list' => ['["1.05"]'],
            'no signature' => ['{"version":"1.05"}'],
            'no version' => ['{"signature":"AAAA"}'],
            'version not numeric' => ['{"version":"1.05; rm","signature":"AAAA"}'],
            'signature not base64' => ['{"version":"1.05","signature":"***"}'],
            'signature too short' => ['{"version":"1.05","signature":"AAAA"}'],
            'signature is an array' => ['{"version":"1.05","signature":["AAAA"]}'],
        ];
    }

    #[DataProvider('invalidSignatureProvider')]
    public function testInvalidSignature(?string $signature): void
    {
        self::assertNull(LibSignature::verify('mod_test', self::$file, $signature, self::$publicKey));
    }

    /** @return array<string, array{string}> */
    public static function invalidPublicKeyProvider(): array
    {
        return [
            // No key configured yet: every package is rejected
            'empty' => [''],
            'not base64' => ['***'],
            'too short' => ['AAAA'],
        ];
    }

    #[DataProvider('invalidPublicKeyProvider')]
    public function testInvalidPublicKey(string $publicKey): void
    {
        $signature = LibSignature::sign('mod_test', '1.05', self::$file, self::$secretKey);

        self::assertNull(LibSignature::verify('mod_test', self::$file, $signature, $publicKey));
    }
}

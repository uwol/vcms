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
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibModuleParser;
use vcms\menu\LibMenuEntry;
use vcms\menu\LibMenuFolder;
use vcms\module\LibModule;

/*
* The manifests of the repository load without errors, and the manifest parser handles incomplete
* entries. Installation modules outside the repository, such as modules/mk_*, are left out.
*/
final class LibModuleParserTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function moduleProvider(): array
    {
        $result = [];
        $root = dirname(__DIR__);

        foreach (['modules/mod_*', 'vendor/vcms/modules/base_*'] as $pattern) {
            foreach (glob($root . '/' . $pattern, GLOB_ONLYDIR) ?: [] as $path) {
                $directory = basename($path);
                $result[$directory] = [$directory, substr($path, strlen($root) + 1)];
            }
        }

        return $result;
    }

    #[DataProvider('moduleProvider')]
    public function testManifestIsValid(string $directory, string $relativePath): void
    {
        $errors = count(LibMessages::getErrors());
        $module = LibModuleParser::parseManifest($directory, $relativePath);

        self::assertInstanceOf(LibModule::class, $module);
        self::assertTrue(LibModuleHandler::validateModule($module));
        self::assertSame([], array_slice(LibMessages::getErrors(), $errors));
        self::assertNotSame('', $module->getName());

        // Modules outside the engine are updated by version, which has to be a number
        if (str_starts_with($relativePath, 'modules/')) {
            self::assertIsNumeric($module->getVersion());
        }
    }

    public function testIdsAreUnique(): void
    {
        $pids = [];
        $iids = [];

        foreach (self::moduleProvider() as [$directory, $relativePath]) {
            $module = LibModuleParser::parseManifest($directory, $relativePath);
            self::assertInstanceOf(LibModule::class, $module);

            // A colliding id silently disables the module that is loaded later
            foreach (array_keys($module->getPages()) as $pid) {
                self::assertArrayNotHasKey($pid, $pids, 'pid ' . $pid . ' of ' . $directory . ' is used by ' . ($pids[$pid] ?? ''));
                $pids[$pid] = $directory;
            }

            foreach (array_keys($module->getIncludes()) as $iid) {
                self::assertArrayNotHasKey($iid, $iids, 'iid ' . $iid . ' of ' . $directory . ' is used by ' . ($iids[$iid] ?? ''));
                $iids[$iid] = $directory;
            }
        }
    }

    public function testPageDefaults(): void
    {
        $page = LibModuleParser::parsePageJson(['pid' => 'test', 'directory' => 'scripts', 'file' => 'test.php']);

        self::assertSame('test', $page->getPid());
        self::assertTrue($page->isContainerEnabled());
        self::assertNull($page->getAccessRestriction());
    }

    public function testAccessRestrictionKeepsAbsentLists(): void
    {
        $restriction = LibModuleParser::parseAccessRestrictionJson(['gruppen' => ['F', 'B']]);

        self::assertSame(['F', 'B'], $restriction->getGroups());
        self::assertNull($restriction->getOffices());
    }

    /** @return array<string, array{array<mixed>}> */
    public static function invalidMenuElementProvider(): array
    {
        return [
            'unknown type' => [['type' => 'menu_unknown', 'pid' => 'test']],
            'without type' => [['pid' => 'test']],
            'type is an array' => [['type' => ['menu_entry'], 'pid' => 'test']],
        ];
    }

    /** @param array<mixed> $json */
    #[DataProvider('invalidMenuElementProvider')]
    public function testInvalidMenuElementIsSkipped(array $json): void
    {
        // The parser logs the skipped element, which would otherwise end up in the test output
        $log = ini_set('error_log', '/dev/null');

        try {
            self::assertNull(LibModuleParser::parseMenuElement($json));
        } finally {
            ini_set('error_log', $log === false ? '' : $log);
        }
    }

    public function testMenuFolderSkipsInvalidElements(): void
    {
        $log = ini_set('error_log', '/dev/null');

        try {
            $folder = LibModuleParser::parseMenuElement([
                'type' => 'menu_folder',
                'pid' => 'folder',
                'name' => 'Ordner',
                'elements' => [
                    ['type' => 'menu_entry', 'pid' => 'test', 'name' => 'Test'],
                    ['type' => 'menu_unknown', 'pid' => 'other'],
                ],
            ]);
        } finally {
            ini_set('error_log', $log === false ? '' : $log);
        }

        self::assertInstanceOf(LibMenuFolder::class, $folder);
        self::assertCount(1, $folder->getElements());
        self::assertInstanceOf(LibMenuEntry::class, $folder->getElements()[0] ?? null);
    }

    public function testMenuEntryDefaultPosition(): void
    {
        $entry = LibModuleParser::parseMenuElement(['type' => 'menu_entry', 'pid' => 'test', 'name' => 'Test']);

        self::assertInstanceOf(LibMenuEntry::class, $entry);
        self::assertSame(65535, $entry->getPosition());
    }
}

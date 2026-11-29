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

/*
* Code style configuration for PHP-CS-Fixer (https://cs.symfony.com).
*
* Run `bin/format` to format the code and `bin/lint` to check it.
*
* Only VCMS' own code is covered: the third-party libraries in /vendor
* (httpful, pear, phpmailer, webauthn etc.) keep their upstream formatting.
*/

// The files come from bin/php-files, the single list of VCMS' own PHP files, which also leaves
// out files ignored by git, such as the installation modules modules/mk_*
exec(escapeshellarg(__DIR__ . '/bin/php-files'), $files, $status);

// Without this check a failing bin/php-files would let php-cs-fixer check no file and succeed
if ($status !== 0 || count($files) === 0) {
    throw new RuntimeException('bin/php-files failed or returned no files.');
}

$finder = PhpCsFixer\Finder::create()
    ->append(array_map(fn ($file) => __DIR__ . '/' . $file, $files));

return (new PhpCsFixer\Config())
    // The code targets PHP 8.4 (composer.json, CI). Homebrew may install a newer PHP than
    // PHP-CS-Fixer supports; the fixer only reads PHP 8.4 syntax here, so it may run on it.
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRiskyAllowed(true)
    ->setRules([
        // PER Coding Style, the successor of PSR-12
        '@PER-CS3x0' => true,
        'array_syntax' => ['syntax' => 'short'],
        'visibility_required' => ['elements' => ['property', 'method', 'const']],
        'control_structure_braces' => true,
        'no_multiple_statements_per_line' => false, // keeps compact switch tables like LibMime readable
        'no_unused_imports' => true,
        'no_trailing_comma_in_singleline' => true,

        // `// Comment`, as AGENTS.md requires; # comments become //
        'single_line_comment_spacing' => true,
        'single_line_comment_style' => ['comment_types' => ['hash']],

        'no_extra_blank_lines' => true,
        'single_quote' => true,
        'phpdoc_indent' => true,
        'phpdoc_trim' => true,

        // From @PHP8x4Migration: behaviour-preserving rewrites to current syntax
        'ternary_to_null_coalescing' => true,
        'assign_null_coalescing_to_coalesce_equal' => true,
        'octal_notation' => true,
    ])
    ->setIndent('    ')
    ->setLineEnding("\n")
    ->setFinder($finder);

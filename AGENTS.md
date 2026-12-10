# Agents.md for VCMS Mono Repo

VCMS is a free content management system for German student fraternities (Korporationen),
used as a public internet presence, as an intranet solution, or both. It covers semester
planning with a semester programme, photo galleries, event registration, a duty roster
(Chargierkalender), news posts, a member database, circular emails, a reservation system
and a download area.


## Repository Structure

- `/bin/` -- Development scripts (`format`, `lint`, `analyse`, `test`, `php-files`)
- `/tests/` -- PHPUnit tests of engine functions that need no database, run by `bin/test`
  (`phpunit.dist.xml`)
- `/phpstan/` -- PHPStan stubs with the types that the bundled PHP stubs leave as `mixed`, e.g. the
  rows of `PDOStatement::fetch()`
- `/custom/` -- Per-installation customization; survives engine and module updates
  - `systemconfig.php` -- The `LibConfig` class: MySQL credentials, association data, offices
    abbreviations, timezone, optional semester configuration
  - `styles/` -- Installation-specific CSS (`screen.css`), panier, Open Graph image
- `/modules/` -- Optional modules, installable and removable per installation
  - `mod_internet_*` -- Public internet modules
  - `mod_intranet_*` -- Internal intranet modules
- `/vendor/` -- Third-party libraries plus the VCMS engine
  - `/vendor/vcms/` -- The VCMS engine, the only part of `/vendor` that is VCMS' own code
    - `initialize.php` -- Bootstraps autoloaders, session, modules, timezone, current semester
      and the authentication context, and defines the constant `VCMS` for the guard clauses
    - `autoload.php` -- PSR-4-style autoloader for namespace `vcms\`, mapping to `lib/*.class.php`
    - `lib/` -- Engine classes (`LibDb`, `LibAuth`, `LibString`, ...) plus the subnamespaces
      `calendar`, `filesystem`, `genealogy`, `menu`, `module`, `timeline`
    - `modules/base_*` -- Base modules shipped with the engine; they cannot be uninstalled
    - `layout/` -- `header.php` and `footer.php`, wrapped around every page by `index.php`
    - `styles/` -- Engine CSS and JS. `src/tailwind.css` is the Tailwind entry point, compiled by
      `bin/build-css` into the committed `vcms.css`. `icons.svg` is the icon sprite, built by
      `bin/build-icons`
    - `install/` -- Engine install and update scripts
  - all other directories (`phpmailer`, `webauthn`,
    `fonts`) -- third-party code.
    Keep the upstream formatting, do not edit, replace whole releases instead.
- `index.php` -- Front controller for pages, selected by the request parameter `pid`
- `api.php` -- Front controller for includes, selected by the request parameter `iid`
- `installer.txt` -- Installer; renamed to `installer.php` for installation and deleted afterwards.
  It is PHP code and is covered by `bin/lint`, but not by PHPStan, which selects files by extension.
- `composer.json` -- Documents dependency versions only. `/vendor` is committed and composer is
  not executed as part of the build.


## Environment Setup

- **PHP**: 8.4+
- **MySQL**: 5+
- **PHP extensions**: `curl` for updates and the association data, `gd` for photo galleries
- **Tooling**: `brew install php php-cs-fixer phpstan phpunit tailwindcss`, plus `node` for
  `bin/build-icons`

Installations have no build step. The build artifacts are the stylesheet
`vendor/vcms/styles/vcms.css`, which `bin/build-css` compiles with the Tailwind CLI, and the icon
sprite `vendor/vcms/styles/icons.svg`, which `bin/build-icons` assembles from the npm packages
`lucide-static` and `simple-icons`; both are committed. There is no dependency installation. Verification is
`bin/lint`, `bin/analyse`, the unit tests of `bin/test` and manual testing in the browser against a
local installation. The
GitHub Actions workflow `.github/workflows/ci.yml` runs `bin/lint`, `bin/analyse` and `bin/test` on
every push to `main` and on every pull request, with the tool versions pinned to the local ones; raise them
there together with the local tools.


## Development Workflow

```
bin/format
bin/build-css
bin/lint
bin/analyse
bin/test
```

1. `bin/format` formats VCMS' own code according to `.php-cs-fixer.dist.php` (PER Coding Style
   3.0).
2. `bin/build-css` compiles `vendor/vcms/styles/vcms.css`. Run it after changing classes in the
   markup or any CSS below `vendor/vcms/styles/`.
3. `bin/lint` checks syntax (`php -l`), the GPL header, debug output and `rand()`, that every
   icon of `LibIcon::get()` is in the sprite, code style and that `vcms.css` is up to date,
   without changing files.
4. `bin/analyse` checks semantics with PHPStan (`phpstan.dist.neon`).
5. `bin/test` runs the unit tests in `tests/` with PHPUnit. A function that needs neither the
   database nor a request (`LibValue`, `LibString`, `LibTime`, ...) gets a test there when it is
   added or changed; data providers cover the edge cases, and a bug fix starts with a test that
   fails. The tests are not in `bin/php-files`, as PHPStan does not know the PHPUnit classes; format
   them with `php-cs-fixer fix --config=.php-cs-fixer.dist.php --path-mode=override tests`.
6. Bump the affected versions (see *Versioning*).

`bin/php-files` prints all PHP files belonging to VCMS itself and is the single list that
`bin/lint`, `bin/format` (through `.php-cs-fixer.dist.php`) and `bin/analyse` check. It leaves out
files ignored by git, such as the installation modules `modules/mk_*`, so that local runs check the
same files as CI. When adding a new top-level PHP file, add it to `bin/php-files`.


## Check List

### Basic Quality Standards

- Comments MUST be in English. German comments are not allowed; translate the ones you touch.
- Comment style: the comment text starts with a capital letter, and `//` comments have a space
  after the marker, e.g. `// Relax sql_mode so that ...` (never `//relax sql_mode ...`). 
  The first word of `/* ... */` and `/** ... */` blocks is capitalized, too.
- Identifiers (classes, methods, functions, variables, file names, array keys, SQL aliases, form
  fields and request parameters) MUST be in English. Exceptions: names of database columns, also as
  form fields that map to them; terms of the fraternity domain without an English equivalent
  (`Leibvater`, `Fuchs`, `Bursch`, `Chargierkalender`, `Internetwart`, `Wart`); keys of the module
  manifest (`gruppen`, `aemter`); the properties of `LibConfig`; and GET parameters of links that may
  be bookmarked or subscribed (`semester`, `jahr`, `mitgliedid`).
- Prefer a single word to a compound where the context already says what is meant: `id` instead
  of `eventId` on a page about one event, `image` instead of `imageFile`, `$count` instead of
  `$numberOfFiles`, `$person` instead of `$personRow`, `$values` instead of `$valueArray`, SQL
  alias `points` instead of `pointsSum`, form field `form` with values like `data` and `photo`
  instead of `formType`. Compounds stay where a single word would be ambiguous: counterparts in
  the same scope (`$startDate`/`$endDate`, `$relativePath`/`$absolutePath`), flags with `is`/`has`
  (`$isAdmin`), names already taken in the scope, and names fixed by something outside the code
  (manifest keys, session keys, the login fields `intranet_login_*` that `index.php` reads on
  every request). Variables that included files outside the repository can read keep their
  names: top-level variables of `index.php`, `initialize.php` and the layout files, and locals of
  functions that include install, update or uninstall scripts.
- Database tables and columns are German legacy (`base_person.gruppe`, `base_veranstaltung.titel`)
  and MUST NOT be renamed. Map them to English variable names in the PHP code.
- Page ids (`pid`) and include ids (`iid`) are part of the public URL space and MUST NOT be renamed
  either, even where they are German.
- All user-facing texts MUST be German and free of typos.
- German: `E-Mail` (not `Email`), `Adresse` (not `Addresse`).
- Intranet pages duzen (`Willst Du den Datensatz wirklich löschen?`), public internet pages
  such as registration and privacy siezen.
- Every PHP file MUST start with the GPL header block. The only exceptions are
  `custom/systemconfig.php` and `vendor/vcms/layout/header.php`.
- All text files use LF line endings, enforced by `.gitattributes`.


### Versioning

- Changing anything in `/vendor/vcms/` MUST bump the constant `VERSION` in
  `/vendor/vcms/lib/LibGlobal.class.php`, e.g. `12.21` -> `12.22`. The engine version is compared
  as a float against the repository manifest by `LibRepositoryClient`.
- Changing anything in a module under `/modules/` MUST bump `version` in that module's `module.json`,
  e.g. `3.06` -> `3.07`. Bump every module that was touched.
- Module `version` MUST be numeric, not a string, otherwise `LibModuleParser` reports an error.
- Base modules in `/vendor/vcms/modules/` have no own version; they ship with the engine.
- Modules grow with the engine: installations keep the engine and all modules up to date, so
  module scripts use the current engine API directly. They never copy engine behaviour as a
  fallback for older engines, neither as local copies of engine functions nor behind
  `method_exists()` checks. The only exception are install and update scripts, see *Database*.


### PHP Language

- `bin/lint` MUST pass.
- `bin/analyse` MUST pass (PHPStan level 10). There is no baseline and no `ignoreErrors`; fix every
  finding in the code instead of suppressing it. Level 6 requires a type for every parameter,
  return value and property, and an element type for every array (`array<mixed>`,
  `array<string, mixed>` for database rows, as PHPDoc). Level 7 also rejects union types of which
  only a part fits, e.g. a row that may be `false` where an `array` is read, or a `GdImage|false`
  passed on unchecked: narrow the value first (`is_array($row)`, `=== false`) instead of casting.
  Level 8 also rejects `null` where it does not fit: a method call on a nullable object, a
  nullable array in `foreach` or a `?string` passed to a string function. Use `?->` with a
  default for lookups that may fail (`LibRequest::getPage()?->isContainerEnabled() ?? true`), give
  properties that the constructor always sets a non-nullable type, return `[]` instead of `null`
  for "nothing found", and normalize a `?string` parameter with `(string)` where null means empty.
  Levels 9 and 10 reject `mixed` in any operation, also where the type is only implicit. Rows of
  `fetch(PDO::FETCH_ASSOC)` are `array<string, int|float|string|null>` (`phpstan/PDOStatement.stub`);
  a single value is read with `LibDb::fetchValue($stmt, 'column')`, not with `bindColumn()`.
  Request values, `$_FILES`, JSON and column values passed to typed parameters are converted
  explicitly with `LibValue` (`text`, `string`, `id`, `number`, `int`, `array`), which gives what
  PHP's implicit conversion gives and turns an array from a crafted request into null, '', 0 or [].
  Collections declare their element type (`array<int, LibMenuElement>`, `list<string>`), and a
  value of a known class is narrowed with `instanceof`, not with a type field such as `getType() == 2`.
- Types are native and nullable, because values from the database and from requests often are
  `null` and there is no `strict_types`: `?string` for texts and paths (it also accepts numbers),
  `int|string|null` for ids and numbers that arrive as strings, `?bool` for flags, `?array` for
  arrays, `array|false|null` for rows from `fetch()`, which is `false` for an unknown id, and the
  class for objects. A function that only receives rows already checked takes `array`
  (`array<string, int|float|string|null>` as PHPDoc). A page that loads a row by an id from the
  request checks it with `is_array()` and shows a message for an unknown id.
- Ids from requests and from the database are checked with `LibString::isDigits()`, not with
  `is_numeric()`, which also accepts `1e3`, `-1` and `1.5` and tells PHPStan only `float|int|string`.
- Validators and escapers (`LibString::protectXSS`, `isValidEmail`, `LibTime::isValidSemesterString`,
  ...) and lookups of raw request values (`LibModuleHandler::getPage`, `LibRequest::setPid`, ...)
  take `mixed`, so that a crafted array in a request is rejected instead of ending in a
  `TypeError`.
- A function that returns a value on some paths returns explicitly on all of them
  (`return null;`, `return '';`), because falling off the end of a typed function is a
  `TypeError`. Keep what callers saw before: a former implicit `null` stays `null`.
- Base classes that modules extend, also outside the repository, have their types as PHPDoc only,
  which PHPStan checks and PHP ignores: `LibTimelineEvent`, `LibMenuElement`,
  `LibRestrictableElement` and `FolderElement`. A native return or property type there would make
  every overriding method or redeclared property without one a fatal error when its class is
  loaded. `LibConfig` in `custom/systemconfig.php` has PHPDoc types too, as installations edit
  that file; optional fields that older files lack are `string|null`.
- Rector's `typeDeclarations` set, without the rules that add parameter types, is a safe way to
  add return types it can prove. Rector is not part of the repository.
- Code style beyond PER Coding Style: short array syntax, explicit visibility on properties,
  methods and constants, no unused imports, single quotes for strings without variables or
  escapes, `??` instead of `isset()` ternaries, four spaces indentation. Concatenation has one
  space on each side of the dot (`'<td>' . $value . '</td>'`).
- The engine is object-oriented, the module scripts are procedural. Engine classes declare
  `namespace vcms;` (or a subnamespace) and are named `Lib*.class.php`; the autoloader maps
  `vcms\foo\LibBar` to `lib/foo/LibBar.class.php`. A new subnamespace needs a new subdirectory.
- The engine libraries are static classes: `LibForm::printTextInput(...)`, `LibDb::prepare(...)`,
  `LibAuth::isLoggedin()`. They are never instantiated. Scripts import them with
  `use vcms\LibForm;` directly after the GPL header; HTML pages with embedded PHP in a module's
  `custom/` directory use the fully qualified name `\vcms\LibForm::...`. There are no `$lib*`
  globals and no `global` statements.
- Fixed values of a library are class constants (`LibImage::GALLERY_IMAGE_WIDTH`). State is kept
  only where a request needs it, in `private static` properties behind static methods, never in
  `public static` properties: the database connection (`LibDb`), the logged-in member (`LibAuth`),
  the loaded modules (`LibModuleHandler`), the requested page, include, module and semester
  (`LibRequest`) and the error and notification texts (`LibMessages`).
- `LibConfig` in `custom/systemconfig.php` belongs to the installation and keeps its instance
  properties, so that existing configuration files keep working. It is read through
  `LibSystemConfig::get()->verbindungName`.
- Module scripts do not share variables with the script that includes them. Pass values as
  function parameters instead, as `base_intranet_home` does with the timeline scripts.
- Every module script MUST start with a guard clause so that it cannot be requested directly:
  `if (!defined('VCMS')) { exit(); }` for public pages, and
  `if (!defined('VCMS') || !LibAuth::isLoggedin()) { exit(); }` for everything internal.
- Everything runs in PHP, never through a shell: no `exec`, `shell_exec`, `system`, `passthru`,
  `proc_open`, `popen` or backticks. Hosters disable these functions often, and a shell command
  depends on programs that the server may lack. Use PHP functions and extensions instead: the
  curl extension for HTTP, GD for images, `LibTar` for packages.
- `@` is only for a call whose failure is expected and whose result is checked or does not
  matter, such as `@mkdir()` of a directory that may exist. The timezone is set centrally in
  `initialize.php`, so `date()` never needs it.
- `LibDb` opens the database connection on first use; nothing has to connect explicitly.
- Mails are built with `LibMail::createPHPMailer()` and sent with `LibMail::send()`, never with
  `$mail->send()` directly. `send()` writes a failure to the PHP error log and keeps it for the
  Internetwart, who sees it on the intranet home also where the hoster hides the log. Pages show
  visitors a generic message, never `ErrorInfo`, which may name recipients. The SMTP dialogue is
  shown only by the test mail of the configuration page, to the Internetwart.
- Use `LibString`/`LibTime` helpers instead of reimplementing them: `protectXSS`, `isValidEmail`,
  `isValidURL`, `assureHttpScheme`, `randomAlphaNumericString`, `assureMysqlDate`,
  `assureMysqlDateTime`, `formatDateString`.


### Security

- Escape on output, not on input. Every value that reaches HTML MUST go through
  `LibString::protectXSS($value)`; the database stores raw text. `xmlentities` exists for XML
  output only.
- SQL MUST use prepared statements: `LibDb::prepare()` plus `bindValue()`, with
  `PDO::PARAM_INT` for numeric ids. Request data MUST NEVER be concatenated into SQL.
- Mutating actions (insert, update, delete, send) MUST use POST, not GET. The action and the
  values are read from `$_POST`; the action is a hidden field, not a parameter of the form URL.
  `$_GET` serves links that only show something, such as `action=blank` for an empty form.
  `$_REQUEST` is left for parameters that select what a page shows (`id`, `iid`, `semester`).
- Access control is declared in `module.json` via `accessRestriction` and enforced by
  `LibSecurityManager::hasAccess()`. The script guard clause is defense in depth and is required
  in addition, not instead.
- Offices in an `accessRestriction` MUST exist in `LibSecurityManager::$possibleOffices`;
  otherwise the whole module is rejected on load with an error message.
- Groups in an `accessRestriction` are single characters from `base_gruppe`:
  `F` Fuchs, `B` Bursche, `P` Philister, `T` verstorbenes Mitglied, `C` Couleurdame, `G` Gattin,
  `W` Witwe, `V` verstorbene Gattin, `Y` Vereinsfreund, `X` ausgetreten.
- There are no passwords. Members log in with a login link sent to the e-mail address of their
  person record, or with a passkey (`LibPasskey`, WebAuthn via `vendor/webauthn`). Access requires
  a group that may log in and that e-mail address. Single-use secrets such as login links go
  through `LibAuth::createToken()`, which stores only their hash; a login ends in
  `LibAuth::loginVerifiedPerson()` and `LibAuth::storeInSession()`.
- Use `random_int`, never `rand` or `mt_rand`.
- File uploads go through `LibImage::save*ByFilesArray()`. Paths derived from request data MUST be
  checked with `LibImage::checkDirectoryEscape()`.
- Sessions are configured centrally in `initialize.php` (`samesite=Strict`, `httponly`, `secure`).
  Do not set session parameters in module scripts.
- The Content Security Policy in `initialize.php` is strict for every page and include: scripts,
  styles, images, fonts, frames and requests only from the site itself, forms only to the site,
  and Trusted Types for the DOM sinks. Markup MUST NOT contain inline `<script>` code, `<style>`
  elements, `style` attributes or event handler attributes (`onclick`, ...): scripts and styles
  live in files, confirmations use `data-confirm`, auto-submitting inputs
  `data-submit-on-change`, dynamic widths `LibString::getWidthClass()`, and JavaScript builds DOM
  with `createElement()` and `textContent`, never with `innerHTML` or `insertAdjacentHTML`.
  Data blocks (`<script type="application/ld+json">`, `application/json`) are allowed, as they are
  not executed. Setting properties of `element.style` from JavaScript is allowed.
- `initialize.php` also sends `Strict-Transport-Security` on HTTPS responses,
  `Cross-Origin-Opener-Policy: same-origin` and `Cross-Origin-Resource-Policy: same-origin`, so
  that other sites can neither script windows opened from them nor embed the site's responses.


### Database

- MySQL via PDO, wrapped by `LibDb`; charset utf8 throughout.
- Table name prefixes: `base_` for engine domain data, `sys_` for system tables,
  `mod_<module>_` for module-owned tables.
- Table creation belongs in the module's `install/install.php`, schema changes in
  `install/update.php`. Both start with the guard `if (!defined('VCMS')) { return; }`: `return`
  instead of `exit()`, because an engine before 15.12 includes them in the same request without
  defining `VCMS` and must be able to continue.
- Install scripts use `CREATE TABLE IF NOT EXISTS` and `INSERT IGNORE`, so that repeating the
  installation on a partly installed database completes the missing tables instead of failing.
- After the engine version changed, the first request of the new engine runs
  `vendor/vcms/install/update.php` and the update scripts of all installed modules
  (`LibRepositoryClient::runUpdatesAfterEngineChange()`, called from `index.php` and `api.php`).
  The request that copies a new engine still has the old classes loaded and runs no update
  script. The messages of these scripts are written to the PHP error log, not to the page.
- Update scripts MUST be idempotent, because they run on every module update and after every
  engine update: use `INSERT IGNORE`, inspect the column with `LibSchema::getColumn()` before
  `ALTER TABLE`, and guard helper function definitions with `function_exists()`, as all update
  scripts run in one request. Schema helpers that more than one script needs belong in `LibSchema`
  (`makeDateColumnNullable`), not in copies per script. An install or update script of a module may run
  before the engine update, e.g. from the module manager; it skips what needs a newer engine
  class with `class_exists()` instead of copying the class, and the engine update runs it again.
- Rewrites of installation files that survive updates, such as the pages in a module's
  `custom/` directory, belong in `vendor/vcms/install/update.php` as well. They back up every
  file they change and only write results that parse, like `vcmsMigrateLegacyLibraryGlobals()`.
- `date` and `datetime` columns MUST be nullable without a default. Zero dates
  (`0000-00-00`) MUST NOT be introduced; existing ones are migrated to `NULL`.
- PDO runs in exception mode: `LibDb::prepare()` and `LibDb::query()` return a statement or throw a
  `PDOException`, they never return `false`. A failed statement in a page ends the request. A
  failed statement in an install or update script ends that script; the installer and
  `LibRepositoryClient::runUpdatesAfterEngineChange()` report it and continue with the next
  script. Catch the exception only where a failure is expected, such as `SHOW COLUMNS` for a table
  that may not exist, and report problems via `LibMessages::addError()`.
- Configuration values that belong to the installation rather than to a file live in
  `sys_genericstorage` and are accessed through `LibGenericStorage` (`loadValue`, `saveValue`,
  `loadArray`, `saveArrayValue`, ...). Do not add new config properties to `LibConfig` for values
  that administrators should edit in the intranet.
- Intranet actions are logged to `sys_log_intranet` with a numeric `aktion` code; the codes are
  decoded in `modules/mod_intranet_log/scripts/log.php`. A new logged action needs a new code
  there as well.
- Recurring maintenance work belongs in `LibCronjobs`, which is executed once per day from
  `index.php` via `executeDueJobs()`.


### Module System

`module.json` is the module manifest and is parsed by `LibModuleParser`. Keys:

- `moduleName` -- required, German display name
- `version` -- numeric, required for modules in `/modules/`
- `installScript`, `updateScript`, `uninstallScript` -- paths relative to the module directory
- `pages` -- `pid`, `directory`, `file`, `title`, optional `accessRestriction`,
  optional `containerEnabled` (default `true`)
- `includes` -- `iid`, `directory`, `file`, optional `accessRestriction`; served by `api.php` and
  used for binary output, CSV, iCalendar and AJAX
- `accessRestriction` -- `{"gruppen": [...], "aemter": [...]}`; German keys, both optional
- `menuElementsInternet`, `menuElementsIntranet`, `menuElementsAdministration` -- `type` is
  `menu_entry`, `menu_entry_login`, `menu_entry_external_link` or `menu_folder`; `position` sorts
  ascending and defaults to `65535`
- `headerStrings` -- strings echoed verbatim into `<head>`

Rules:

- `pid` and `iid` MUST be globally unique across all modules. A collision silently disables the
  module that is loaded later, so check the whole repository before choosing an id.
- A menu element of type `menu_entry` or `menu_entry_login` MUST reference a `pid` defined in the
  same module, otherwise the module is rejected with an error message.
- New pages and includes MUST be registered in `module.json`; there is no automatic scanning of the
  `scripts` directory.
- An include whose `iid` starts with `webmcp_` is a WebMCP tool. `header.php` lists the ones the
  visitor may use, and `styles/webmcp.js` registers them with the model context of the browser.
  The include answers through `LibWebMcp`: with the GET parameter `definition` it prints name,
  description and JSON Schema (`printDefinition`), otherwise the result (`printResult`) or an error
  that tells the agent how to correct its arguments (`printError`). Tools are read-only. Their
  results go to an external agent, so public tools serve no internal data, also not to logged-in
  members.
- A module's own `custom/` directory is preserved across updates, everything else in the module
  directory is replaced. Installation-specific files (header images, texts) belong there.
- Deleting a module directory removes the module. The intranet module manager
  (`base_intranet_modulemanager`) installs, updates and uninstalls modules via
  `LibRepositoryClient`.
- `LibRepositoryClient` extracts the packages with `LibTar`, in plain PHP, so that updates need
  no PHP extension and every hoster keeps an update path. It extracts only files and
  directories and rejects links, absolute paths and `..`. Do not replace it with `PharData` or
  a library that needs an extension.

A typical module is structured as follows:

```
/modules/mod_intranet_news/
├── module.json
├── custom/                  -- optional, preserved across updates
├── install/
│   ├── install.php          -- CREATE TABLE and default records, run once
│   └── update.php           -- idempotent schema migrations, run on every update
└── scripts/
    ├── news.php             -- page, handles its own $_POST and renders output
    ├── write.php            -- page
    └── admin/               -- optional, pages restricted to offices
```


### Frontend

- Tailwind CSS 4 utilities for layout, spacing and typography.
- Icons are Lucide, brand logos Simple Icons, both as symbols of the SVG sprite
  `vendor/vcms/styles/icons.svg`. They are rendered with `LibIcon::get('trash-2')` (a second
  argument adds utilities, e.g. `'size-[1.25em]'`, `'text-success'`) and are as large as the
  font. A new icon is added to the lists in `bin/build-icons`, which rebuilds the sprite; the name
  is the file name in the package. Icons are decorative (`aria-hidden`); a button that shows only
  an icon needs a `title` or `aria-label`. There is no icon font: markup outside the repository
  that still uses Font Awesome classes renders no icon.
- Components that consist of several states or child elements are `ui-*` classes in
  `vendor/vcms/styles/src/components.css`: `ui-container`, `ui-icon`, `ui-btn` (`ui-btn-outline-secondary`,
  `ui-btn-secondary`, `ui-btn-sm`), `ui-card` (`ui-card-body`, `ui-card-header`, `ui-card-title`,
  `ui-card-img`), `ui-alert-*`, `ui-badge`, `ui-table-*`, `ui-form-control`, `ui-form-select`,
  `ui-form-check-*`, `ui-col-form-label`, `ui-progress`, `ui-dropdown-*`, `ui-collapse`,
  `ui-modal-*`, `ui-carousel-*`. The navbar classes `ui-navbar*` and `ui-nav-link` live in
  `navigation/navigation.css`. Do not add a `ui-*` class for something utilities express.
- Component and engine styles are written with `@apply` and Tailwind tokens; media queries use
  `@variant md { ... }` (or `max-md`), never hard-coded pixel widths. No CSS custom property
  cascades per component and no reproductions of Bootstrap classes. The look follows shadcn/ui:
  neutral `zinc` palette, `rounded-md`/`rounded-xl`, light borders, `shadow-xs`/`shadow-sm`.
- The semantic colours `body`, `muted`, `border`, `primary`, `secondary`, `success`, `danger`
  and `dark` are aliases of the Tailwind palette in the `@theme` of `src/tailwind.css`.
- Breakpoints and spacing are the Tailwind defaults: `sm` 640px, `md` 768px, `lg` 1024px,
  `xl` 1280px, `2xl` 1536px; `gap-4` is 1rem, `gap-6` 1.5rem, `gap-12` 3rem.
- Vertical space between siblings comes from the `gap` of their parent, never from margins.
  Block elements have no vertical margins (`base.css`), and margin utilities (`mb-*`, `mt-*`,
  `my-*`) are not used for spacing. The stacking containers are the page container (`gap-8`),
  `ui-card-body` (`gap-4`) and `fieldset` (`gap-4`, rows of `LibForm`); everything else that
  stacks several blocks gets `flex flex-col gap-*`. A heading with its content forms a
  `<section class="flex flex-col gap-4">`, so that sections stand apart from each other.
  Horizontal margins remain for centering (`mx-auto`) and positioning.
- A grid row whose columns stack below a breakpoint needs a row gap as well: `gap-6` instead of
  `gap-x-6`. Form rows keep `gap-x-6`, label and input stack without gap.
- In a flex or grid container every text run and every inline element becomes an item of its
  own. Inline content (text with links, icons, `<br />`) is wrapped in a `<p>` or `<div>` before
  it goes into a stacking container. Inline forms set `flex-row` on their fieldset.
- An element that may render empty adds a gap anyway; omit it in PHP or use `empty:hidden`
  (`max-sm:empty:hidden` for placeholder columns that keep a position from `sm` upwards).
- The timeline (`timeline.css`) is the exception: its panels float left and right, and the
  bottom margin of an event sets the zigzag offset, which a gap cannot express.
- A grid row is `grid grid-cols-12 gap-x-6`; every direct child carries a column span, e.g.
  `col-span-12 sm:col-span-3`, and optionally a start column, e.g. `sm:col-start-4`.
- The eleven gaps of a grid row take 264px whether or not all columns are used. A grid row in a narrow container (timeline panel,
  card, narrow column) overflows. Start it at the breakpoint where its columns appear
  (`sm:grid sm:grid-cols-12 sm:gap-x-6`), stack nested rows with `sm:flex sm:flex-col`, or do without a
  grid row for a single full-width element.
- Tailwind only emits classes that occur literally in the scanned files (`@source` in
  `src/tailwind.css`). Never build class names by concatenation (`'sm:col-span-' . $n`); use a
  lookup of complete class names as `LibForm` does. Markup outside the repository (the `custom/`
  directories of modules, third-party modules) can only rely on the utilities of the
  `@source inline()` safelist.
- Layers: `base` (Tailwind preflight plus the element defaults of `base.css`), `components`
  (`ui-*`, the engine styles, then `custom/styles/screen.css` and module stylesheets, which wrap
  their rules in `@layer components`), `utilities`. Utilities win over all component styles.
- JavaScript is plain vanilla JS without libraries; charts are plain HTML bars. Collapse
  and dropdown are toggled by `data-ui-toggle` in `screen.js`, the gallery uses a native
  `<dialog>`.
- Use as few own CSS rules as possible and as many utilities as possible. Engine styles belong in
  `vendor/vcms/styles/`, installation styles in `custom/styles/screen.css`.
- Forms MUST be built with the `LibForm::print*` helpers (`printTextInput`, `printTextarea`,
  `printDateInput`, `printMembersDropDownBox`, `printSubmitButton`, ...) so that markup and
  escaping stay consistent.
- Query results rendered as HTML tables or exported as CSV go through `LibTable`.
- Errors and notifications are collected with `LibMessages::addError()` and
  `LibMessages::addNotification()` and rendered with `LibMessages::getErrorBoxText()` and
  `LibMessages::getNotificationBoxText()` at the top of the page output.
- HTML is echoed from PHP; keep the existing one-`echo`-per-line style of the surrounding file.
- URL parameters in HTML output use `&amp;`, matching the `arg_separator.output` setting in
  `initialize.php`.
- All debug output (`var_dump`, `print_r`, `console.log`) MUST be removed before committing.

<?php

/*
* Autoloader for lbuchs/WebAuthn 2.2.0 (https://github.com/lbuchs/WebAuthn, MIT), of which src/
* and LICENSE are copied unchanged. WebAuthn.php requires all other files of the library itself,
* relative to its own directory, so loading it is enough for every class of the namespace.
*/
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'lbuchs\\WebAuthn\\')) {
        require_once __DIR__ . '/src/WebAuthn.php';
    }
});

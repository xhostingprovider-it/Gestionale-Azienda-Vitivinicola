<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$dir = dirname(__DIR__) . '/storage';
if (file_exists("$dir/config.json")) {
    exit("Portale già configurato.\n");
}
umask(0077);
$token = bin2hex(random_bytes(24));
if (file_put_contents("$dir/install.key", hash('sha256', $token), LOCK_EX) === false) {
    exit(1);
}
echo "Codice temporaneo per /installa (valido un'ora): $token\n";

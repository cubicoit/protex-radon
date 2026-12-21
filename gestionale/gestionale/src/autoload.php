<?php
/**
 * Autoload minimale (nessun Composer necessario).
 * Regola: la classe Gestionale\Domain\Cliente si trova in src/Domain/Cliente.php
 */
spl_autoload_register(static function (string $classe): void {
    $prefisso = 'Gestionale\\';
    if (strncmp($classe, $prefisso, strlen($prefisso)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($classe, strlen($prefisso))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

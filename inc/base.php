<?php
// Lo común a todas las herramientas: configuración, base de datos, cabeceras y plantilla.
declare(strict_types=1);

ini_set('display_errors', '0');
header('Content-Type: text/html; charset=utf-8');
header('Referrer-Policy: no-referrer');          // los enlaces llevan claves: que no salgan a otras webs
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data:; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    page('Algo ha fallado', head_band('Algo ha fallado', 'La página no ha podido completar lo que pedías. Prueba otra vez en unos minutos.'));
});

function e(string|int $s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function config(): array {
    static $c = null;
    if ($c === null) {
        $f = __DIR__ . '/config.php';
        if (!is_file($f)) throw new RuntimeException('Falta inc/config.php: copia inc/config.example.php y rellénalo.');
        $c = require $f;
    }
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = config();
    $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // La primera visita crea las tablas.
    if (!$pdo->query("SHOW TABLES LIKE 'ai_recovery_people'")->fetch()) {
        foreach (explode(';', file_get_contents(__DIR__ . '/schema.sql')) as $sql) if (trim($sql) !== '') $pdo->exec($sql);
    }
    return $pdo;
}

function q(string $sql, array $args = []): PDOStatement {
    $s = db()->prepare($sql);
    $s->execute($args);
    return $s;
}

/** Ejecuta $fn dentro de una transacción. Si choca con otra a la vez (deadlock), la repite. */
function tx(callable $fn): mixed {
    for ($try = 1; ; $try++) {
        db()->beginTransaction();
        try { $r = $fn(); db()->commit(); return $r; }
        catch (Throwable $e) {
            if (db()->inTransaction()) db()->rollBack();
            if ($try >= 5 || !$e instanceof PDOException || $e->getCode() !== '40001') throw $e;
            usleep(random_int(10000, 60000));
        }
    }
}

/** Dirección pública de la web, sin barra final. */
function base_url(): string {
    $b = rtrim(config()['base_url'] ?? '', '/');
    if ($b !== '') return $b;
    $https = ($_SERVER['HTTPS'] ?? 'off') !== 'off' && ($_SERVER['HTTPS'] ?? '') !== '' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https' : 'http') . '://' . $host . base_path();
}

/** Carpeta de la web dentro del dominio ('' si está en la raíz). */
function base_path(): string {
    // Descuenta de la dirección lo que el script está por debajo de la carpeta raíz.
    $root = str_replace('\\', '/', dirname(__DIR__));
    $file = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME']));
    return rtrim(substr($_SERVER['SCRIPT_NAME'], 0, -strlen(substr($file, strlen($root)))), '/');
}

function param(string $k): string {
    $v = $_POST[$k] ?? $_GET[$k] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim($v) : '';
}

function redirect(string $url): never { header('Location: ' . $url, true, 303); exit; }

function head_band(string $h, string $p): string {
    return '<section class="top band"><div class="wrap"><h1>' . e($h) . '</h1><p>' . e($p) . '</p></div></section>';
}

/** Escribe la página completa. $html ya va escapado. */
function page(string $title, string $html, bool $home = false): never {
    $r = e(base_path());
    $css = filemtime(__DIR__ . '/../assets/style.css'); $js = filemtime(__DIR__ . '/../assets/app.js');
    $robots = $home ? '' : '<meta name="robots" content="noindex">';
    $back = $home ? '' : "<a href=\"$r/\">Volver al inicio</a>";
    echo '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>', e($title), "</title>
<meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">$robots
<link rel=\"stylesheet\" href=\"https://fonts.googleapis.com/css2?family=Figtree:wght@400;600&amp;family=Gabarito:wght@600;700&amp;display=swap\">
<link rel=\"stylesheet\" href=\"$r/assets/style.css?$css\"></head><body>
<header class=\"band\"><a href=\"$r/\" id=\"brand\">Web tools</a>$back</header><main>$html</main>
<footer class=\"band\"><p>Sin cuentas ni correos. Los datos se borran solos al cabo de un año.</p></footer>
<div id=\"toast\" role=\"status\" aria-live=\"polite\"></div><script src=\"$r/assets/app.js?$js\"></script></body></html>";
    exit;
}

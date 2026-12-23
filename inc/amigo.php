<?php
// Lógica del amigo invisible: sorteo, descarte y cifrado. No toca la base de datos ni pinta nada.
declare(strict_types=1);

const MAX_PEOPLE = 100;

/** @return array{0: string[], 1: string} nombres y mensaje de error ('' si todo va bien) */
function parse_names(string $text): array {
    $names = $seen = []; $error = '';
    foreach (preg_split('/[\r\n,;]+/u', $text) as $n) {
        $n = trim(preg_replace('/\s+/u', ' ', $n));
        if ($n === '') continue;
        $k = mb_strtolower($n);
        if (isset($seen[$k])) $error = $error ?: "«{$n}» está repetido. Añade un apellido o un mote para distinguirlos.";
        elseif (mb_strlen($n) > 60) $error = $error ?: 'Hay un nombre demasiado largo. El máximo son 60 letras.';
        else { $seen[$k] = true; $names[] = $n; }
    }
    if (!$error && count($names) < 3) $error = 'Hacen falta al menos 3 personas.';
    if (!$error && count($names) > MAX_PEOPLE) $error = 'El máximo es de ' . MAX_PEOPLE . ' personas.';
    return [$names, $error];
}

function shuffled(array $a): array {
    $a = array_values($a);
    for ($i = count($a) - 1; $i > 0; $i--) { $j = random_int(0, $i); [$a[$i], $a[$j]] = [$a[$j], $a[$i]]; }
    return $a;
}

/** Empareja cada $from con un $to distinto donde $ok(a, b). Devuelve [a => b], o null si es imposible. */
function match_all(array $from, array $to, callable $ok): ?array {
    if (count($from) !== count($to)) return null;
    $owner = [];
    $place = function (int $a, array &$seen) use (&$place, &$owner, $to, $ok): bool {
        foreach ($to as $b) {
            if (isset($seen[$b]) || !$ok($a, $b)) continue;
            $seen[$b] = true;
            if (!isset($owner[$b]) || $place($owner[$b], $seen)) { $owner[$b] = $a; return true; }
        }
        return false;
    };
    foreach ($from as $a) { $seen = []; if (!$place($a, $seen)) return null; }
    return array_flip($owner);
}

/** Reparto al azar. Barajar hasta que valga es uniforme; match_all queda para reglas muy estrictas. */
function assign(array $from, array $to, callable $ok): ?array {
    if (count($from) !== count($to)) return null;
    $from = array_values($from);
    for ($t = 0; $t < 1000; $t++) {
        $s = shuffled($to);
        foreach ($from as $i => $a) if (!$ok($a, $s[$i])) continue 2;
        return array_combine($from, $s);
    }
    return match_all(shuffled($from), shuffled($to), $ok);
}

/** Sortea $n personas (0..n-1). $pairs: parejas de posiciones que no se pueden tocar entre sí. */
function draw(int $n, array $pairs = []): ?array {
    $no = [];
    foreach ($pairs as [$a, $b]) $no["$a-$b"] = $no["$b-$a"] = true;
    return assign(range(0, $n - 1), range(0, $n - 1), fn($a, $b) => $a !== $b && !isset($no["$a-$b"]));
}

/** A quién puede regalar $me, sabiendo $answers = [quién => a quién]. */
function candidates(int $n, int $me, array $answers): array {
    $all = range(0, $n - 1);
    $left = array_diff($all, $answers);
    $others = array_diff($all, array_keys($answers), [$me]);
    return array_values(array_filter($left, fn($t) => $t !== $me
        && match_all($others, array_diff($left, [$t]), fn($a, $b) => $a !== $b) !== null));
}

/** Grupos de personas que dicen regalar a la misma: alguna se ha equivocado. */
function clashes(array $answers): array {
    $by = [];
    foreach ($answers as $who => $to) $by[$to][] = $who;
    return array_values(array_filter($by, fn($l) => count($l) > 1));
}

// Claves. La base de datos solo guarda el hash de cada enlace y los resultados cifrados con el propio
// enlace, así que ni quien administra la web puede leer quién regala a quién mirando las tablas.
function new_token(): string { return bin2hex(random_bytes(16)); }
function derive(string $token, string $for): string { return substr(hash_hmac('sha256', $for, $token), 0, 32); }
function token_hash(string $token): string { return hash('sha256', $token, true); }
function valid_token(string $t): bool { return (bool) preg_match('/^[0-9a-f]{32}$/D', $t); }

function lock(string $text, string $token): string {
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return $nonce . sodium_crypto_secretbox($text, $nonce, hash_hmac('sha256', 'cifrar', $token, true));
}
function unlock(string $box, string $token): string {
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    $t = sodium_crypto_secretbox_open(substr($box, $n), substr($box, 0, $n), hash_hmac('sha256', 'cifrar', $token, true));
    if ($t === false) throw new RuntimeException('No se puede descifrar el resultado.');
    return $t;
}
/** Par de claves de quien se ha olvidado: con la pública responde el grupo, la otra solo sale de su enlace. */
function recovery_keys(string $token): string { return sodium_crypto_box_seed_keypair(hash_hmac('sha256', 'respuestas', $token, true)); }

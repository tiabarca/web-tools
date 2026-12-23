<?php
// Amigo invisible. Pantallas: ?nuevo=sorteo|recuperar, ?org= (quien organiza), ?s= (mi resultado),
// ?r= (el grupo responde), ?mio= (quien se ha olvidado).
declare(strict_types=1);
require __DIR__ . '/../inc/base.php';
require __DIR__ . '/../inc/amigo.php';

$post = $_SERVER['REQUEST_METHOD'] === 'POST';

// ---------- piezas ----------
function url(string $k, string $token): string { return base_url() . "/amigo-invisible/?$k=$token"; }
function body(string $html): string { return "<section class=\"body band\"><div class=\"wrap\">$html</div></section>"; }
function err(string $t): string { return $t === '' ? '' : '<p class="err" role="alert">' . e($t) . '</p>'; }
function send(string $msg, string $who = ''): string {
    $l = $who === '' ? '' : ' aria-label="' . e("Enviar a $who por WhatsApp") . '"';
    return '<a class="btn sm" target="_blank" rel="noopener" href="https://wa.me/?text=' . rawurlencode($msg) . '"' . $l . '>WhatsApp</a>'
        . '<button type="button" class="btn sm alt" data-copy="' . e($msg) . '">Copiar</button>';
}
/** Botón que envía un formulario propio. */
function action(string $do, string $label, string $token, array $more = [], string $confirm = ''): string {
    $h = '';
    foreach (['do' => $do, isset($_REQUEST['org']) ? 'org' : 'mio' => $token] + $more as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    return "<form method=\"post\" action=\"./\">$h<button class=\"btn sm alt\"" . ($confirm ? ' data-sure="' . e($confirm) . '"' : '') . '>' . e($label) . '</button></form>';
}
function options(array $names, string $sel, string $first): string {
    $h = '<option value="">' . e($first) . '</option>';
    foreach ($names as $i => $n) $h .= "<option value=\"$i\"" . ($sel === (string) $i ? ' selected' : '') . '>' . e($n) . '</option>';
    return $h;
}
function reveal(string $name, string $to, string $title, string $after = ''): string {
    return '<details class="gift"><summary><h2>' . e($title) . '</h2><p>Comprueba que no mira nadie.</p><span class="btn closed">Ver a quién regalo</span></summary><p>'
        . e($name) . ', regalas a</p><p class="name">' . e($to) . '</p>' . $after . '</details>';
}
function gift_msg(array $draw, string $name, string $token): string {
    $g = $draw['title'] !== '' ? $draw['title'] : 'el amigo invisible';
    return "$name, ya puedes ver a quién regalas en $g. Ábrelo sin nadie mirando:\n" . url('s', $token);
}
function details_line(array $d): string {
    return implode(' · ', array_filter([$d['budget'] !== '' ? "Presupuesto: {$d['budget']}" : '', $d['gift_date'] !== '' ? "Fecha: {$d['gift_date']}" : '']));
}
/** El navegador recuerda esta página en la lista del inicio. */
function remember(string $label): string { return '<div hidden id="remember" data-label="' . e($label) . '"></div>'; }
function not_found(): never {
    http_response_code(404);
    page('Enlace no válido', head_band('Este enlace no funciona', 'Puede que esté cortado o que lo hayan borrado. Pide que te lo manden otra vez.'));
}

// ---------- datos ----------
/** Borra lo que tiene más de un año. Basta con hacerlo de vez en cuando, y fuera de las transacciones. */
function purge(): void {
    if (random_int(1, 20) !== 1) return;
    q('DELETE FROM ai_recoveries WHERE created_at < NOW() - INTERVAL 1 YEAR');
    q('DELETE FROM ai_draws WHERE created_at < NOW() - INTERVAL 1 YEAR');
}
/** @param array $who [pos => nombre] de quienes regalan. $names tiene todos los nombres. */
function save_draw(string $org, array $who, array $names, array $map, array $info): int {
    q('INSERT INTO ai_draws (owner_hash, title, budget, gift_date) VALUES (?,?,?,?)', [token_hash($org), ...$info]);
    $id = (int) db()->lastInsertId();
    foreach ($who as $i => $n) {
        $t = derive($org, "persona$i");
        q('INSERT INTO ai_people (draw_id, pos, name, token_hash, target) VALUES (?,?,?,?,?)', [$id, $i, $n, token_hash($t), lock($names[$map[$i]], $t)]);
    }
    return $id;
}
function find_recovery(string $col, string $token): array {
    $r = valid_token($token) ? q("SELECT * FROM ai_recoveries WHERE $col = ?", [token_hash($token)])->fetch() : false;
    if (!$r) not_found();
    $r['people'] = q('SELECT * FROM ai_recovery_people WHERE recovery_id = ? ORDER BY pos', [$r['id']])->fetchAll();
    $r['names'] = array_column($r['people'], 'name');
    return $r;
}

// ---------- pantallas ----------
$error = '';

if (isset($_REQUEST['org'])) {                                             // quien organiza
    $org = param('org');
    $d = valid_token($org) ? q('SELECT * FROM ai_draws WHERE owner_hash = ?', [token_hash($org)])->fetch() : false;
    if (!$d) not_found();
    if ($post && param('do') === 'borrar') { q('DELETE FROM ai_draws WHERE id = ?', [$d['id']]); redirect('../'); }
    $people = q('SELECT pos, name, target FROM ai_people WHERE draw_id = ? ORDER BY pos', [$d['id']])->fetchAll();

    if (isset($_GET['pasar'])) {
        $i = (int) $_GET['pasar'];
        if (!isset($people[$i])) redirect("./?org=$org");
        $p = $people[$i];
        $last = $i === count($people) - 1;
        $next = '<div class="row"><a class="btn" href="./?org=' . $org . ($last ? '' : '&amp;pasar=' . ($i + 1)) . '">' . ($last ? 'Ocultar y terminar' : 'Ocultar y pasar el móvil') . '</a></div>';
        page('Pasar el móvil', head_band('Pasar el móvil', 'Persona ' . ($i + 1) . ' de ' . count($people))
            . body(reveal($p['name'], unlock($p['target'], derive($org, "persona{$p['pos']}")), "Pásale el móvil a {$p['name']}", $next)
            . "<div class=\"row mid\"><a class=\"btn sm alt\" href=\"./?org=$org\">Salir</a></div>"));
    }
    $li = '';
    foreach ($people as $p) $li .= '<li><b>' . e($p['name']) . '</b>' . send(gift_msg($d, $p['name'], derive($org, "persona{$p['pos']}")), $p['name']) . '</li>';
    $own = url('org', $org);
    page($d['title'] ?: 'Sorteo hecho', remember('Sorteo: ' . ($d['title'] ?: 'amigo invisible'))
        . head_band($d['title'] ?: 'Sorteo hecho', count($people) . ' personas ya tienen a quién regalar. ' . details_line($d))
        . body("<div class=\"two\"><div><h2>Manda a cada uno el suyo</h2><p>Envía cada mensaje solo a su persona. Si alguien se olvida, vuelve aquí y mándaselo otra vez.</p><ul>$li</ul></div>
        <div><div class=\"box\"><h3>Guárdate este enlace</h3><p>Es la única forma de volver a esta página. No lo mandes al grupo: desde aquí se puede ver todo.</p><p class=\"msg\">" . e($own) . '</p><div class="row"><button type="button" class="btn sm alt" data-copy="' . e($own) . "\">Copiar enlace</button></div></div>
        <div class=\"box\"><h3>¿Estáis todos juntos?</h3><p>Pasad este móvil de mano en mano y que cada uno mire el suyo.</p><div class=\"row\"><a class=\"btn sm\" href=\"./?org=$org&amp;pasar=0\">Pasar el móvil</a></div></div>
        <div class=\"box\"><h3>Borrar el sorteo</h3><p>Los enlaces que ya hayas mandado dejarán de funcionar.</p><div class=\"row\">" . action('borrar', 'Borrar', $org, [], 'Sí, borrar para siempre') . '</div></div></div></div>'));
}

if (isset($_GET['s'])) {                                                   // mi resultado
    $s = param('s');
    $p = valid_token($s) ? q('SELECT p.name, p.target, d.title, d.budget, d.gift_date FROM ai_people p JOIN ai_draws d ON d.id = p.draw_id WHERE p.token_hash = ?', [token_hash($s)])->fetch() : false;
    if (!$p) not_found();
    page($p['title'] ?: 'Amigo invisible', remember("{$p['name']}: " . ($p['title'] ?: 'amigo invisible')) . head_band($p['title'] ?: 'Amigo invisible', details_line($p) ?: 'Tu resultado del sorteo.')
        . body(reveal($p['name'], unlock($p['target'], $s), "Hola, {$p['name']}") . '<p class="dim center">Guarda este enlace: si se te olvida, ábrelo otra vez.</p>'));
}

if (isset($_REQUEST['r'])) {                                               // el grupo responde
    $t = param('r');
    $r = find_recovery('group_hash', $t);
    $me = $r['names'][$r['me']];
    if (isset($_GET['ok'])) page('Gracias', head_band('Gracias, respuesta guardada', "Cuando hayan contestado los demás, $me sabrá a quién regala.")
        . body("<p>Si te has equivocado, puedes contestar otra vez y vale lo último.</p><div class=\"row\"><a class=\"btn sm alt\" href=\"./?r=$t\">Cambiar mi respuesta</a></div>"));
    if ($r['redraw_id'] !== null) page('Ya está resuelto', head_band('Ya está resuelto', "$me ya no necesita más respuestas."));
    $who = param('who'); $to = param('to');
    if ($post) {
        $ok = fn($x) => ctype_digit($x) && isset($r['names'][(int) $x]);
        if (!$ok($who) || !$ok($to) || (int) $who === (int) $r['me']) $error = 'Elige tu nombre y a quién regalas.';
        elseif ((int) $who === (int) $to) $error = 'No puedes regalarte a ti mismo.';
        else {
            q('UPDATE ai_recovery_people SET answer = ?, forgot = 0 WHERE recovery_id = ? AND pos = ?', [sodium_crypto_box_seal((string) (int) $to, $r['pubkey']), $r['id'], (int) $who]);
            redirect("./?r=$t&ok=1");
        }
    }
    $others = $r['names']; unset($others[$r['me']]);
    page("Ayuda a $me", head_band("$me necesita tu ayuda", 'Se ha olvidado de a quién regala. Di quién te ha tocado a ti y lo sacará por descarte.')
        . body("<div class=\"two\"><form method=\"post\" action=\"./\"><input type=\"hidden\" name=\"r\" value=\"$t\">
        <label for=\"who\">¿Quién eres?</label><select id=\"who\" name=\"who\" required>" . options($others, $who, 'Elige tu nombre') . '</select>
        <label for="to">¿A quién regalas tú?</label><select id="to" name="to" required>' . options($r['names'], $to, 'Elige a quién regalas') . '</select>' . err($error) . '<div class="row"><button class="btn">Guardar en secreto</button></div></form>
        <div class="box"><h3>¿Quién verá mi respuesta?</h3><p>Nadie. Se guarda cifrada y solo sirve para descartar: ' . e($me) . ' verá quién ha contestado y, al final, el nombre que falta.</p><p>Si tú tampoco te acuerdas, no contestes y avisa a ' . e($me) . '.</p></div></div>'));
}

if (isset($_REQUEST['mio'])) {                                             // quien se ha olvidado
    $t = param('mio');
    $r = find_recovery('owner_hash', $t);
    $names = $r['names']; $me = (int) $r['me'];
    $keys = recovery_keys($t);
    $answers = [];
    foreach ($r['people'] as $p) if ($p['answer'] !== null) {
        $a = sodium_crypto_box_seal_open($p['answer'], $keys);
        if ($a !== false) $answers[(int) $p['pos']] = (int) $a;
    }
    $stamp = substr(hash('sha256', $r['redraw_id'] . implode('', array_map(fn($p) => $p['forgot'] . $p['answer'] . '|', $r['people']))), 0, 16);
    if (isset($_GET['estado'])) { header('Content-Type: text/plain'); echo $stamp; exit; }

    $pending = array_filter($r['people'], fn($p) => $p['answer'] === null && !$p['forgot'] && (int) $p['pos'] !== $me);
    $cand = candidates(count($names), $me, $answers);
    $clash = clashes($answers);
    $org = derive($t, 'reparto');

    if ($post) {
        $do = param('do');
        if ($do === 'borrar') {
            tx(function () use ($r) { q('DELETE FROM ai_recoveries WHERE id = ?', [$r['id']]); q('DELETE FROM ai_draws WHERE id = ?', [$r['redraw_id']]); });
            redirect('../');
        }
        if ($do === 'olvido' && $r['redraw_id'] === null) q('UPDATE ai_recovery_people SET forgot = 1 - forgot WHERE recovery_id = ? AND pos = ? AND answer IS NULL', [$r['id'], (int) param('pos')]);
        if ($do === 'deshacer') q('DELETE FROM ai_draws WHERE id = ?', [$r['redraw_id']]);
        if ($do === 'repartir' && $r['redraw_id'] === null && !$pending && !$clash && count($cand) > 1) {
            $who = array_diff_key($names, $answers);
            $map = assign(array_keys($who), array_keys(array_diff_key($names, array_flip($answers))), fn($a, $b) => $a !== $b);
            tx(fn() => q('UPDATE ai_recoveries SET redraw_id = ? WHERE id = ?', [save_draw($org, $who, $names, $map, ['', '', '']), $r['id']]));
        }
        redirect("./?mio=$t");
    }

    $msg = "{$names[$me]} se ha olvidado de a quién regala. Entra y di en secreto quién te ha tocado a ti. Nadie verá tu respuesta:\n" . url('r', derive($t, 'grupo'));
    if ($r['redraw_id'] !== null) {
        $li = ''; $mine = '';
        foreach (q('SELECT * FROM ai_people WHERE draw_id = ? ORDER BY pos', [$r['redraw_id']])->fetchAll() as $p) {
            $pt = derive($org, "persona{$p['pos']}");
            if ((int) $p['pos'] === $me) $mine = unlock($p['target'], $pt);
            else $li .= '<li><b>' . e($p['name']) . '</b>' . send(gift_msg(['title' => ''], $p['name'], $pt), $p['name']) . '</li>';
        }
        $out = reveal($names[$me], $mine, "Hola, {$names[$me]}") . "<div class=\"box\"><h3>Manda el suyo a quien también se olvidó</h3><ul>$li</ul><div class=\"row\">" . action('deshacer', 'Deshacer el reparto', $t, [], 'Sí, deshacer') . '</div></div>';
    } elseif ($clash) {
        $l = implode('; ', array_map(fn($g) => implode(' y ', array_map(fn($i) => $names[$i], $g)), $clash));
        $out = '<div class="box"><h3>Alguien se ha equivocado</h3><p>' . e($l) . ' dicen que regalan a la misma persona. Pídeles que lo comprueben y contesten otra vez con el mismo enlace.</p></div>';
    } elseif (!$cand) $out = '<div class="box"><h3>Las respuestas no cuadran</h3><p>Con lo que han dicho no queda nadie posible para ti. Comprueba que la lista de nombres está completa y pide al grupo que revise sus respuestas.</p></div>';
    elseif (count($cand) === 1) $out = reveal($names[$me], $names[$cand[0]], '¡Ya lo tenemos!');
    elseif (!$pending) $out = '<div class="box"><h3>Por descarte no se puede saber</h3><p>Os habéis olvidado varios y quedan ' . count($cand) . ' nombres posibles para ti. Podéis repartiros de nuevo los que quedan: nadie se queda sin regalo y el resto no nota nada.</p><p class="dim">Si alguno ya compró el regalo, habladlo antes.</p><div class="row">' . action('repartir', 'Repartir los que quedan', $t) . '</div></div>';
    else $out = '<div class="box"><h3>' . (count($pending) === 1 ? 'Falta 1 respuesta' : 'Faltan ' . count($pending) . ' respuestas') . '</h3><p>En cuanto lleguen, aquí verás a quién regalas. La página se actualiza sola.</p></div>';

    $li = '';
    foreach ($r['people'] as $p) if ((int) $p['pos'] !== $me) $li .= '<li><b>' . e($p['name']) . '</b>' . ($p['answer'] !== null ? '<span class="dim">Ha respondido</span>'
        : ($r['redraw_id'] !== null ? '' : action('olvido', $p['forgot'] ? 'Sí se acuerda' : 'Tampoco se acuerda', $t, ['pos' => $p['pos']]))) . '</li>';
    $n = count($names) - 1;
    page('Recuperar el mío', remember("{$names[$me]}: recuperar el mío") . "<div hidden id=\"poll\" data-stamp=\"$stamp\"></div>"
        . head_band("{$names[$me]}, vamos a recuperar el tuyo", 'Han respondido ' . count($answers) . " de $n.")
        . body("<div class=\"two\"><div>$out" . ($r['redraw_id'] === null ? '<div class="box"><h3>Mensaje para el grupo</h3><p class="msg">' . e($msg) . '</p><div class="row">' . send($msg) . '</div></div>' : '') . '</div>
        <div><h2>Quién ha respondido</h2><div class="meter"><i style="width:' . round(100 * count($answers) / $n) . "%\"></i></div><ul>$li</ul>
        <p class=\"dim\">Guarda la dirección de esta página para volver, y no la compartas: aquí sale tu resultado.</p><div class=\"row\"><button type=\"button\" class=\"btn sm alt\" data-copy=\"" . e(url('mio', $t)) . '">Copiar mi enlace</button>' . action('borrar', 'Borrar', $t, [], 'Sí, borrar todo') . '</div></div></div>'));
}

// ---------- formularios nuevos ----------
$nuevo = param('nuevo');
if ($nuevo !== 'sorteo' && $nuevo !== 'recuperar') redirect('../');
$text = param('names');
$pairs = [];
if ($post) {
    [$names, $error] = parse_names($text);
    if ($nuevo === 'sorteo') {
        $info = array_map(fn($k) => mb_substr(param($k), 0, 60), ['title', 'budget', 'date']);
        foreach (array_slice(is_array($_POST['pairs'] ?? null) ? $_POST['pairs'] : [], 0, 500) as $p) {
            $p = is_string($p) ? explode('|', $p) : [];
            $i = array_search($p[0] ?? '', $names, true); $j = array_search($p[1] ?? '', $names, true);
            if ($i !== false && $j !== false && $i !== $j) $pairs[] = [$i, $j];
        }
        if (!$error) {
            $map = draw(count($names), $pairs);
            if ($map) {
                $org = new_token();
                purge();
                tx(function () use ($org, $names, $map, $info) { save_draw($org, $names, $names, $map, $info); });
                redirect("./?org=$org");
            }
            $error = 'Con esas parejas prohibidas no hay reparto posible. Quita alguna.';
        }
    } elseif (!$error) {
        $me = array_search(param('me'), $names, true);
        if ($me === false) $error = 'Elige tu nombre.';
        else {
            $t = new_token();
            purge();
            tx(function () use ($t, $names, $me) {
                q('INSERT INTO ai_recoveries (owner_hash, group_hash, pubkey, me) VALUES (?,?,?,?)', [token_hash($t), token_hash(derive($t, 'grupo')), sodium_crypto_box_publickey(recovery_keys($t)), $me]);
                $id = db()->lastInsertId();
                foreach ($names as $i => $n) q('INSERT INTO ai_recovery_people (recovery_id, pos, name) VALUES (?,?,?)', [$id, $i, $n]);
            });
            redirect("./?mio=$t");
        }
    }
}
$area = '<label for="names">' . ($nuevo === 'sorteo' ? 'Participantes, uno por línea' : 'Todos los participantes, uno por línea')
    . '</label><textarea id="names" name="names" rows="9" required placeholder="Marta&#10;Joan&#10;Aina">' . e($text) . '</textarea><p class="dim" id="count"></p>';
if ($nuevo === 'sorteo') {
    $f = fn($id, $label, $ph) => "<label for=\"$id\">$label (opcional)</label><input id=\"$id\" name=\"$id\" maxlength=\"60\" placeholder=\"$ph\" value=\"" . e(param($id)) . '">';
    $li = '';
    foreach ($pairs as [$i, $j]) $li .= '<li data-pair="' . e("{$names[$i]}|{$names[$j]}") . '"></li>';
    page('Nuevo sorteo', head_band('Nuevo sorteo', 'Escribe los nombres y reparte. Nadie se toca a sí mismo.') . body("<form method=\"post\" action=\"./\" class=\"two\"><input type=\"hidden\" name=\"nuevo\" value=\"sorteo\"><div>$area</div><div>"
        . $f('title', 'Nombre del grupo', 'Cena de Nochebuena') . $f('budget', 'Presupuesto', 'Hasta 20 €') . $f('date', 'Cuándo se dan los regalos', '6 de enero')
        . '<label for="pa">Quiénes no se pueden tocar entre sí (opcional)</label><div class="pair"><select id="pa" data-names="Persona"></select><select id="pb" data-names="Persona" aria-label="Segunda persona"></select><button type="button" class="btn sm alt" id="addpair">Añadir</button></div>'
        . "<ul id=\"pairs\">$li</ul>" . err($error) . '<div class="row"><button class="btn">Sortear</button></div></div></form>'));
}
page('Recuperar el mío', head_band('Recuperar el mío', 'El resto del grupo dice en secreto a quién regala, y tú descubres el nombre que falta.') . body("<form method=\"post\" action=\"./\" class=\"two\"><input type=\"hidden\" name=\"nuevo\" value=\"recuperar\"><div>$area</div><div>
    <label for=\"me\">¿Quién eres tú, que te has olvidado?</label><select id=\"me\" name=\"me\" data-names=\"Elige tu nombre\" data-value=\"" . e(param('me')) . '" required></select>' . err($error) . '<div class="row"><button class="btn">Pedir ayuda al grupo</button></div>
    <p class="dim">Tienen que estar todos los nombres del sorteo, también el tuyo. Si falta uno, el descarte falla.</p>
    <div class="box"><h3>¿Hicisteis el sorteo aquí?</h3><p>Es más rápido: pide a quien lo organizó que te vuelva a mandar tu enlace.</p></div></div></form>'));

<?php
declare(strict_types=1);
require __DIR__ . '/inc/base.php';
require __DIR__ . '/inc/art.php';

// Cada herramienta nueva es una carpeta con su index.php y su bloque aquí.
page('Web tools', '<section class="hero band"><div class="wrap"><div class="txt"><h1>Amigo invisible</h1>
<p>Haz el sorteo y manda a cada persona el suyo. Si alguien se olvida de quién le tocó, el grupo le ayuda a recuperarlo sin destapar a nadie.</p>
<div class="row"><a class="btn" href="amigo-invisible/?nuevo=sorteo">Hacer un sorteo</a><a class="btn alt" href="amigo-invisible/?nuevo=recuperar">He olvidado el mío</a></div></div>' . gifts_svg() . '</div></section>
<section class="ways band"><div class="wrap"><div><h2>Cómo se recupera uno olvidado</h2><p>Todos menos quien se ha olvidado entran y dicen en secreto a quién regalan. El único nombre que nadie ha dicho es el que falta.</p><p>Sirve también si el sorteo se hizo con papelitos o en otra web.</p></div>
<div id="mine" hidden><h2>Abierto en este navegador</h2><ul></ul></div></div></section>', true);

<?php
declare(strict_types=1);

function gift_box(int $x, int $w, int $h, string $c, string $dark, string $rib, string $tag): string {
    $y = 330 - $h; $m = intdiv(2 * $x + $w, 2);
    [$a, $b, $c1, $d, $f] = [$x + $w * .72, $w * .28, $x - 6, $w + 12, $m - 9];
    [$y1, $y2, $y3, $y4, $y5, $m1, $m2] = [$y - 4, $y + 22, $y + 50, $y + 64, $y + 48, $m - 6, $m - 41];
    $ty = $y + 72; [$fill, $size] = $tag === '?' ? ['#ffd84d', 28] : ['#fff', 20];
    return "<path d='M$x {$y}h{$w}v{$h}h-{$w}z' fill='$c'/><path d='M$a {$y}h{$b}v{$h}h-{$b}z' fill='$dark'/><path d='M$f {$y}h18v{$h}h-18z' fill='$rib'/>
<path d='M$c1 {$y1}h{$d}v26h-{$d}z' fill='$c'/><path d='M$c1 {$y2}h{$d}v6h-{$d}z' fill='$dark'/><path d='M$f {$y1}h18v26h-18z' fill='$rib'/>
<path d='M$m {$y1}c-14-40-58-44-54-18 3 18 34 20 54 18c20 2 51 0 54-18c4-26-40-22-54 18z' fill='none' stroke='$rib' stroke-width='11' stroke-linejoin='round'/>
<path d='M$m {$y2}L$m1 $y3' stroke='#2c0713' stroke-width='2'/><g transform='rotate(-6 $m $y4)'><rect x='$m2' y='$y5' width='82' height='34' rx='6' fill='$fill'/><text x='$m' y='$ty' text-anchor='middle' font-family='Gabarito,sans-serif' font-weight='700' font-size='$size' fill='#2c0713'>$tag</text></g>";
}

function gifts_svg(): string {
    return '<svg viewBox="0 0 560 330" role="img" aria-label="Cinco regalos con etiqueta; una lleva un interrogante"><ellipse cx="280" cy="330" rx="280" ry="26" fill="#7d0a2c"/>'
        . gift_box(38, 118, 190, '#e8839f', '#cf6484', '#fff', 'Marta') . gift_box(394, 126, 214, '#f6b9c8', '#e296aa', '#7d0a2c', 'Joan')
        . gift_box(222, 128, 236, '#8fd3f0', '#68b6d8', '#7d0a2c', '?') . gift_box(128, 118, 130, '#fff', '#ecd3da', '#d43b66', 'Pau')
        . gift_box(322, 108, 118, '#d43b66', '#b52650', '#fff', 'Aina') . '</svg>';
}

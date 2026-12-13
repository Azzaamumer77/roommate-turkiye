<?php

// Draws the original room illustrations used by the sample listings.
// Run: php scripts/generate-preview-images.php

$out = __DIR__.'/../public/preview';
is_dir($out) || mkdir($out, 0755, true);

// wall, floor, sofa/bed, accent, sky
$palettes = [
    ['f3e9dc', 'c89f7a', '2f6f73', 'f08a5d', 'a9d6e5'],
    ['e3eee9', 'b58b68', 'd9795d', '2f6f73', 'bde0fe'],
    ['ece7f2', 'a98467', '55628c', 'e9b44c', 'cfe8ef'],
    ['f7ead9', '9c7a5b', '6a8f5a', 'd96c75', 'ffd6a5'],
    ['e6ecf5', 'bc9a7c', '3d5a80', 'ee6c4d', 'c2dfe3'],
    ['f5e4e1', 'ad8a6e', '7a5c7e', '4f9d9d', 'b8e0d2'],
];

foreach ($palettes as $i => [$wall, $floor, $main, $accent, $sky]) {
    $s = 2; // supersample, then scale down for smooth edges
    $img = imagecreatetruecolor(1200 * $s, 800 * $s);
    $c = fn (string $hex) => imagecolorallocate($img, ...array_map('hexdec', str_split($hex, 2)));
    $box = function (int $x, int $y, int $w, int $h, string $hex, int $r = 0) use ($img, $c, $s) {
        [$x, $y, $w, $h, $r] = [$x * $s, $y * $s, $w * $s, $h * $s, $r * $s];
        $col = $c($hex);
        imagefilledrectangle($img, $x + $r, $y, $x + $w - $r, $y + $h, $col);
        imagefilledrectangle($img, $x, $y + $r, $x + $w, $y + $h - $r, $col);
        foreach ([[$x + $r, $y + $r], [$x + $w - $r, $y + $r], [$x + $r, $y + $h - $r], [$x + $w - $r, $y + $h - $r]] as [$cx, $cy]) {
            $r && imagefilledellipse($img, $cx, $cy, 2 * $r, 2 * $r, $col);
        }
    };
    $dot = fn (int $x, int $y, int $d, string $hex) => imagefilledellipse($img, $x * $s, $y * $s, $d * $s, $d * $s, $c($hex));

    $flip = $i % 2 === 1;
    $box(0, 0, 1200, 800, $wall);
    $box(0, 590, 1200, 210, $floor);
    $box(0, 590, 1200, 10, 'ffffff');

    // window
    $wx = $flip ? 690 : 110;
    $box($wx, 90, 400, 300, 'ffffff', 12);
    $box($wx + 16, 106, 368, 268, $sky, 6);
    $dot($wx + 300, 170, 70, 'ffe08a');
    $box($wx + 40, 280, 70, 94, '8fb4c4');
    $box($wx + 120, 240, 90, 134, '79a2b5');
    $box($wx + 220, 300, 80, 74, '8fb4c4');
    $box($wx + 194, 106, 10, 268, 'ffffff');

    // shelf and picture
    $px = $flip ? 180 : 780;
    $box($px, 130, 150, 190, 'ffffff', 8);
    $box($px + 14, 144, 122, 162, $accent, 4);
    $dot($px + 75, 205, 60, $wall);
    $box($px + 170, 240, 130, 12, '6b4f3a', 4);
    $box($px + 185, 190, 22, 50, $main);
    $box($px + 212, 200, 22, 40, $accent);
    $box($px + 239, 185, 22, 55, '33415c');

    // sofa or bed
    $sx = $flip ? 90 : 420;
    $box($sx, 420, 640, 190, $main, 34);
    $box($sx + 30, 390, 580, 100, $main, 30);
    $box($sx + 70, 440, 150, 100, $accent, 24);
    $box($sx + 250, 450, 150, 90, 'ffffff', 24);
    $box($sx - 20, 520, 680, 120, $main, 26);
    $box($sx + 40, 640, 24, 46, '4a3526');
    $box($sx + 576, 640, 24, 46, '4a3526');

    // plant and lamp
    $lx = $flip ? 900 : 150;
    $box($lx + 30, 570, 90, 110, 'c0664a', 14);
    foreach ([[75, 480, 120], [35, 520, 90], [115, 515, 95], [70, 425, 80]] as [$dx, $y, $d]) {
        $dot($lx + $dx, $y, $d, '4f8a5b');
    }
    $box(0, 700, 1200, 100, $floor);
    $box($flip ? 260 : 380, 700, 560, 60, $accent, 30);

    $small = imagecreatetruecolor(1200, 800);
    imagecopyresampled($small, $img, 0, 0, 0, 0, 1200, 800, 1200 * $s, 800 * $s);
    imagepng($small, "$out/scene-".($i + 1).'.png', 9);
}

echo "Wrote 6 images to public/preview\n";

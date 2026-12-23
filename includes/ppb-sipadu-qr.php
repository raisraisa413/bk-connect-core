<?php
/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG Generator (Zero-Dependency)
 * Supports Byte mode, Error Correction Level M (15%), Versions 1..10 (up to 213 bytes).
 * Digunakan oleh SI-PADU-BK untuk mencetak QR verifikasi keaslian Surat Keterangan
 * tanpa membocorkan URL bertanda tangan ke layanan API pihak ketiga.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('ppb_sipadu_qr_svg')) {
function ppb_sipadu_qr_gf_tables() {
    static $tables = null;
    if ($tables !== null) {
        return $tables;
    }
    $exp = array_fill(0, 512, 0);
    $log = array_fill(0, 256, 0);
    $x = 1;
    for ($i = 0; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x <<= 1;
        if ($x & 0x100) {
            $x ^= 0x11d;
        }
    }
    for ($i = 255; $i < 512; $i++) {
        $exp[$i] = $exp[$i - 255];
    }
    $tables = ['exp' => $exp, 'log' => $log];
    return $tables;
}

function ppb_sipadu_qr_rs_gen($degree) {
    $t = ppb_sipadu_qr_gf_tables();
    $exp = $t['exp'];
    $log = $t['log'];
    $poly = [1];
    for ($i = 0; $i < $degree; $i++) {
        $next = array_fill(0, count($poly) + 1, 0);
        for ($j = 0; $j < count($poly); $j++) {
            $next[$j] ^= $poly[$j];
            if ($poly[$j] !== 0) {
                $next[$j + 1] ^= $exp[$log[$poly[$j]] + $i];
            }
        }
        $poly = $next;
    }
    return $poly;
}

function ppb_sipadu_qr_rs_encode(array $data, $ec_count) {
    $t = ppb_sipadu_qr_gf_tables();
    $exp = $t['exp'];
    $log = $t['log'];
    $gen = ppb_sipadu_qr_rs_gen($ec_count);
    $rem = array_merge($data, array_fill(0, $ec_count, 0));
    $n = count($data);
    for ($i = 0; $i < $n; $i++) {
        $factor = $rem[$i];
        if ($factor !== 0) {
            $lf = $log[$factor];
            for ($j = 0; $j <= $ec_count; $j++) {
                if ($gen[$j] !== 0) {
                    $rem[$i + $j] ^= $exp[$log[$gen[$j]] + $lf];
                }
            }
        }
    }
    return array_slice($rem, $n, $ec_count);
}

function ppb_sipadu_qr_bch_format($mask) {
    // ECC Level M indicator = 00
    $data = (0 << 3) | ($mask & 7);
    $d = $data << 10;
    for ($i = 4; $i >= 0; $i--) {
        if ($d & (1 << ($i + 10))) {
            $d ^= (0x537 << $i);
        }
    }
    return (($data << 10) | ($d & 0x3ff)) ^ 0x5412;
}

function ppb_sipadu_qr_bch_version($version) {
    $d = $version << 12;
    for ($i = 5; $i >= 0; $i--) {
        if ($d & (1 << ($i + 12))) {
            $d ^= (0x1f25 << $i);
        }
    }
    return ($version << 12) | ($d & 0xfff);
}

function ppb_sipadu_qr_version_specs() {
    // ECC Level M specs for Versions 1..10: [ec_per_block, [data_len_per_block...], alignment_centers]
    return [
        1  => [10, [16], []],
        2  => [16, [28], [6, 18]],
        3  => [26, [44], [6, 22]],
        4  => [18, [32, 32], [6, 26]],
        5  => [24, [43, 43], [6, 30]],
        6  => [16, [27, 27, 27, 27], [6, 34]],
        7  => [18, [31, 31, 31, 31], [6, 22, 38]],
        8  => [22, [38, 38, 39, 39], [6, 24, 42]],
        9  => [22, [36, 36, 36, 37, 37], [6, 26, 46]],
        10 => [26, [43, 43, 43, 43, 44], [6, 28, 50]],
    ];
}

function ppb_sipadu_qr_matrix($text) {
    $bytes = array_values(unpack('C*', (string) $text));
    $len   = count($bytes);
    $specs = ppb_sipadu_qr_version_specs();

    $version = 0;
    $ec_len  = 0;
    $blocks  = [];
    $align   = [];
    $total_data = 0;
    foreach ($specs as $v => $sp) {
        $cap_cw = array_sum($sp[1]);
        $hdr_bits = 4 + ($v <= 9 ? 8 : 16);
        $max_bytes = intdiv($cap_cw * 8 - $hdr_bits, 8);
        if ($len <= $max_bytes) {
            $version = $v;
            $ec_len  = $sp[0];
            $blocks  = $sp[1];
            $align   = $sp[2];
            $total_data = $cap_cw;
            break;
        }
    }
    if ($version === 0) {
        return null;
    }

    // Build bit stream: Byte mode (0100) + length + payload + terminator + padding
    $bits = [];
    $push_bits = function ($val, $count) use (&$bits) {
        for ($i = $count - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    };
    $push_bits(0b0100, 4);
    $push_bits($len, $version <= 9 ? 8 : 16);
    foreach ($bytes as $b) {
        $push_bits($b, 8);
    }

    $max_bits = $total_data * 8;
    $term = min(4, $max_bits - count($bits));
    for ($i = 0; $i < $term; $i++) {
        $bits[] = 0;
    }
    while (count($bits) % 8 !== 0) {
        $bits[] = 0;
    }

    $data_cw = [];
    for ($i = 0; $i < count($bits); $i += 8) {
        $v = 0;
        for ($j = 0; $j < 8; $j++) {
            $v = ($v << 1) | $bits[$i + $j];
        }
        $data_cw[] = $v;
    }
    $pad = [0xec, 0x11];
    $pi = 0;
    while (count($data_cw) < $total_data) {
        $data_cw[] = $pad[$pi % 2];
        $pi++;
    }

    // Split into blocks and compute Reed-Solomon EC codewords
    $data_blocks = [];
    $ec_blocks   = [];
    $offset = 0;
    $max_db = 0;
    foreach ($blocks as $blen) {
        $db = array_slice($data_cw, $offset, $blen);
        $offset += $blen;
        $data_blocks[] = $db;
        $ec_blocks[]   = ppb_sipadu_qr_rs_encode($db, $ec_len);
        if ($blen > $max_db) {
            $max_db = $blen;
        }
    }

    // Interleave data and EC codewords
    $final_cw = [];
    for ($i = 0; $i < $max_db; $i++) {
        foreach ($data_blocks as $db) {
            if ($i < count($db)) {
                $final_cw[] = $db[$i];
            }
        }
    }
    for ($i = 0; $i < $ec_len; $i++) {
        foreach ($ec_blocks as $eb) {
            $final_cw[] = $eb[$i];
        }
    }

    // Initialize matrix: -1 = empty, 0 = light, 1 = dark
    $size = 17 + 4 * $version;
    $m = array_fill(0, $size, array_fill(0, $size, -1));
    $func = array_fill(0, $size, array_fill(0, $size, false));

    $set_func = function ($r, $c, $val) use (&$m, &$func, $size) {
        if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
            $m[$r][$c] = $val ? 1 : 0;
            $func[$r][$c] = true;
        }
    };

    // Finder patterns + separators
    $draw_finder = function ($tr, $tc) use ($set_func) {
        for ($dr = -1; $dr <= 7; $dr++) {
            for ($dc = -1; $dc <= 7; $dc++) {
                $dark = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6) && (
                    $dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 ||
                    ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)
                );
                $set_func($tr + $dr, $tc + $dc, $dark);
            }
        }
    };
    $draw_finder(0, 0);
    $draw_finder(0, $size - 7);
    $draw_finder($size - 7, 0);

    // Alignment patterns
    if (!empty($align)) {
        $ac = count($align);
        for ($i = 0; $i < $ac; $i++) {
            for ($j = 0; $j < $ac; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $ac - 1) || ($i === $ac - 1 && $j === 0)) {
                    continue;
                }
                $cr = $align[$i];
                $cc = $align[$j];
                for ($dr = -2; $dr <= 2; $dr++) {
                    for ($dc = -2; $dc <= 2; $dc++) {
                        $dark = (max(abs($dr), abs($dc)) !== 1);
                        $set_func($cr + $dr, $cc + $dc, $dark);
                    }
                }
            }
        }
    }

    // Timing patterns
    for ($i = 8; $i < $size - 8; $i++) {
        $bit = ($i % 2 === 0);
        if (!$func[6][$i]) {
            $set_func(6, $i, $bit);
        }
        if (!$func[$i][6]) {
            $set_func($i, 6, $bit);
        }
    }

    // Dark module
    $set_func($size - 8, 8, true);

    // Reserve format info cells
    for ($i = 0; $i < 9; $i++) {
        if (!$func[8][$i]) { $set_func(8, $i, false); }
        if (!$func[$i][8]) { $set_func($i, 8, false); }
    }
    for ($i = 0; $i < 8; $i++) {
        $set_func(8, $size - 1 - $i, false);
        if ($i < 7) {
            $set_func($size - 1 - $i, 8, false);
        }
    }

    // Version info for V7+
    if ($version >= 7) {
        $vbits = ppb_sipadu_qr_bch_version($version);
        for ($i = 0; $i < 18; $i++) {
            $bit = (($vbits >> $i) & 1) === 1;
            $r = intdiv($i, 3);
            $c = $size - 11 + ($i % 3);
            $set_func($r, $c, $bit);
            $set_func($c, $r, $bit);
        }
    }

    // Place data + EC bits in zigzag columns
    $data_bits = [];
    foreach ($final_cw as $cw) {
        for ($i = 7; $i >= 0; $i--) {
            $data_bits[] = ($cw >> $i) & 1;
        }
    }
    $bi = 0;
    $nb = count($data_bits);
    $up = true;
    for ($col = $size - 1; $col > 0; $col -= 2) {
        if ($col === 6) {
            $col--;
        }
        for ($step = 0; $step < $size; $step++) {
            $row = $up ? ($size - 1 - $step) : $step;
            for ($dx = 0; $dx < 2; $dx++) {
                $c = $col - $dx;
                if (!$func[$row][$c]) {
                    $m[$row][$c] = ($bi < $nb) ? $data_bits[$bi++] : 0;
                }
            }
        }
        $up = !$up;
    }

    // Evaluate all 8 mask patterns and choose lowest penalty
    $best_mask = 0;
    $best_score = PHP_INT_MAX;
    $best_grid = null;

    for ($mask = 0; $mask < 8; $mask++) {
        $g = $m;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($func[$r][$c]) continue;
                switch ($mask) {
                    case 0: $inv = (($r + $c) % 2 === 0); break;
                    case 1: $inv = ($r % 2 === 0); break;
                    case 2: $inv = ($c % 3 === 0); break;
                    case 3: $inv = (($r + $c) % 3 === 0); break;
                    case 4: $inv = ((intdiv($r, 2) + intdiv($c, 3)) % 2 === 0); break;
                    case 5: $inv = ((($r * $c) % 2 + ($r * $c) % 3) === 0); break;
                    case 6: $inv = (((($r * $c) % 2 + ($r * $c) % 3) % 2) === 0); break;
                    default: $inv = (((($r + $c) % 2 + ($r * $c) % 3) % 2) === 0); break;
                }
                if ($inv) {
                    $g[$r][$c] ^= 1;
                }
            }
        }

        // Apply format bits
        $fbits = ppb_sipadu_qr_bch_format($mask);
        for ($i = 0; $i < 15; $i++) {
            $bit = ($fbits >> $i) & 1;
            // Around top-left finder
            if ($i < 6) { $g[$i][8] = $bit; }
            elseif ($i < 8) { $g[$i + 1][8] = $bit; }
            else { $g[$size - 15 + $i][8] = $bit; }

            if ($i < 8) { $g[8][$size - 1 - $i] = $bit; }
            elseif ($i < 9) { $g[8][15 - $i] = $bit; }
            else { $g[8][14 - $i] = $bit; }
        }
        $g[$size - 8][8] = 1;

        // Compute penalty (N1..N4)
        $score = 0;
        // N1: horizontal & vertical runs
        for ($r = 0; $r < $size; $r++) {
            $run = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($g[$r][$c] === $g[$r][$c - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) $score += ($run - 2);
                    $run = 1;
                }
            }
            if ($run >= 5) $score += ($run - 2);
        }
        for ($c = 0; $c < $size; $c++) {
            $run = 1;
            for ($r = 1; $r < $size; $r++) {
                if ($g[$r][$c] === $g[$r - 1][$c]) {
                    $run++;
                } else {
                    if ($run >= 5) $score += ($run - 2);
                    $run = 1;
                }
            }
            if ($run >= 5) $score += ($run - 2);
        }
        // N2: 2x2 blocks
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $g[$r][$c];
                if ($v === $g[$r][$c + 1] && $v === $g[$r + 1][$c] && $v === $g[$r + 1][$c + 1]) {
                    $score += 3;
                }
            }
        }
        // N3: finder-like patterns
        $pat1 = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0];
        $pat2 = [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c <= $size - 11; $c++) {
                $ok1 = true; $ok2 = true;
                for ($k = 0; $k < 11; $k++) {
                    if ($g[$r][$c + $k] !== $pat1[$k]) $ok1 = false;
                    if ($g[$r][$c + $k] !== $pat2[$k]) $ok2 = false;
                }
                if ($ok1 || $ok2) $score += 40;
            }
        }
        for ($c = 0; $c < $size; $c++) {
            for ($r = 0; $r <= $size - 11; $r++) {
                $ok1 = true; $ok2 = true;
                for ($k = 0; $k < 11; $k++) {
                    if ($g[$r + $k][$c] !== $pat1[$k]) $ok1 = false;
                    if ($g[$r + $k][$c] !== $pat2[$k]) $ok2 = false;
                }
                if ($ok1 || $ok2) $score += 40;
            }
        }
        // N4: dark ratio
        $dark = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                $dark += $g[$r][$c];
            }
        }
        $pct = ($dark * 100) / ($size * $size);
        $score += (int) (floor(abs($pct - 50) / 5) * 10);

        if ($score < $best_score) {
            $best_score = $score;
            $best_mask = $mask;
            $best_grid = $g;
        }
    }

    return $best_grid;
}

function ppb_sipadu_qr_svg($text, $px = 128, $quiet = 4) {
    $grid = ppb_sipadu_qr_matrix($text);
    if (!is_array($grid) || empty($grid)) {
        return '';
    }
    $n = count($grid);
    $vb = $n + ($quiet * 2);
    $d = '';
    for ($r = 0; $r < $n; $r++) {
        $c = 0;
        while ($c < $n) {
            if ($grid[$r][$c] === 1) {
                $start = $c;
                while ($c < $n && $grid[$r][$c] === 1) {
                    $c++;
                }
                $w = $c - $start;
                $x = $start + $quiet;
                $y = $r + $quiet;
                $d .= "M{$x},{$y}h{$w}v1h-{$w}z";
            } else {
                $c++;
            }
        }
    }
    $px = max(64, (int) $px);
    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %d %d" width="%d" height="%d" shape-rendering="crispEdges" role="img" aria-label="QR Code Verifikasi SI-PADU-BK">'
        . '<rect width="%d" height="%d" fill="#ffffff"/>'
        . '<path d="%s" fill="#0D3B22"/>'
        . '</svg>',
        $vb,
        $vb,
        $px,
        $px,
        $vb,
        $vb,
        $d
    );
}
}

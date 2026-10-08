<?php
// Hàm thuần (không cần database) - dùng chung cho web và unit test.
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function vnd($n) { return number_format((float)$n, 0, ',', '.') . ' VND'; }

function validUsername($u) { return (bool)preg_match('/^[A-Za-z0-9_.]{3,50}$/', (string)$u); }
function validEmail($v) { $v = (string)$v; return strlen($v) <= 100 && filter_var($v, FILTER_VALIDATE_EMAIL) !== false; }
function validPassword($p) { $l = strlen((string)$p); return $l >= 6 && $l <= 72; }
function validPhone($p) { return (bool)preg_match('/^(0|\+84)\d{9}$/', (string)$p); }
function clampQty($q) { return max(1, min(99, (int)$q)); }
function orderCode($id) { return 'TK' . str_pad((string)(int)$id, 6, '0', STR_PAD_LEFT); }

// Thuật toán Luhn: 13-19 chữ số (cho phép khoảng trắng / gạch ngang)
function luhnValid($num) {
    $d = preg_replace('/[\s-]/', '', (string)$num);
    if (!preg_match('/^\d{13,19}$/', $d)) return false;
    $sum = 0; $alt = false;
    for ($i = strlen($d) - 1; $i >= 0; $i--) {
        $n = (int)$d[$i];
        if ($alt) { $n *= 2; if ($n > 9) $n -= 9; }
        $sum += $n; $alt = !$alt;
    }
    return $sum % 10 === 0;
}
function cardBrand($num) {
    $d = preg_replace('/\D/', '', (string)$num);
    if (preg_match('/^4/', $d)) return 'Visa';
    if (preg_match('/^(5[1-5]|2[2-7])/', $d)) return 'Mastercard';
    if (preg_match('/^3[47]/', $d)) return 'Amex';
    return 'Khác';
}
function maskCard($num) { return '**** **** **** ' . substr(preg_replace('/\D/', '', (string)$num), -4); }
function validCvv($c, $brand = '') { return (bool)preg_match('/^\d{' . ($brand === 'Amex' ? 4 : 3) . '}$/', (string)$c); }

// Hạn thẻ MM/YY: tháng 01-12, từ tháng hiện tại trở đi, tối đa 20 năm
function validExpiry($v, $now = null) {
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', (string)$v, $m)) return false;
    $now = $now ?? time();
    $y = 2000 + (int)$m[2];
    $endOfMonth = mktime(23, 59, 59, (int)$m[1] + 1, 0, $y);
    return $endOfMonth >= $now && $y <= (int)date('Y', $now) + 20;
}

// Mã QR GIẢ (chỉ minh họa, không quét được): ma trận cố định theo $seed + 3 ô định vị
function fakeQrSvg($seed, $n = 25) {
    mt_srand(crc32((string)$seed));
    $skip = function ($x, $y) use ($n) { return ($x < 8 && $y < 8) || ($x >= $n - 8 && $y < 8) || ($x < 8 && $y >= $n - 8); };
    $d = '';
    for ($y = 0; $y < $n; $y++)
        for ($x = 0; $x < $n; $x++)
            if (!$skip($x, $y) && mt_rand(0, 1)) $d .= "M$x {$y}h1v1h-1z";
    $f = '';
    foreach ([[0, 0], [$n - 7, 0], [0, $n - 7]] as [$ox, $oy])
        $f .= "<rect x='$ox' y='$oy' width='7' height='7'/><rect x='" . ($ox + 1) . "' y='" . ($oy + 1) . "' width='5' height='5' fill='#fff'/>"
            . "<rect x='" . ($ox + 2) . "' y='" . ($oy + 2) . "' width='3' height='3'/>";
    $v = $n + 2;
    return "<svg xmlns='http://www.w3.org/2000/svg' viewBox='-1 -1 $v $v' width='220' height='220' shape-rendering='crispEdges' role='img' aria-label='Mã QR minh họa'>"
        . "<rect x='-1' y='-1' width='$v' height='$v' fill='#fff'/><path d='$d'/>$f</svg>";
}

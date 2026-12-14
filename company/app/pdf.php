<?php
// Very small PDF writer (A4 landscape, fixed-width font). No libraries needed.
declare(strict_types=1);

function pdf_text(string $s): string
{
    $s = str_replace('₱', 'PHP ', $s);
    $s = mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
    return strtr($s, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => ' ', "\n" => ' ']);
}
function pdf_pad(string $s, int $width, bool $right = false): string
{
    $s = mb_strimwidth($s, 0, $width, '');
    $pad = str_repeat(' ', max(0, $width - mb_strlen($s)));
    return $right ? $pad . $s : $s . $pad;
}
function pdf_build(array $lines, array $header = []): string
{
    $pages = array_chunk($lines, 48 - count($header)) ?: [[]];
    $objects = [1 => '<< /Type /Catalog /Pages 2 0 R >>', 3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];
    $kids = [];
    $n = 4;
    foreach ($pages as $i => $page) {
        $all = array_merge($header, $page, ['', 'Page ' . ($i + 1) . ' of ' . count($pages)]);
        $stream = "BT /F1 9 Tf 11 TL 36 560 Td\n";
        foreach ($all as $line) $stream .= '(' . pdf_text($line) . ") Tj T*\n";
        $stream .= 'ET';
        $objects[$n] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R >> >> /Contents " . ($n + 1) . " 0 R >>";
        $objects[$n + 1] = '<< /Length ' . strlen($stream) . " >>\nstream\n$stream\nendstream";
        $kids[] = "$n 0 R";
        $n += 2;
    }
    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
    ksort($objects);
    $pdf = "%PDF-1.4\n";
    $offsets = [];
    foreach ($objects as $id => $body) { $offsets[$id] = strlen($pdf); $pdf .= "$id 0 obj\n$body\nendobj\n"; }
    $xref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $o) $pdf .= sprintf("%010d 00000 n \n", $o);
    return $pdf . 'trailer << /Size ' . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF";
}
function pdf_send(string $filename, string $data): void
{
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($data));
    header('Cache-Control: private, no-store');
    echo $data;
    exit;
}

function pdf_salary(array $people, string $monday, string $title): string
{
    $cols = [['Name', 20, false], ['Days', 4, true], ['Hours', 7, true], ['OT h', 6, true], ['Basic', 12, true], ['OT pay', 11, true], ['Plus', 9, true], ['Gross', 12, true], ['Benefit', 11, true], ['Cash adv', 9, true], ['CA ded.', 9, true], ['Net pay', 12, true], ['Status', 8, false]];
    $line = fn(array $v) => implode(' ', array_map(fn($c, $x) => pdf_pad((string)$x, $c[1], $c[2]), $cols, $v));
    $n = fn($x) => number_format((float)$x, 2);
    $header = [setting('company') . ' - ' . $title, "Week $monday to " . add_days($monday, 6) . '   Amounts in PHP   Created ' . now(), '',
        $line(array_column($cols, 0)), str_repeat('-', 142)];
    $lines = [];
    $sum = ['gross' => 0, 'total_ded' => 0, 'advance' => 0, 'ca_deduct' => 0, 'net' => 0];
    foreach ($people as $u) {
        $p = week_pay($u, $monday);
        $p['advance'] = array_sum(week_given((int)$u['id'], $monday));
        foreach ($sum as $k => $_) $sum[$k] += $p[$k];
        $lines[] = $line([$u['name'], (float)$p['days'], $n($p['hours']), $n($p['ot_hours']), $n($p['basic']), $n($p['ot_pay']), $n($p['plus_pay']), $n($p['gross']), $n($p['total_ded']), $n($p['advance']), $n($p['ca_deduct']), $n($p['net']), $p['released'] ? 'Released' : 'Estimate']);
    }
    $lines[] = str_repeat('-', 142);
    $lines[] = $line(['TOTAL', '', '', '', '', '', '', $n($sum['gross']), $n($sum['total_ded']), $n($sum['advance']), $n($sum['ca_deduct']), $n($sum['net']), '']);
    return pdf_build($lines, $header);
}

function pdf_payslip(array $u, string $monday): string
{
    $p = week_pay($u, $monday);
    $n = fn($label, $v) => pdf_pad($label, 30) . pdf_pad(number_format((float)$v, 2), 16, true);
    $lines = [setting('company') . ' - PAYSLIP' . ($p['released'] ? '' : ' (ESTIMATE, NOT YET RELEASED)'), '',
        'Name: ' . $u['name'], 'Position: ' . $u['position'], 'GCash: ' . (gcash_text($u) ?: '-'), "Week: $monday to " . add_days($monday, 6), '',
        "Days attended: " . (float)$p['days'] . "    Regular hours: " . (float)$p['hours'] . '    OT hours: ' . (float)$p['ot_hours'], '',
        $n('Basic pay', $p['basic']), $n('OT pay', $p['ot_pay']), $n('PLUS', $p['plus_pay']), $n('GROSS PAY', $p['gross']), '',
        $n('SSS', $p['ded_sss']), $n('PhilHealth', $p['ded_philhealth']), $n('Pag-IBIG', $p['ded_pagibig']), $n('Tax', $p['ded_tax']), $n('Other', $p['ded_other']),
        $n('TOTAL BENEFITS', $p['total_ded']), $n('CASH ADVANCE THIS WEEK', array_sum(week_given((int)$u['id'], $monday))), $n('CASH ADVANCE DEDUCTION', $p['ca_deduct']), '', $n('NET PAY (PHP)', $p['net']), '', 'Date       Hours     OT   Daily rate    OT rate'];
    foreach (days_between((int)$u['id'], $monday, add_days($monday, 6)) as $a)
        $lines[] = $a['work_date'] . pdf_pad(number_format((float)$a['hours'], 2), 7, true) . pdf_pad(number_format((float)$a['ot_hours'], 2), 7, true)
            . pdf_pad(number_format((float)$a['daily_rate'], 2), 13, true) . pdf_pad(number_format((float)$a['ot_rate'], 2), 11, true)
            . ((int)($a['mult'] ?? 1) > 1 ? ((int)$a['mult'] === 2 ? '   DOUBLE PAY' : '   TRIPLE PAY') : '');
    array_push($lines, '', 'Received by: ______________________      Date: ____________');
    return pdf_build($lines);
}

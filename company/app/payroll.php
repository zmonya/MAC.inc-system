<?php
// All pay rules are in this file.
// basic = daily rate x (regular hours / standard hours)     OT = OT rate x OT hours
// week = Sunday to Saturday.  net = basic + OT + PLUS - benefits - cash advance deduction                      13th month = basic pay earned in the year / 12
declare(strict_types=1);

function week_start(string $date): string
{
    $d = new DateTime($date);
    return $d->modify('-' . (int)$d->format('w') . ' days')->format('Y-m-d');   // Sunday
}
function add_days(string $date, int $n): string { return (new DateTime($date))->modify("$n days")->format('Y-m-d'); }

function rate_for(int $userId, string $date): ?array
{
    return row('SELECT * FROM salary_history WHERE user_id = ? AND effective <= ? ORDER BY effective DESC, id DESC LIMIT 1', [$userId, $date])
        ?? row('SELECT * FROM salary_history WHERE user_id = ? ORDER BY effective, id LIMIT 1', [$userId]);
}
function is_released(int $userId, string $date): bool
{
    return (bool)val('SELECT 1 FROM payslips WHERE user_id = ? AND week_start = ?', [$userId, week_start($date)]);
}
function ensure_open(int $userId, string $date): void
{
    if (is_released($userId, $date)) throw new AppError('The payslip for that week is already released. The boss must reopen the week first.');
}

// Your sheet's rule: OT per hour = daily rate / 9, cut to one decimal (600 -> 66.6).
function ot_default(float $daily): float { return floor($daily / 9 * 10 + 1e-9) / 10; }
function day_value(array $a): float { return (float)$a['std_hours'] > 0 ? round($a['hours'] / $a['std_hours'], 2) : 0.0; }
function day_record(int $userId, string $date): ?array { return row('SELECT * FROM attendance WHERE user_id = ? AND work_date = ?', [$userId, $date]); }

// One cell of the sheet. $value: null = keep, 'clear' = no mark, or 0 to 1 (X, half, whole). $ot: null = keep.
function apply_cell(int $userId, string $date, $value, ?float $ot, ?int $mult = null): void
{
    $u = person($userId);
    check_day($u, $date);
    $old = day_record($userId, $date);
    $newOt = $ot ?? (float)($old['ot_hours'] ?? 0);
    if (!$old && ($value === null || $value === 'clear') && $newOt <= 0) return;
    // Double or triple pay applies to the day pay only. An absent or empty day has none.
    $newMult = $mult ?? (int)($old['mult'] ?? 1);
    if ($value === 'clear' || $value === 0.0) $newMult = 1;
    if ($value === 'clear' && $newOt <= 0) {
        q('DELETE FROM attendance WHERE id = ?', [$old['id']]);
        log_action('attendance', "cleared $date for {$u['name']}");
        return;
    }
    $rate = $old ?? rate_for($userId, $date);
    if (!$rate) throw new AppError('Set a salary for ' . $u['name'] . ' first.');
    $std = (float)setting('std_hours');
    if ($value === null && $old) { $hours = $old['hours']; $std = $old['std_hours']; $in = $old['time_in']; $out = $old['time_out']; }
    else { $hours = $value === null || $value === 'clear' ? 0 : round($value * $std, 2); $in = $out = null; }
    q('INSERT INTO attendance (user_id, work_date, time_in, time_out, hours, ot_hours, daily_rate, ot_rate, std_hours, note, updated_by, updated_at, mult)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE time_in=VALUES(time_in), time_out=VALUES(time_out), hours=VALUES(hours), ot_hours=VALUES(ot_hours),
       std_hours=VALUES(std_hours), mult=VALUES(mult), updated_by=VALUES(updated_by), updated_at=VALUES(updated_at)',
        [$userId, $date, $in, $out, $hours, $newOt, $rate['daily_rate'], $rate['ot_rate'], $std, $old['note'] ?? '', me()['id'], now(), $newMult]);
    log_action('attendance', "saved $date for {$u['name']}: " . ($std > 0 ? round($hours / $std, 2) : 0) . " day" . ($newMult > 1 ? " x$newMult pay" : '') . ", OT $newOt h");
}

function set_salary(int $userId, float $daily, float $ot, string $effective, string $reason): void
{
    q('INSERT INTO salary_history (user_id, daily_rate, ot_rate, effective, by_id, reason, created_at) VALUES (?,?,?,?,?,?,?)',
        [$userId, $daily, $ot, $effective, me()['id'], $reason, now()]);
    // Recalculate unpaid days from the effective date (up to the next later salary change).
    $next = val('SELECT MIN(effective) FROM salary_history WHERE user_id = ? AND effective > ?', [$userId, $effective]);
    foreach (rows('SELECT id, work_date FROM attendance WHERE user_id = ? AND work_date >= ?', [$userId, $effective]) as $a) {
        if (($next && $a['work_date'] >= $next) || is_released($userId, $a['work_date'])) continue;
        q('UPDATE attendance SET daily_rate = ?, ot_rate = ? WHERE id = ?', [$daily, $ot, $a['id']]);
    }
    log_action('salary', "set salary of " . name_of($userId) . " to $daily / day, OT $ot, from $effective");
}

function worked_hours(?string $in, ?string $out): float
{
    if ($in === null && $out === null) return 0.0;
    if ($in === null || $out === null) throw new AppError('Enter both time in and time out, or leave both empty for absent.');
    $minutes = (strtotime("2000-01-01 $out") - strtotime("2000-01-01 $in")) / 60;
    if ($minutes === 0) throw new AppError('Time in and time out cannot be the same.');
    if ($minutes < 0) $minutes += 1440;          // night shift
    $hours = $minutes / 60;
    if ($hours > 5) $hours -= (float)setting('break_hours');
    return round(max(0, min($hours, (float)setting('std_hours'))), 2);
}

function check_day(array $u, string $date): void
{
    if (!in_array($u['role'], ['crew', 'foreman'], true) || $u['status'] !== 'active') throw new AppError('Attendance is only for active crew and 4man.');
    if ($date > today()) throw new AppError('Attendance cannot be recorded for a future date.');
    ensure_open((int)$u['id'], $date);
}

// $otHours null keeps the OT already recorded. $rates null keeps the day's rates.
function save_attendance(int $userId, string $date, ?string $in, ?string $out, ?float $otHours, string $note, ?array $rates = null, ?int $mult = null): void
{
    $u = person($userId);
    check_day($u, $date);
    $old = row('SELECT * FROM attendance WHERE user_id = ? AND work_date = ?', [$userId, $date]);
    $rate = $rates ?? $old ?? rate_for($userId, $date);
    if (!$rate) throw new AppError('Set a salary for ' . $u['name'] . ' first.');
    $hours = worked_hours($in, $out);
    $ot = $otHours ?? (float)($old['ot_hours'] ?? 0);
    $newMult = $hours > 0 ? ($mult ?? (int)($old['mult'] ?? 1)) : 1;
    q('INSERT INTO attendance (user_id, work_date, time_in, time_out, hours, ot_hours, daily_rate, ot_rate, std_hours, note, updated_by, updated_at, mult)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE time_in=VALUES(time_in), time_out=VALUES(time_out), hours=VALUES(hours), ot_hours=VALUES(ot_hours),
       daily_rate=VALUES(daily_rate), ot_rate=VALUES(ot_rate), std_hours=VALUES(std_hours), mult=VALUES(mult), note=VALUES(note), updated_by=VALUES(updated_by), updated_at=VALUES(updated_at)',
        [$userId, $date, $in, $out, $hours, $ot, $rate['daily_rate'], $rate['ot_rate'], (float)setting('std_hours'), $note, me()['id'], now(), $newMult]);
    log_action('attendance', "saved $date for {$u['name']}: $hours h, OT $ot h" . ($newMult > 1 ? " x$newMult pay" : ''));
}

// Approving OT only changes OT hours; recorded times stay as they are.
function set_ot(int $userId, string $date, float $ot): void
{
    $u = person($userId);
    check_day($u, $date);
    if (row('SELECT id FROM attendance WHERE user_id = ? AND work_date = ?', [$userId, $date]))
        q('UPDATE attendance SET ot_hours = ?, updated_by = ?, updated_at = ? WHERE user_id = ? AND work_date = ?', [$ot, me()['id'], now(), $userId, $date]);
    else save_attendance($userId, $date, null, null, $ot, 'OT approved');
}

// $premium false leaves out the double or triple pay (used for the 13th month, which is on basic pay).
function day_basic(array $a, bool $premium = true): float { return (float)$a['std_hours'] > 0 ? round($a['daily_rate'] * $a['hours'] / $a['std_hours'] * ($premium ? max(1, (int)($a['mult'] ?? 1)) : 1), 2) : 0.0; }
function day_ot(array $a): float { return round($a['ot_rate'] * $a['ot_hours'], 2); }
function days_between(int $userId, string $from, string $to): array
{
    return rows('SELECT * FROM attendance WHERE user_id = ? AND work_date BETWEEN ? AND ? ORDER BY work_date', [$userId, $from, $to]);
}

// A released week returns the saved payslip; an open week is calculated live.
function week_pay(array $u, string $monday): array
{
    $slip = row('SELECT * FROM payslips WHERE user_id = ? AND week_start = ?', [$u['id'], $monday]);
    if ($slip) return $slip + ['released' => true];
    $p = week_base($u, $monday);
    $p['ca'] = ca_week($u, $monday);                       // boss id => [before, take]
    $p['ca_deduct'] = round(array_sum(array_column($p['ca'], 'take')), 2);
    $p['net'] = round(max(0, $p['gross'] - $p['total_ded'] - $p['ca_deduct']), 2);
    return $p + ['released' => false];
}

// Benefits are typed per month and split over the weeks of that month. A week belongs to the
// month of its Saturday, so a month has 4 or 5 weeks and the parts add up to the monthly amount.
function month_weeks(string $monday): array
{
    $saturday = add_days($monday, 6);
    $day = (int)substr($saturday, 8);
    $last = (int)date('t', strtotime($saturday));
    return [intdiv($day - 1, 7) + 1, intdiv($day - 1, 7) + 1 + intdiv($last - $day, 7)];   // [which week, weeks in month]
}
function week_share(float $monthly, string $monday): float
{
    [$k, $n] = month_weeks($monday);
    return round(round($monthly * $k / $n, 2) - round($monthly * ($k - 1) / $n, 2), 2);
}

// The week's pay before any cash advance is taken out.
function week_base(array $u, string $monday): array
{
    $p = ['days' => 0.0, 'hours' => 0.0, 'ot_hours' => 0.0, 'basic' => 0.0, 'ot_pay' => 0.0];
    $full = 0;
    foreach (days_between((int)$u['id'], $monday, add_days($monday, 6)) as $a) {
        $p['days'] += day_value($a);
        if (day_value($a) >= 1) $full++;
        $p['hours'] += (float)$a['hours'];
        $p['ot_hours'] += (float)$a['ot_hours'];
        $p['basic'] += day_basic($a);
        $p['ot_pay'] += day_ot($a);
    }
    $extra = row('SELECT * FROM week_extras WHERE user_id = ? AND week_start = ?', [$u['id'], $monday]);
    $p['plus_pay'] = round((float)($extra['plus_pay'] ?? $u['plus_day'] * $full), 2);
    $p['basic'] = round($p['basic'], 2);
    $p['ot_pay'] = round($p['ot_pay'], 2);
    $p['gross'] = round($p['basic'] + $p['ot_pay'] + $p['plus_pay'], 2);
    $keys = ['ded_sss', 'ded_philhealth', 'ded_pagibig', 'ded_tax', 'ded_other'];
    foreach ($keys as $k) $p[$k] = $p['gross'] > 0 ? week_share((float)$u[$k], $monday) : 0.0;
    // A deduction typed in the sheet replaces the usual total for that week.
    if (isset($extra['deduction'])) {
        $fixed = $p['ded_sss'] + $p['ded_philhealth'] + $p['ded_pagibig'] + $p['ded_tax'];
        if ((float)$extra['deduction'] >= $fixed) $p['ded_other'] = round($extra['deduction'] - $fixed, 2);
        else { foreach ($keys as $k) $p[$k] = 0.0; $p['ded_other'] = (float)$extra['deduction']; }
    }
    $total = 0.0;
    foreach ($keys as $k) $total += $p[$k];
    $p['total_ded'] = round($total, 2);
    return $p;
}

// ---------- cash advance ----------
// Weeks are worked through in order, from the first advance up to the asked week, so that money
// already deducted (or due to be deducted) in an earlier week is never taken twice.
// Returns, for the asked week, boss id => ['before' => still owed, 'take' => deducted this week].
function ca_week(array $u, string $week, array &$open = []): array
{
    $uid = (int)$u['id'];
    $advances = rows('SELECT boss_id, amount, advance_date FROM cash_advances WHERE user_id = ? AND advance_date <= ? ORDER BY advance_date, id', [$uid, add_days($week, 6)]);
    if (!$advances) return [];
    $paid = []; $paidTotal = []; $plan = [];
    foreach (rows('SELECT * FROM ca_payments WHERE user_id = ?', [$uid]) as $r) {
        $paid[$r['week_start']][$r['boss_id']] = (float)$r['amount'];
        $paidTotal[$r['boss_id']] = ($paidTotal[$r['boss_id']] ?? 0) + (float)$r['amount'];
    }
    // Everything ever taken, also after the asked week: a later payslip may have paid a later advance.
    $ever = array_column(rows('SELECT boss_id, SUM(amount) AS s FROM cash_advances WHERE user_id = ? GROUP BY boss_id', [$uid]), 's', 'boss_id');
    foreach (rows('SELECT * FROM ca_plan WHERE user_id = ?', [$uid]) as $r) $plan[$r['week_start']][$r['boss_id']] = (float)$r['amount'];
    $released = array_flip(array_column(rows('SELECT week_start FROM payslips WHERE user_id = ?', [$uid]), 'week_start'));
    $owed = []; $i = 0; $out = [];
    for ($w = week_start($advances[0]['advance_date']); $w <= $week; $w = add_days($w, 7)) {
        $end = add_days($w, 6);
        for (; $i < count($advances) && $advances[$i]['advance_date'] <= $end; $i++) {
            $b = $advances[$i]['boss_id'];
            $owed[$b] = ($owed[$b] ?? 0) + (float)$advances[$i]['amount'];
        }
        if (isset($released[$w])) {
            foreach ($paid[$w] ?? [] as $b => $amount) $owed[$b] = round(($owed[$b] ?? 0) - $amount, 2);
            continue;
        }
        if (!array_filter($owed, fn($v) => $v > 0.004)) continue;
        $base = week_base($u, $w);
        $room = max(0, round($base['gross'] - $base['total_ded'], 2));   // oldest boss first
        foreach ($owed as $b => $left) {
            // Never more than what is left after every released payslip, even a later one.
            $left = max(0, min($left, round((float)($ever[$b] ?? 0) - ($paidTotal[$b] ?? 0), 2)));
            $take = round(max(0, min($left, $room, $plan[$w][$b] ?? $left)), 2);
            if ($w === $week && $left > 0) $out[$b] = ['before' => $left, 'take' => $take];
            $owed[$b] = round($owed[$b] - $take, 2);
            $open[$b] = round(($open[$b] ?? 0) + $take, 2);
            $room = round($room - $take, 2);
        }
    }
    return $out;
}
// Cash advance given to a person in one week, boss id => amount.
function week_given(int $userId, string $week): array
{
    return array_map('floatval', array_column(rows('SELECT boss_id, SUM(amount) AS s FROM cash_advances WHERE user_id = ? AND advance_date BETWEEN ? AND ? GROUP BY boss_id ORDER BY boss_id', [$userId, $week, add_days($week, 6)]), 's', 'boss_id'));
}
// Totals for one person, per boss: taken, deducted, still to pay. Deducted counts every week up to
// this one as soon as it has pay. $releasedOnly counts only what released payslips locked in.
function ca_summary(int $userId, bool $releasedOnly = false): array
{
    $out = [];
    foreach (rows('SELECT boss_id, SUM(amount) AS s FROM cash_advances WHERE user_id = ? GROUP BY boss_id ORDER BY boss_id', [$userId]) as $r) $out[$r['boss_id']] = ['taken' => (float)$r['s'], 'paid' => 0.0];
    foreach (rows('SELECT boss_id, SUM(amount) AS s FROM ca_payments WHERE user_id = ? GROUP BY boss_id', [$userId]) as $r)
        $out[$r['boss_id']] = ['taken' => $out[$r['boss_id']]['taken'] ?? 0.0, 'paid' => (float)$r['s']];
    $u = row('SELECT * FROM users WHERE id = ?', [$userId]);
    if (!$releasedOnly && $u && $out) {
        $open = [];
        ca_week($u, week_start(today()), $open);
        foreach ($open as $boss => $amount) if (isset($out[$boss])) $out[$boss]['paid'] = round($out[$boss]['paid'] + $amount, 2);
    }
    foreach ($out as &$o) $o['balance'] = round($o['taken'] - $o['paid'], 2);
    return $out;
}

function thirteenth_month(int $userId, int $year): array
{
    $basic = 0.0;
    foreach (days_between($userId, "$year-01-01", "$year-12-31") as $a) $basic += day_basic($a, false);
    return ['basic' => round($basic, 2), 'amount' => round($basic / 12, 2)];
}

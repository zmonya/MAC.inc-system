<?php
// The weekly "salary and attendance" sheet, laid out like the company's spreadsheet.
declare(strict_types=1);

function picked_month(): string
{
    $m = get_str('month');
    return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $m) ? $m : substr(today(), 0, 7);
}
function sheet_picker(string $page, string $week, array $teams = [], $team = null): string
{
    $monthly = get_str('view') === 'month';
    $pick = $teams ? select('Team', 'team', $teams, $team) : '';
    $keep = $teams ? '&amp;team=' . h($team) : '';
    $o = '<div class="actions"><a class="btn' . ($monthly ? ' off' : '') . '" href="index.php?p=' . $page . $keep . '">Per week</a><a class="btn' . ($monthly ? '' : ' off') . '" href="index.php?p=' . $page . $keep . '&amp;view=month">Per month</a></div>';
    if ($monthly) return $o . filter_form($page, $pick . '<input type="hidden" name="view" value="month"><label>Month<input type="month" name="month" value="' . h(picked_month()) . '"></label>');
    $nav = fn($d, $label) => '<a class="btn quiet" href="index.php?p=' . $page . $keep . '&amp;week=' . $d . '">' . $label . '</a>';
    return $o . filter_form($page, $pick . '<label>Week of<input type="date" name="week" value="' . h($week) . '"></label>')
        . '<div class="actions">' . $nav(add_days($week, -7), '&larr; Previous week') . $nav(add_days($week, 7), 'Next week &rarr;') . '</div>';
}

// $salary: null = show for everyone, or the list of people whose salary the viewer may see.
// $edit: '' read only, 'boss' saves directly, 'foreman' sends crew changes for approval.
function sheet(array $people, string $start, ?array $salary = null, string $edit = '', string $title = ''): string
{
    if (!$people) return '<p class="muted">No people to show.</p>';
    $end = add_days($start, 6);
    $dates = [];
    for ($i = 0; $i < 7; $i++) $dates[] = add_days($start, $i);
    $money = $salary === null || $salary !== [];
    $span = 1 + 14 + 1 + ($money ? 10 : 1);
    $range = strtoupper(date('F j', strtotime($start)) . ' - ' . date('F j, Y', strtotime($end)));

    $o = '<table class="xl"><thead>'
        . '<tr><th colspan="' . $span . '" class="t1"><span>' . h(setting('company')) . '</span></th></tr>'
        . '<tr><th colspan="' . $span . '" class="t2"><span>WEEKLY SALARY &amp; ATTENDANCE</span></th></tr>'
        . '<tr><th colspan="' . $span . '" class="t3"><span>DATE: ' . h($range . ($title ? '    ' . strtoupper($title) : '')) . '</span></th></tr><tr class="h"><th class="name">NAME</th>';
    foreach ($dates as $d) {
        $red = in_array(date('w', strtotime($d)), ['0', '6'], true) ? ' class="red"' : '';
        // A whole day can be made double or triple pay for everyone shown.
        $all = $edit !== '' && $d <= today() ? '<select class="dayall" data-day="' . $d . '" aria-label="Pay for everyone on ' . $d . '" title="Pay for everyone on this day"><option value="">pay</option><option value="1">×1</option><option value="2">×2</option><option value="3">×3</option></select>' : '';
        $o .= "<th$red title=\"$d\">" . strtoupper(date('D', strtotime($d))) . ' ' . (int)substr($d, 8) . "$all</th><th$red>OT</th>";
    }
    $heads = $money ? ['TOTAL OF OT', 'OT AMOUNT', 'TOTAL AMOUNT OT', 'PLUS 50', 'TOTAL ATTENDANCE', 'RATE', 'TOTAL SALARY', 'BENEFITS', 'CASH ADVANCE', 'CASH ADVANCE DEDUCTION', 'FINAL SALARY'] : ['TOTAL OF OT', 'TOTAL ATTENDANCE'];
    foreach ($heads as $head) $o .= '<th>' . $head . '</th>';
    $o .= '</tr></thead><tbody>';

    $sum = ['gross' => 0.0, 'total_ded' => 0.0, 'advance' => 0.0, 'ca_deduct' => 0.0, 'net' => 0.0];
    $editable = false;
    foreach ($people as $u) {
        $id = (int)$u['id'];
        $records = array_column(days_between($id, $start, $end), null, 'work_date');
        $pending = [];
        if ($edit) foreach (rows("SELECT * FROM att_changes WHERE user_id = ? AND status = 'pending' AND work_date BETWEEN ? AND ? ORDER BY id", [$id, $start, $end]) as $c) $pending[$c['work_date']] = $c;
        $p = week_pay($u, $start);
        $open = !$p['released'] && $u['status'] === 'active' && ($edit === 'boss' || ($edit === 'foreman' && ($u['role'] === 'crew' || $id === (int)me()['id'])));
        $o .= '<tr><td class="name" title="' . h($u['name']) . '">' . h($u['name']) . '</td>';
        foreach ($dates as $d) {
            $a = $records[$d] ?? null;
            $mark = ''; $ot = ''; $mult = 1;
            if ($a) {
                $mult = max(1, (int)($a['mult'] ?? 1));
                $v = day_value($a);
                $mark = $v > 0 ? num($v) : ((float)$a['ot_hours'] > 0 ? '' : 'X');
                $ot = (float)$a['ot_hours'] > 0 ? num($a['ot_hours']) : '';
            }
            $c = $pending[$d] ?? null;
            $class = $mult > 1 ? " class=\"x$mult\" title=\"" . ($mult === 2 ? 'Double' : 'Triple') . ' pay"' : '';
            if ($c) {                                   // show what is waiting for approval in yellow
                $class = ' class="pending" title="An older 4man change is waiting for approval"';
            }
            $x = $mark === 'X' ? ' x' : '';
            if ($open && $d <= today()) {
                $editable = true;
                $options = ['' => '', '1' => '1', '0.5' => '0.5', 'X' => 'X'];
                $options += ['1x2' => '1 ×2', '1x3' => '1 ×3', '0.5x2' => '½ ×2', '0.5x3' => '½ ×3'];
                if ($mult > 1 && $mark !== '' && $mark !== 'X') $mark .= "x$mult";
                if ($mark !== '' && !isset($options[$mark])) $options = [$mark => $mark] + $options;
                $o .= "<td$class><select class=\"$x\" aria-label=\"" . h($u['name'] . ' ' . $d) . "\" data-k=\"$id|day|$d\" data-orig=\"" . h($mark) . '">';
                foreach ($options as $value => $label) $o .= '<option value="' . h($value) . '"' . ((string)$value === $mark ? ' selected' : '') . '>' . h($label) . '</option>';
                $o .= "</select></td><td$class><input type=\"number\" min=\"0\" max=\"16\" step=\"0.25\" aria-label=\"OT " . h($u['name'] . ' ' . $d) . "\" data-k=\"$id|ot|$d\" data-orig=\"$ot\" value=\"$ot\"></td>";
            } else $o .= "<td$class><span class=\"$x\">" . h($mark) . ($mult > 1 && $mark !== '' ? "<sup>×$mult</sup>" : '') . "</span></td><td$class>$ot</td>";
        }
        $o .= '<td>' . num($p['ot_hours']) . '</td>';
        if (!$money) { $o .= '<td>' . num($p['days']) . '</td></tr>'; continue; }
        if ($salary !== null && !in_array($id, $salary, true)) {
            $o .= '<td>-</td><td>-</td><td>-</td><td>' . num($p['days']) . '</td><td>-</td><td class="sal">-</td><td>-</td><td>-</td><td>-</td><td class="fin">-</td></tr>';
            continue;
        }
        $rate = $records ? end($records) : rate_for($id, $end);
        $given = week_given($id, $start);
        foreach ($sum as $k => $_) $sum[$k] += $k === 'advance' ? array_sum($given) : (float)$p[$k];
        $extra = $edit === 'boss' && $open;
        $cell = fn($field, $value) => $extra ? "<input class=\"money\" type=\"number\" min=\"0\" step=\"0.01\" aria-label=\"$field " . h($u['name']) . "\" data-k=\"$id|$field|$start\" data-orig=\"" . num($value) . '" value="' . num($value) . '">' : money($value);
        $editable = $editable || $extra;
        $o .= '<td>' . ($rate ? number_format((float)$rate['ot_rate'], 1) : '-') . '</td><td>' . money($p['ot_pay']) . '</td><td>' . $cell('plus', $p['plus_pay']) . '</td><td>' . num($p['days']) . '</td>'
            . '<td>' . ($rate ? number_format((float)$rate['daily_rate']) : '-') . '</td><td class="sal">' . money($p['gross']) . '</td><td>' . $cell('ded', $p['total_ded']) . '</td><td class="ca">' . given_cell($u, $given, $start, $extra && $start <= today()) . '</td><td class="ca">' . ca_cell($u, $p, $start, $extra) . '</td><td class="fin">' . money($p['net']) . '</td></tr>';
    }
    $o .= '</tbody>';
    if ($money) $o .= '<tfoot><tr><td class="name">TOTAL</td><td colspan="20"></td><td class="tot">' . money($sum['gross']) . '</td><td class="tot">' . money($sum['total_ded']) . '</td><td class="tot">' . money($sum['advance']) . '</td><td class="tot">' . money($sum['ca_deduct']) . '</td><td class="tot">' . money($sum['net']) . '</td></tr></tfoot>';
    $o .= '</table>';
    $wrap = '<div class="xlwrap" tabindex="0">' . $o . '</div>';
    if ($money) $wrap .= '<div class="actions" data-btn="save_image"><button type="button" class="quiet" data-shot="' . h('salary-' . $start) . '">Save as image</button></div>';
    if (!$editable) return $wrap;
    return form_open('sheet', ['changes' => ''], false, 'sheetform') . $wrap . '<div class="actions"><button data-btn="act:sheet">' . 'Save sheet' . '</button>'
        . '<span class="muted">1 = whole day, 0.5 = half day, X = absent. The number beside a day is OT hours.' . ($edit === 'boss' ? ' CASH ADVANCE: type what was given this week; it is deducted from the salary by itself. CASH ADVANCE DEDUCTION: type less if you want to take less.' : '') . ' ×2 = double pay, ×3 = triple pay (day pay only).' . ' Totals update after saving.</span></div></form>';
}

// Cash advance given this week. A boss types his or her own; the developer can type for each boss.
function given_cell(array $u, array $given, string $week, bool $edit): string
{
    if (!$edit || is_hidden('act:advance')) return money(array_sum($given));
    $mine = is_dev() ? array_keys(active_bosses()) : [(int)me()['id']];
    $o = '';
    foreach (array_unique(array_merge($mine, array_keys($given))) as $boss) {
        $value = isset($given[$boss]) ? num($given[$boss]) : '';
        $label = count($mine) > 1 || (int)$boss !== (int)me()['id'] ? '<small>' . h(name_of($boss)) . '</small>' : '';
        if (!in_array((int)$boss, $mine, true)) { $o .= '<label>' . $label . money($given[$boss]) . '</label>'; continue; }
        $o .= '<label>' . $label . '<input class="money" type="number" min="0" step="0.01" aria-label="Cash advance ' . h($u['name'] . ', ' . name_of($boss)) . '" data-k="'
            . (int)$u['id'] . "|adv$boss|$week\" data-orig=\"$value\" value=\"$value\"></label>";
    }
    return $o ?: money(0);
}

// The cash advance deduction in the sheet. The boss gets one box for each boss the person owes.
function ca_cell(array $u, array $p, string $week, bool $edit): string
{
    if (!$edit || empty($p['ca']) || is_hidden('act:advance_plan')) return money($p['ca_deduct']);
    $o = '';
    foreach ($p['ca'] as $boss => $c) {
        $name = name_of($boss);
        $o .= '<label title="' . h($name . ': owes ' . money($c['before'])) . '"><small>' . h($name) . '</small><input class="money" type="number" min="0" step="0.01" aria-label="Cash advance deduction ' . h($u['name'] . ', ' . $name) . '" data-k="'
            . (int)$u['id'] . "|ca$boss|$week\" data-orig=\"" . num($c['take']) . '" value="' . num($c['take']) . '"></label>';
    }
    return $o;
}

// Every week that ends in the month, one sheet under another, then the month's totals.
function month_sheets(array $people, string $month, ?array $salary = null, string $title = ''): string
{
    if (!$people) return '<p class="muted">No people to show.</p>';
    $start = week_start("$month-01");
    if (substr(add_days($start, 6), 0, 7) !== $month) $start = add_days($start, 7);
    $totals = [];
    $o = '<p class="muted">These are the weeks that end in ' . h(date('F Y', strtotime("$month-01"))) . '. To change a mark, open the week view.</p>';
    for (; substr(add_days($start, 6), 0, 7) === $month; $start = add_days($start, 7)) {
        $o .= sheet($people, $start, $salary, '', $title);
        foreach ($people as $u) {
            $p = week_pay($u, $start);
            $p['advance'] = array_sum(week_given((int)$u['id'], $start));
            foreach (['days', 'ot_hours', 'gross', 'total_ded', 'advance', 'ca_deduct', 'net'] as $k) $totals[$u['id']][$k] = ($totals[$u['id']][$k] ?? 0) + (float)$p[$k];
        }
    }
    $money = $salary === null || $salary !== [];
    $body = [];
    $all = ['gross' => 0.0, 'total_ded' => 0.0, 'advance' => 0.0, 'ca_deduct' => 0.0, 'net' => 0.0];
    foreach ($people as $u) {
        $t = $totals[$u['id']];
        $row = [h($u['name']), num($t['days']), num($t['ot_hours'])];
        if ($money) {
            $see = $salary === null || in_array((int)$u['id'], $salary, true);
            foreach ($all as $k => $_) { $row[] = $see ? money($t[$k]) : '-'; if ($see) $all[$k] += $t[$k]; }
        }
        $body[] = $row;
    }
    if ($money) $body[] = ['<b>TOTAL</b>', '', '', '<b>' . money($all['gross']) . '</b>', '<b>' . money($all['total_ded']) . '</b>', '<b>' . money($all['advance']) . '</b>', '<b>' . money($all['ca_deduct']) . '</b>', '<b>' . money($all['net']) . '</b>'];
    return $o . '<h3>Month total</h3>' . table(array_merge(['Name', 'Days', 'OT hours'], $money ? ['Total salary', 'Benefits', 'Cash advance', 'Cash advance deduction', 'Final salary'] : []), $body);
}

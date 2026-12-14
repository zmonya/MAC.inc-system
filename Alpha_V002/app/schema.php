<?php
// Table definitions. Used by install.php.
function schema(): array
{
    $id = 'id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $tables = [
        'users' => "$id, username VARCHAR(30) NOT NULL UNIQUE, pass VARCHAR(255) NOT NULL, role VARCHAR(10) NOT NULL, status VARCHAR(10) NOT NULL,
            name VARCHAR(100) NOT NULL, position VARCHAR(80) NOT NULL DEFAULT '', phone VARCHAR(40) NOT NULL DEFAULT '', address VARCHAR(200) NOT NULL DEFAULT '',
            date_hired DATE NULL, sss VARCHAR(255) NOT NULL DEFAULT '', pagibig VARCHAR(255) NOT NULL DEFAULT '', tin VARCHAR(255) NOT NULL DEFAULT '', philhealth VARCHAR(255) NOT NULL DEFAULT '',
            photo VARCHAR(80) NOT NULL DEFAULT '', grade_id INT UNSIGNED NULL,
            ded_sss DECIMAL(10,2) NOT NULL DEFAULT 0, ded_philhealth DECIMAL(10,2) NOT NULL DEFAULT 0, ded_pagibig DECIMAL(10,2) NOT NULL DEFAULT 0,
            ded_tax DECIMAL(10,2) NOT NULL DEFAULT 0, ded_other DECIMAL(10,2) NOT NULL DEFAULT 0, created_at DATETIME NOT NULL",
        'grades' => "$id, name VARCHAR(60) NOT NULL, daily_rate DECIMAL(10,2) NOT NULL, ot_rate DECIMAL(10,2) NOT NULL",
        'salary_history' => "$id, user_id INT UNSIGNED NOT NULL, daily_rate DECIMAL(10,2) NOT NULL, ot_rate DECIMAL(10,2) NOT NULL, effective DATE NOT NULL,
            by_id INT UNSIGNED NOT NULL, reason VARCHAR(200) NOT NULL DEFAULT '', created_at DATETIME NOT NULL, INDEX(user_id, effective)",
        'attendance' => "$id, user_id INT UNSIGNED NOT NULL, work_date DATE NOT NULL, time_in TIME NULL, time_out TIME NULL,
            hours DECIMAL(5,2) NOT NULL, ot_hours DECIMAL(5,2) NOT NULL, daily_rate DECIMAL(10,2) NOT NULL, ot_rate DECIMAL(10,2) NOT NULL, std_hours DECIMAL(4,2) NOT NULL,
            note VARCHAR(200) NOT NULL DEFAULT '', updated_by INT UNSIGNED NOT NULL, updated_at DATETIME NOT NULL, UNIQUE KEY one_day(user_id, work_date)",
        'att_changes' => "$id, user_id INT UNSIGNED NOT NULL, work_date DATE NOT NULL, time_in TIME NULL, time_out TIME NULL, ot_hours DECIMAL(5,2) NULL,
            note VARCHAR(200) NOT NULL DEFAULT '', requested_by INT UNSIGNED NOT NULL, status VARCHAR(10) NOT NULL, decided_by INT UNSIGNED NULL, decided_at DATETIME NULL, created_at DATETIME NOT NULL",
        'payslips' => "$id, user_id INT UNSIGNED NOT NULL, week_start DATE NOT NULL, days INT NOT NULL, hours DECIMAL(7,2) NOT NULL, ot_hours DECIMAL(7,2) NOT NULL,
            basic DECIMAL(12,2) NOT NULL, ot_pay DECIMAL(12,2) NOT NULL, gross DECIMAL(12,2) NOT NULL,
            ded_sss DECIMAL(10,2) NOT NULL, ded_philhealth DECIMAL(10,2) NOT NULL, ded_pagibig DECIMAL(10,2) NOT NULL, ded_tax DECIMAL(10,2) NOT NULL, ded_other DECIMAL(10,2) NOT NULL,
            total_ded DECIMAL(12,2) NOT NULL, net DECIMAL(12,2) NOT NULL, released_by INT UNSIGNED NOT NULL, released_at DATETIME NOT NULL, UNIQUE KEY one_week(user_id, week_start)",
        'requests' => "$id, user_id INT UNSIGNED NOT NULL, type VARCHAR(10) NOT NULL, work_date DATE NULL, amount DECIMAL(10,2) NULL, hours DECIMAL(5,2) NULL,
            reason VARCHAR(500) NOT NULL, status VARCHAR(10) NOT NULL, decided_by INT UNSIGNED NULL, decision_note VARCHAR(200) NOT NULL DEFAULT '', decided_at DATETIME NULL, created_at DATETIME NOT NULL",
        'equipment' => "$id, user_id INT UNSIGNED NOT NULL, site VARCHAR(100) NOT NULL, item VARCHAR(150) NOT NULL, qty INT UNSIGNED NOT NULL, needed_by DATE NULL,
            note VARCHAR(300) NOT NULL DEFAULT '', status VARCHAR(10) NOT NULL, created_at DATETIME NOT NULL",
        'messages' => "$id, from_id INT UNSIGNED NOT NULL, to_id INT UNSIGNED NULL, audience VARCHAR(10) NOT NULL, body TEXT NOT NULL, created_at DATETIME NOT NULL",
        'teams' => "$id, name VARCHAR(80) NOT NULL, site VARCHAR(100) NOT NULL DEFAULT ''",
        'team_members' => "team_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, PRIMARY KEY(team_id, user_id)",
        'inquiries' => "$id, name VARCHAR(100) NOT NULL, phone VARCHAR(40) NOT NULL, email VARCHAR(120) NOT NULL, address VARCHAR(200) NOT NULL, message TEXT NOT NULL, status VARCHAR(10) NOT NULL, created_at DATETIME NOT NULL",
        'projects' => "$id, name VARCHAR(100) NOT NULL, location VARCHAR(100) NOT NULL, stage VARCHAR(60) NOT NULL, progress INT NOT NULL, materials TEXT NOT NULL",
        'news' => "$id, title VARCHAR(150) NOT NULL, body TEXT NOT NULL, image VARCHAR(80) NOT NULL DEFAULT '', created_at DATETIME NOT NULL",
        'settings' => "k VARCHAR(50) PRIMARY KEY, v TEXT NOT NULL",
        'logs' => "$id, user_id INT UNSIGNED NOT NULL, action VARCHAR(40) NOT NULL, detail VARCHAR(300) NOT NULL, created_at DATETIME NOT NULL",
        'throttle' => "k VARCHAR(100) NOT NULL, at INT UNSIGNED NOT NULL, INDEX(k, at)",
    ];
    $sql = [];
    foreach ($tables as $name => $cols) $sql[] = "CREATE TABLE IF NOT EXISTS $name ($cols) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    return $sql;
}

// Changes added after the first version. Runs once, automatically; keeps existing data.
function upgrade(PDO $db): void
{
    $has = fn($t, $c) => (bool)$db->query("SHOW COLUMNS FROM $t LIKE '$c'")->fetch();
    if (!$has('users', 'plus_day')) $db->exec('ALTER TABLE users ADD plus_day DECIMAL(10,2) NOT NULL DEFAULT 0');
    if (!$has('requests', 'new_name')) $db->exec("ALTER TABLE requests ADD new_name VARCHAR(100) NOT NULL DEFAULT ''");
    if (!$has('att_changes', 'day_value')) {
        $db->exec('ALTER TABLE att_changes ADD day_value DECIMAL(3,2) NULL');
        $db->exec("UPDATE att_changes SET status = 'replaced' WHERE status = 'pending' AND time_in IS NULL");
    }
    $db->exec('CREATE TABLE IF NOT EXISTS week_extras (user_id INT UNSIGNED NOT NULL, week_start DATE NOT NULL, plus_pay DECIMAL(10,2) NULL, deduction DECIMAL(10,2) NULL,
        PRIMARY KEY(user_id, week_start)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    if (!$has('payslips', 'plus_pay')) {
        $db->exec('ALTER TABLE payslips ADD plus_pay DECIMAL(12,2) NOT NULL DEFAULT 0');
        $db->exec('ALTER TABLE payslips MODIFY days DECIMAL(5,2) NOT NULL');
        // Weeks now start on Sunday instead of Monday.
        $db->exec('UPDATE payslips SET week_start = DATE_SUB(week_start, INTERVAL 1 DAY) WHERE DAYOFWEEK(week_start) = 2');
    }

    // ---------- version 3: website editor, photos, double pay, projects, inventory ----------
    $add = function (string $t, string $c, string $def) use ($db, $has) { if (!$has($t, $c)) $db->exec("ALTER TABLE $t ADD $c $def"); };
    $make = fn(string $t, string $cols) => $db->exec("CREATE TABLE IF NOT EXISTS $t ($cols) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $id = 'id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY';
    $add('attendance', 'mult', 'TINYINT NOT NULL DEFAULT 1');
    $make('photos', "$id, kind VARCHAR(10) NOT NULL, ref_id INT UNSIGNED NOT NULL, name VARCHAR(80) NOT NULL, sort INT NOT NULL DEFAULT 0, INDEX(kind, ref_id)");
    $hadSection = $has('news', 'section');
    $add('news', 'section', "VARCHAR(20) NOT NULL DEFAULT 'projects'");
    $add('news', 'link', "VARCHAR(300) NOT NULL DEFAULT ''");
    $add('news', 'pinned', 'TINYINT NOT NULL DEFAULT 0');
    $add('news', 'sort', 'INT NOT NULL DEFAULT 0');
    // Pictures of earlier updates move to the photos table.
    if (!$hadSection) $db->exec("INSERT INTO photos (kind, ref_id, name) SELECT 'post', id, image FROM news WHERE image <> ''");
    $add('projects', 'description', "VARCHAR(3000) NOT NULL DEFAULT ''");
    $add('projects', 'link', "VARCHAR(300) NOT NULL DEFAULT ''");
    $add('projects', 'team_id', 'INT UNSIGNED NULL');
    $add('projects', 'target_date', 'DATE NULL');
    $add('projects', 'pinned', 'TINYINT NOT NULL DEFAULT 0');
    $add('projects', 'sort', 'INT NOT NULL DEFAULT 0');
    $add('projects', 'visible', 'TINYINT NOT NULL DEFAULT 1');
    $make('project_updates', "$id, project_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, body VARCHAR(2000) NOT NULL, stage VARCHAR(60) NOT NULL, progress INT NOT NULL, created_at DATETIME NOT NULL, INDEX(project_id)");
    $make('inv_items', "$id, name VARCHAR(120) NOT NULL, description VARCHAR(2000) NOT NULL DEFAULT '', unit VARCHAR(20) NOT NULL DEFAULT 'pcs', created_by INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL");
    $make('inv_stock', 'item_id INT UNSIGNED NOT NULL, boss_id INT UNSIGNED NOT NULL, qty DECIMAL(12,2) NOT NULL, PRIMARY KEY(item_id, boss_id)');
    $make('inv_moves', "$id, item_id INT UNSIGNED NOT NULL, boss_id INT UNSIGNED NOT NULL, qty DECIMAL(12,2) NOT NULL, project_id INT UNSIGNED NULL, reason VARCHAR(200) NOT NULL DEFAULT '', user_id INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, INDEX(item_id), INDEX(project_id)");
    $make('inv_requests', "$id, project_id INT UNSIGNED NOT NULL, user_id INT UNSIGNED NOT NULL, needed_by DATE NULL, note VARCHAR(300) NOT NULL DEFAULT '', status VARCHAR(10) NOT NULL, decided_by INT UNSIGNED NULL, decided_at DATETIME NULL, created_at DATETIME NOT NULL");
    $make('inv_lines', "$id, request_id INT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL, qty DECIMAL(12,2) NOT NULL, INDEX(request_id)");
    $make('receipts', "$id, project_id INT UNSIGNED NULL, boss_id INT UNSIGNED NULL, amount DECIMAL(12,2) NOT NULL, receipt_date DATE NOT NULL, note VARCHAR(300) NOT NULL DEFAULT '', user_id INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL");

    // ---------- version 4: cash advance, separate for each boss ----------
    $make('cash_advances', "$id, user_id INT UNSIGNED NOT NULL, boss_id INT UNSIGNED NOT NULL, amount DECIMAL(10,2) NOT NULL, advance_date DATE NOT NULL, note VARCHAR(200) NOT NULL DEFAULT '', created_by INT UNSIGNED NOT NULL, created_at DATETIME NOT NULL, INDEX(user_id, advance_date)");
    // How much the boss chose to deduct in one week. No row means: as much as the pay allows.
    $make('ca_plan', 'user_id INT UNSIGNED NOT NULL, week_start DATE NOT NULL, boss_id INT UNSIGNED NOT NULL, amount DECIMAL(10,2) NOT NULL, PRIMARY KEY(user_id, week_start, boss_id)');
    // What released payslips really deducted.
    $make('ca_payments', 'user_id INT UNSIGNED NOT NULL, week_start DATE NOT NULL, boss_id INT UNSIGNED NOT NULL, amount DECIMAL(10,2) NOT NULL, PRIMARY KEY(user_id, week_start, boss_id)');
    $add('payslips', 'ca_deduct', 'DECIMAL(12,2) NOT NULL DEFAULT 0');
    $add('requests', 'boss_id', 'INT UNSIGNED NULL');

    // ---------- version 5: GCash details ----------
    $add('users', 'gcash', "VARCHAR(255) NOT NULL DEFAULT ''");
    $add('users', 'gcash_name', "VARCHAR(100) NOT NULL DEFAULT ''");
}

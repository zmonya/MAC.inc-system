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
}

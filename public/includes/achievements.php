<?php
// File: includes/achievements.php

function bnt_achievement_definitions(): array
{
    return array(
        'first_scan' => array(
            'title' => 'Eyes Open',
            'description' => 'Run your first long-range scan.',
            'category' => 'Exploration',
            'objective' => 1,
            'mode' => 'instant',
            'icon' => 'SCAN',
        ),
        'scout_10' => array(
            'title' => 'Sector Scout',
            'description' => 'Scan 10 different sectors.',
            'category' => 'Exploration',
            'objective' => 10,
            'mode' => 'unique',
            'icon' => 'MAP',
        ),
        'explorer_25' => array(
            'title' => 'Pathfinder',
            'description' => 'Warp through 25 different sectors beyond Sol.',
            'category' => 'Exploration',
            'objective' => 25,
            'mode' => 'unique',
            'icon' => 'NAV',
        ),
        'first_trade' => array(
            'title' => 'First Deal',
            'description' => 'Complete your first commodity trade.',
            'category' => 'Trade',
            'objective' => 1,
            'mode' => 'instant',
            'icon' => 'CR',
        ),
        'merchant_25' => array(
            'title' => 'Merchant Captain',
            'description' => 'Complete 25 commodity trades.',
            'category' => 'Trade',
            'objective' => 25,
            'mode' => 'count',
            'icon' => 'TRADE',
        ),
        'port_hopper' => array(
            'title' => 'Port Hopper',
            'description' => 'Dock at 10 different trading ports.',
            'category' => 'Trade',
            'objective' => 10,
            'mode' => 'unique',
            'icon' => 'PORT',
        ),
        'first_upgrade' => array(
            'title' => 'Outfitted',
            'description' => 'Buy your first ship upgrade or device.',
            'category' => 'Ship',
            'objective' => 1,
            'mode' => 'instant',
            'icon' => 'TECH',
        ),
        'veteran_250' => array(
            'title' => 'Flight Veteran',
            'description' => 'Spend 250 turns in active flight.',
            'category' => 'Career',
            'objective' => 250,
            'mode' => 'state',
            'icon' => '250',
        ),
        'founder' => array(
            'title' => 'Founder',
            'description' => 'Own your first planet.',
            'category' => 'Empire',
            'objective' => 1,
            'mode' => 'state',
            'icon' => 'PLANET',
        ),
        'team_player' => array(
            'title' => 'Team Player',
            'description' => 'Join or create a team.',
            'category' => 'Social',
            'objective' => 1,
            'mode' => 'state',
            'icon' => 'TEAM',
        ),
        'cash_100k' => array(
            'title' => 'Cashflow Positive',
            'description' => 'Hold 100,000 credits at one time.',
            'category' => 'Economy',
            'objective' => 100000,
            'mode' => 'state',
            'icon' => '100K',
        ),
    );
}

function bnt_achievements_ensure_tables(): void
{
    global $db;

    static $initialized = false;
    if ($initialized) {
        return;
    }

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}player_achievements (" .
        "ship_id int unsigned NOT NULL," .
        "achievement_key varchar(64) NOT NULL," .
        "unlocked_at datetime NOT NULL," .
        "context varchar(255) NOT NULL DEFAULT ''," .
        "PRIMARY KEY (ship_id, achievement_key)," .
        "KEY unlocked_lookup (ship_id, unlocked_at)" .
        ")"
    );

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}achievement_progress (" .
        "ship_id int unsigned NOT NULL," .
        "achievement_key varchar(64) NOT NULL," .
        "progress int unsigned NOT NULL DEFAULT 0," .
        "updated_at datetime NOT NULL," .
        "PRIMARY KEY (ship_id, achievement_key)" .
        ")"
    );

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}achievement_events (" .
        "ship_id int unsigned NOT NULL," .
        "achievement_key varchar(64) NOT NULL," .
        "event_key varchar(128) NOT NULL," .
        "created_at datetime NOT NULL," .
        "PRIMARY KEY (ship_id, achievement_key, event_key)" .
        ")"
    );

    $initialized = true;
}

function bnt_achievement_is_unlocked(int $shipId, string $achievementKey): bool
{
    global $db;

    bnt_achievements_ensure_tables();

    $result = $db->Execute(
        "SELECT achievement_key FROM {$db->prefix}player_achievements WHERE ship_id=? AND achievement_key=? LIMIT 1",
        array($shipId, $achievementKey)
    );

    return (bool) ($result && !$result->EOF);
}

function bnt_achievement_unlock(int $shipId, string $achievementKey, string $context = ''): bool
{
    global $db;

    bnt_achievements_ensure_tables();

    $definitions = bnt_achievement_definitions();
    if (!isset($definitions[$achievementKey])) {
        return false;
    }

    if (bnt_achievement_is_unlocked($shipId, $achievementKey)) {
        return false;
    }

    $db->Execute(
        "INSERT IGNORE INTO {$db->prefix}player_achievements (ship_id, achievement_key, unlocked_at, context) VALUES (?, ?, UTC_TIMESTAMP(), ?)",
        array($shipId, $achievementKey, substr($context, 0, 255))
    );

    if ((int) $db->Affected_Rows() < 1) {
        return false;
    }

    $achievement = $definitions[$achievementKey];
    playerlog($db, $shipId, LOG_RAW, 'Achievement unlocked: ' . $achievement['title'] . '.');

    return true;
}

function bnt_achievement_set_progress(int $shipId, string $achievementKey, int $progress): void
{
    global $db;

    bnt_achievements_ensure_tables();

    $progress = max(0, $progress);
    $db->Execute(
        "INSERT INTO {$db->prefix}achievement_progress (ship_id, achievement_key, progress, updated_at)
         VALUES (?, ?, ?, UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE progress=GREATEST(progress, VALUES(progress)), updated_at=UTC_TIMESTAMP()",
        array($shipId, $achievementKey, $progress)
    );
}

function bnt_achievement_increment(int $shipId, string $achievementKey, int $amount = 1): void
{
    global $db;

    bnt_achievements_ensure_tables();

    $definitions = bnt_achievement_definitions();
    $achievement = $definitions[$achievementKey] ?? null;
    if ($achievement === null || bnt_achievement_is_unlocked($shipId, $achievementKey)) {
        return;
    }

    $result = $db->Execute(
        "SELECT progress FROM {$db->prefix}achievement_progress WHERE ship_id=? AND achievement_key=? LIMIT 1",
        array($shipId, $achievementKey)
    );
    $current = ($result && !$result->EOF) ? (int) $result->fields['progress'] : 0;
    $newProgress = $current + max(1, $amount);
    $objective = (int) $achievement['objective'];

    bnt_achievement_set_progress($shipId, $achievementKey, min($newProgress, $objective));

    if ($newProgress >= $objective) {
        bnt_achievement_unlock($shipId, $achievementKey, 'progress-complete');
    }
}

function bnt_achievement_record_unique(int $shipId, string $achievementKey, string $eventKey): void
{
    global $db;

    bnt_achievements_ensure_tables();

    $definitions = bnt_achievement_definitions();
    $achievement = $definitions[$achievementKey] ?? null;
    if ($achievement === null || bnt_achievement_is_unlocked($shipId, $achievementKey)) {
        return;
    }

    $existingRes = $db->Execute(
        "SELECT event_key FROM {$db->prefix}achievement_events WHERE ship_id=? AND achievement_key=? AND event_key=? LIMIT 1",
        array($shipId, $achievementKey, $eventKey)
    );
    if ($existingRes && !$existingRes->EOF) {
        return;
    }

    $db->Execute(
        "INSERT IGNORE INTO {$db->prefix}achievement_events (ship_id, achievement_key, event_key, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())",
        array($shipId, $achievementKey, $eventKey)
    );

    $progressRes = $db->Execute(
        "SELECT COUNT(*) AS cnt FROM {$db->prefix}achievement_events WHERE ship_id=? AND achievement_key=?",
        array($shipId, $achievementKey)
    );
    $progress = ($progressRes && !$progressRes->EOF) ? (int) $progressRes->fields['cnt'] : 0;
    $objective = (int) $achievement['objective'];

    bnt_achievement_set_progress($shipId, $achievementKey, min($progress, $objective));

    if ($progress >= $objective) {
        bnt_achievement_unlock($shipId, $achievementKey, 'unique-progress-complete');
    }
}

function bnt_achievement_count(int $shipId): int
{
    global $db;

    bnt_achievements_ensure_tables();

    $result = $db->Execute(
        "SELECT COUNT(*) AS cnt FROM {$db->prefix}player_achievements WHERE ship_id=?",
        array($shipId)
    );

    return ($result && !$result->EOF) ? (int) $result->fields['cnt'] : 0;
}

function bnt_achievement_get_recent(int $shipId, int $limit = 6): array
{
    global $db;

    bnt_achievements_ensure_tables();

    $result = $db->SelectLimit(
        "SELECT achievement_key, unlocked_at, context FROM {$db->prefix}player_achievements WHERE ship_id=? ORDER BY unlocked_at DESC",
        max(1, $limit),
        -1,
        array($shipId)
    );

    $rows = array();
    if ($result) {
        $definitions = bnt_achievement_definitions();
        while (!$result->EOF) {
            $row = $result->fields;
            $achievementKey = (string) $row['achievement_key'];
            $definition = $definitions[$achievementKey] ?? null;
            if ($definition !== null) {
                $rows[] = array(
                    'achievement_key' => $achievementKey,
                    'title' => $definition['title'],
                    'description' => $definition['description'],
                    'category' => $definition['category'],
                    'icon' => $definition['icon'],
                    'unlocked_at' => $row['unlocked_at'],
                );
            }
            $result->MoveNext();
        }
    }

    return $rows;
}

function bnt_achievement_get_all(int $shipId): array
{
    global $db;

    bnt_achievements_ensure_tables();

    $unlockedRes = $db->Execute(
        "SELECT achievement_key, unlocked_at, context FROM {$db->prefix}player_achievements WHERE ship_id=?",
        array($shipId)
    );
    $unlocked = array();
    if ($unlockedRes) {
        while (!$unlockedRes->EOF) {
            $row = $unlockedRes->fields;
            $unlocked[(string) $row['achievement_key']] = $row;
            $unlockedRes->MoveNext();
        }
    }

    $progressRes = $db->Execute(
        "SELECT achievement_key, progress FROM {$db->prefix}achievement_progress WHERE ship_id=?",
        array($shipId)
    );
    $progressMap = array();
    if ($progressRes) {
        while (!$progressRes->EOF) {
            $progressMap[(string) $progressRes->fields['achievement_key']] = (int) $progressRes->fields['progress'];
            $progressRes->MoveNext();
        }
    }

    $achievements = array();
    foreach (bnt_achievement_definitions() as $achievementKey => $definition) {
        $progress = min((int) ($progressMap[$achievementKey] ?? 0), (int) $definition['objective']);
        $unlockRow = $unlocked[$achievementKey] ?? null;
        $achievements[] = array(
            'achievement_key' => $achievementKey,
            'title' => $definition['title'],
            'description' => $definition['description'],
            'category' => $definition['category'],
            'icon' => $definition['icon'],
            'objective' => (int) $definition['objective'],
            'progress' => $unlockRow ? (int) $definition['objective'] : $progress,
            'unlocked' => $unlockRow !== null,
            'unlocked_at' => $unlockRow['unlocked_at'] ?? null,
        );
    }

    usort($achievements, function (array $a, array $b): int {
        if ($a['unlocked'] === $b['unlocked']) {
            return strcmp($a['title'], $b['title']);
        }

        return $a['unlocked'] ? -1 : 1;
    });

    return $achievements;
}

function bnt_achievement_sync_player_state(int $shipId): void
{
    global $db;

    bnt_achievements_ensure_tables();

    $shipRes = $db->Execute(
        "SELECT ship_id, turns_used, rating, team, credits, ship_destroyed
           FROM {$db->prefix}ships
          WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$shipRes || $shipRes->EOF) {
        return;
    }

    $ship = $shipRes->fields;
    if ((string) $ship['ship_destroyed'] === 'Y') {
        return;
    }

    $turnsUsed = (int) $ship['turns_used'];
    $tradeCount = (int) $ship['rating'];
    $teamId = (int) $ship['team'];
    $credits = (int) $ship['credits'];

    if ($tradeCount > 0) {
        bnt_achievement_unlock($shipId, 'first_trade', 'sync-trade-rating');
        bnt_achievement_set_progress($shipId, 'merchant_25', min(25, $tradeCount));
        if ($tradeCount >= 25) {
            bnt_achievement_unlock($shipId, 'merchant_25', 'sync-trade-rating');
        }
    }

    bnt_achievement_set_progress($shipId, 'veteran_250', min(250, $turnsUsed));
    if ($turnsUsed >= 250) {
        bnt_achievement_unlock($shipId, 'veteran_250', 'sync-turns-used');
    }

    if ($teamId > 0) {
        bnt_achievement_unlock($shipId, 'team_player', 'sync-team');
    }

    if ($credits >= 100000) {
        bnt_achievement_set_progress($shipId, 'cash_100k', 100000);
        bnt_achievement_unlock($shipId, 'cash_100k', 'sync-credits');
    } else {
        bnt_achievement_set_progress($shipId, 'cash_100k', max(0, $credits));
    }

    $planetRes = $db->Execute(
        "SELECT COUNT(*) AS cnt FROM {$db->prefix}planets WHERE owner=?",
        array($shipId)
    );
    $planetCount = ($planetRes && !$planetRes->EOF) ? (int) $planetRes->fields['cnt'] : 0;
    bnt_achievement_set_progress($shipId, 'founder', min(1, $planetCount));
    if ($planetCount > 0) {
        bnt_achievement_unlock($shipId, 'founder', 'sync-planet-owner');
    }
}

function bnt_achievement_note_scan(int $shipId, int $sectorId): void
{
    bnt_achievement_unlock($shipId, 'first_scan', 'scan:' . $sectorId);
    bnt_achievement_record_unique($shipId, 'scout_10', 'sector:' . $sectorId);
}

function bnt_achievement_note_move(int $shipId, int $sectorId): void
{
    if ($sectorId === 0) {
        return;
    }

    bnt_achievement_record_unique($shipId, 'explorer_25', 'sector:' . $sectorId);
}

function bnt_achievement_note_port_visit(int $shipId, int $sectorId): void
{
    bnt_achievement_record_unique($shipId, 'port_hopper', 'sector:' . $sectorId);
}

function bnt_achievement_note_trade(int $shipId): void
{
    bnt_achievement_unlock($shipId, 'first_trade', 'trade');
    bnt_achievement_increment($shipId, 'merchant_25');
}

function bnt_achievement_note_upgrade(int $shipId): void
{
    bnt_achievement_unlock($shipId, 'first_upgrade', 'upgrade');
}
?>

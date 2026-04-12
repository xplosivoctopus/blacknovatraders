<?php
// File: includes/missions.php
// Phase 2 Mission System

// ── Mission Definitions ───────────────────────────────────────────────────────
function bnt_missions_definitions(): array
{
    return array(
        'scan_5_sectors' => array(
            'title'            => 'Recon Specialist',
            'description'      => 'Scan 5 different sectors using your long-range scanner.',
            'objective'        => 5,
            'objective_unique' => true,
            'reward_credits'   => 1200,
            'prereq'           => null,
        ),
        'visit_5_ports' => array(
            'title'            => 'Port Hopper',
            'description'      => 'Dock at 5 different trading ports across the galaxy.',
            'objective'        => 5,
            'objective_unique' => true,
            'reward_credits'   => 1500,
            'prereq'           => null,
        ),
        'trade_5_times' => array(
            'title'            => 'Merchant Apprentice',
            'description'      => 'Complete 5 commodity trades.',
            'objective'        => 5,
            'objective_unique' => false,
            'reward_credits'   => 2000,
            'prereq'           => null,
        ),
        'buy_3_upgrades' => array(
            'title'            => 'Fleet Engineer',
            'description'      => 'Purchase 3 ship upgrades or devices.',
            'objective'        => 3,
            'objective_unique' => false,
            'reward_credits'   => 4000,
            'prereq'           => null,
        ),
        'explore_10_sectors' => array(
            'title'            => 'Deep Space Explorer',
            'description'      => 'Warp through 10 different sectors beyond Sol.',
            'objective'        => 10,
            'objective_unique' => true,
            'reward_credits'   => 3000,
            'prereq'           => null,
        ),
        'trade_10_times' => array(
            'title'            => 'Commodities Broker',
            'description'      => 'Complete 10 commodity trades.',
            'objective'        => 10,
            'objective_unique' => false,
            'reward_credits'   => 5000,
            'prereq'           => 'trade_5_times',
        ),
        'explore_25_sectors' => array(
            'title'            => 'Void Walker',
            'description'      => 'Explore 25 different sectors of deep space.',
            'objective'        => 25,
            'objective_unique' => true,
            'reward_credits'   => 7500,
            'prereq'           => 'explore_10_sectors',
        ),
    );
}

// ── Table Setup ───────────────────────────────────────────────────────────────
function bnt_missions_ensure_tables(): void
{
    global $db;

    static $initialized = false;
    if ($initialized) {
        return;
    }

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}player_missions (" .
        "ship_id int unsigned NOT NULL," .
        "mission_key varchar(64) NOT NULL," .
        "status enum('active','completed','claimed') NOT NULL DEFAULT 'active'," .
        "progress int unsigned NOT NULL DEFAULT 0," .
        "started_at datetime NOT NULL," .
        "completed_at datetime DEFAULT NULL," .
        "claimed_at datetime DEFAULT NULL," .
        "PRIMARY KEY (ship_id, mission_key)," .
        "KEY ship_status (ship_id, status)" .
        ")"
    );

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}mission_events (" .
        "ship_id int unsigned NOT NULL," .
        "mission_key varchar(64) NOT NULL," .
        "event_key varchar(128) NOT NULL," .
        "created_at datetime NOT NULL," .
        "PRIMARY KEY (ship_id, mission_key, event_key)" .
        ")"
    );

    $initialized = true;
}

// ── Eligibility ───────────────────────────────────────────────────────────────
function bnt_missions_should_track_ship(int $shipId): bool
{
    global $db;

    bnt_missions_ensure_tables();

    $shipResult = $db->Execute(
        "SELECT turns_used, ship_destroyed FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$shipResult || $shipResult->EOF) {
        return false;
    }
    if ((string) $shipResult->fields['ship_destroyed'] === 'Y') {
        return false; // Dead ships don't earn mission progress
    }

    $result = $db->Execute(
        "SELECT ship_id FROM {$db->prefix}player_missions WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if ($result && !$result->EOF) {
        return true; // Already enrolled in the mission system
    }

    return ((int) $shipResult->fields['turns_used'] >= 30);
}

function bnt_missions_get_status(int $shipId, string $missionKey): ?string
{
    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT status FROM {$db->prefix}player_missions WHERE ship_id=? AND mission_key=? LIMIT 1",
        array($shipId, $missionKey)
    );
    if (!$result || $result->EOF) {
        return null;
    }

    return (string) $result->fields['status'];
}

function bnt_missions_is_eligible(int $shipId, string $missionKey): bool
{
    $definitions = bnt_missions_definitions();
    if (!isset($definitions[$missionKey])) {
        return false;
    }

    $prereq = $definitions[$missionKey]['prereq'] ?? null;
    if ($prereq !== null) {
        $prereqStatus = bnt_missions_get_status($shipId, $prereq);
        if ($prereqStatus !== 'completed' && $prereqStatus !== 'claimed') {
            return false;
        }
    }

    return true;
}

// ── Activation ────────────────────────────────────────────────────────────────
function bnt_missions_activate_eligible(int $shipId): void
{
    if (!bnt_missions_should_track_ship($shipId)) {
        return;
    }

    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT mission_key FROM {$db->prefix}player_missions WHERE ship_id=?",
        array($shipId)
    );
    $tracked = array();
    if ($result) {
        while (!$result->EOF) {
            $tracked[(string) $result->fields['mission_key']] = true;
            $result->MoveNext();
        }
    }

    foreach (array_keys(bnt_missions_definitions()) as $missionKey) {
        if (isset($tracked[$missionKey])) {
            continue;
        }
        if (!bnt_missions_is_eligible($shipId, $missionKey)) {
            continue;
        }

        $db->Execute(
            "INSERT IGNORE INTO {$db->prefix}player_missions (ship_id, mission_key, status, progress, started_at) VALUES (?, ?, 'active', 0, UTC_TIMESTAMP())",
            array($shipId, $missionKey)
        );
    }
}

// ── Progress Tracking ─────────────────────────────────────────────────────────
// Used for unique-event missions (scan sector X, visit port in sector X, warp to sector X).
// The event_key is deduplicated via PRIMARY KEY, so revisiting the same sector doesn't count twice.
function bnt_missions_record_event(int $shipId, string $missionKey, string $eventKey): void
{
    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT progress FROM {$db->prefix}player_missions WHERE ship_id=? AND mission_key=? AND status='active' LIMIT 1",
        array($shipId, $missionKey)
    );
    if (!$result || $result->EOF) {
        return;
    }

    $currentProgress = (int) $result->fields['progress'];

    $definitions = bnt_missions_definitions();
    $def = $definitions[$missionKey] ?? null;
    if ($def === null) {
        return;
    }

    $existingRes = $db->Execute(
        "SELECT event_key FROM {$db->prefix}mission_events WHERE ship_id=? AND mission_key=? AND event_key=? LIMIT 1",
        array($shipId, $missionKey, $eventKey)
    );
    if ($existingRes && !$existingRes->EOF) {
        return; // Duplicate event, no progress
    }

    $db->Execute(
        "INSERT IGNORE INTO {$db->prefix}mission_events (ship_id, mission_key, event_key, created_at) VALUES (?, ?, ?, UTC_TIMESTAMP())",
        array($shipId, $missionKey, $eventKey)
    );

    $newProgress = $currentProgress + 1;
    $objective   = (int) $def['objective'];

    if ($newProgress >= $objective) {
        $db->Execute(
            "UPDATE {$db->prefix}player_missions SET progress=?, status='completed', completed_at=UTC_TIMESTAMP() WHERE ship_id=? AND mission_key=? AND status='active'",
            array($objective, $shipId, $missionKey)
        );
    } else {
        $db->Execute(
            "UPDATE {$db->prefix}player_missions SET progress=? WHERE ship_id=? AND mission_key=? AND status='active'",
            array($newProgress, $shipId, $missionKey)
        );
    }
}

// Used for count-based missions (trade, upgrade) where repeating the same action always counts.
function bnt_missions_increment(int $shipId, string $missionKey): void
{
    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT progress FROM {$db->prefix}player_missions WHERE ship_id=? AND mission_key=? AND status='active' LIMIT 1",
        array($shipId, $missionKey)
    );
    if (!$result || $result->EOF) {
        return;
    }

    $currentProgress = (int) $result->fields['progress'];

    $definitions = bnt_missions_definitions();
    $def = $definitions[$missionKey] ?? null;
    if ($def === null) {
        return;
    }

    $newProgress = $currentProgress + 1;
    $objective   = (int) $def['objective'];

    if ($newProgress >= $objective) {
        $db->Execute(
            "UPDATE {$db->prefix}player_missions SET progress=?, status='completed', completed_at=UTC_TIMESTAMP() WHERE ship_id=? AND mission_key=? AND status='active'",
            array($objective, $shipId, $missionKey)
        );
    } else {
        $db->Execute(
            "UPDATE {$db->prefix}player_missions SET progress=? WHERE ship_id=? AND mission_key=? AND status='active'",
            array($newProgress, $shipId, $missionKey)
        );
    }
}

// ── Claim & Reward ────────────────────────────────────────────────────────────
function bnt_missions_claim(int $shipId, string $missionKey)
{
    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT status FROM {$db->prefix}player_missions WHERE ship_id=? AND mission_key=? LIMIT 1",
        array($shipId, $missionKey)
    );
    if (!$result || $result->EOF) {
        return false;
    }
    if ((string) $result->fields['status'] !== 'completed') {
        return false;
    }

    $definitions = bnt_missions_definitions();
    $def = $definitions[$missionKey] ?? null;
    if ($def === null) {
        return false;
    }

    $db->Execute(
        "UPDATE {$db->prefix}player_missions SET status='claimed', claimed_at=UTC_TIMESTAMP() WHERE ship_id=? AND mission_key=? AND status='completed'",
        array($shipId, $missionKey)
    );
    if ((int) $db->Affected_Rows() < 1) {
        return false;
    }

    $credits = bnt_research_mission_reward_credits($shipId, (int) $def['reward_credits']);
    if ($credits > 0) {
        $db->Execute(
            "UPDATE {$db->prefix}ships SET credits=credits+? WHERE ship_id=?",
            array($credits, $shipId)
        );
    }

    playerlog($db, $shipId, LOG_RAW, 'Mission complete: ' . $def['title'] . '. +' . NUMBER($credits) . ' credits.');

    // Unlock any missions that were waiting on this one
    bnt_missions_activate_eligible($shipId);

    return $credits;
}

// ── Data Retrieval ────────────────────────────────────────────────────────────
function bnt_missions_get_all(int $shipId): array
{
    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT mission_key, status, progress, started_at, completed_at, claimed_at FROM {$db->prefix}player_missions WHERE ship_id=?",
        array($shipId)
    );
    $playerMissions = array();
    if ($result) {
        while (!$result->EOF) {
            $row = $result->fields;
            $playerMissions[(string) $row['mission_key']] = $row;
            $result->MoveNext();
        }
    }

    $definitions = bnt_missions_definitions();
    $missions    = array();
    foreach ($definitions as $missionKey => $def) {
        $pm = $playerMissions[$missionKey] ?? null;

        if ($pm === null) {
            // Not yet activated — show as locked if prereq unmet, else pending activation
            $eligible = bnt_missions_is_eligible($shipId, $missionKey);
            $status   = $eligible ? 'pending' : 'locked';
        } else {
            $status = (string) $pm['status'];
        }

        $missions[] = array(
            'mission_key'    => $missionKey,
            'title'          => $def['title'],
            'description'    => $def['description'],
            'objective'      => (int) $def['objective'],
            'reward_credits' => (int) $def['reward_credits'],
            'prereq'         => $def['prereq'] ?? null,
            'status'         => $status,
            'progress'       => $pm ? (int) $pm['progress'] : 0,
            'completed_at'   => $pm ? $pm['completed_at'] : null,
            'claimed_at'     => $pm ? $pm['claimed_at'] : null,
        );
    }

    return $missions;
}

function bnt_missions_claimable_count(int $shipId): int
{
    global $db;

    bnt_missions_ensure_tables();

    $result = $db->Execute(
        "SELECT COUNT(*) AS cnt FROM {$db->prefix}player_missions WHERE ship_id=? AND status='completed'",
        array($shipId)
    );
    if (!$result || $result->EOF) {
        return 0;
    }

    return (int) $result->fields['cnt'];
}

// ── Action Hooks ──────────────────────────────────────────────────────────────
function bnt_missions_note_scan(int $shipId, int $sectorId): void
{
    bnt_missions_activate_eligible($shipId);
    bnt_missions_record_event($shipId, 'scan_5_sectors', 'sector:' . $sectorId);
}

function bnt_missions_note_move(int $shipId, int $sectorId): void
{
    bnt_missions_activate_eligible($shipId);
    if ($sectorId === 0) {
        return; // Sol doesn't count for exploration missions
    }
    bnt_missions_record_event($shipId, 'explore_10_sectors', 'sector:' . $sectorId);
    bnt_missions_record_event($shipId, 'explore_25_sectors', 'sector:' . $sectorId);
}

function bnt_missions_note_port_visit(int $shipId, int $sectorId): void
{
    bnt_missions_activate_eligible($shipId);
    bnt_missions_record_event($shipId, 'visit_5_ports', 'sector:' . $sectorId);
}

function bnt_missions_note_trade(int $shipId, int $tradeValue = 0): void
{
    // Require at least 50 credits of economic activity to prevent micro-trade farming
    if ($tradeValue > 0 && $tradeValue < 50) {
        return;
    }
    bnt_missions_activate_eligible($shipId);
    bnt_missions_increment($shipId, 'trade_5_times');
    bnt_missions_increment($shipId, 'trade_10_times');
}

function bnt_missions_note_upgrade(int $shipId): void
{
    bnt_missions_activate_eligible($shipId);
    bnt_missions_increment($shipId, 'buy_3_upgrades');
}

// ── Retroactive Sync ──────────────────────────────────────────────────────────
// Called once after first mission activation to credit players who crossed the
// 30-turn threshold having already made trades (mission system wasn't active yet).
function bnt_missions_sync_player_state(int $shipId): void
{
    global $db;

    if (!bnt_missions_should_track_ship($shipId)) {
        return;
    }

    bnt_missions_ensure_tables();

    // Skip if any progress or events already exist — sync already ran or player
    // has been actively earning mission credit through normal gameplay.
    $hasProgress = $db->Execute(
        "SELECT COUNT(*) AS cnt FROM {$db->prefix}player_missions WHERE ship_id=? AND progress > 0",
        array($shipId)
    );
    if ($hasProgress && !$hasProgress->EOF && (int) $hasProgress->fields['cnt'] > 0) {
        return;
    }

    $hasEvents = $db->Execute(
        "SELECT COUNT(*) AS cnt FROM {$db->prefix}mission_events WHERE ship_id=?",
        array($shipId)
    );
    if ($hasEvents && !$hasEvents->EOF && (int) $hasEvents->fields['cnt'] > 0) {
        return;
    }

    // Use trade rating as proxy for historical trade count (each trade grants +1 rating).
    $ship = $db->Execute(
        "SELECT rating FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$ship || $ship->EOF) {
        return;
    }

    $tradesToCredit = min((int) $ship->fields['rating'], 10);
    for ($i = 0; $i < $tradesToCredit; $i++) {
        bnt_missions_increment($shipId, 'trade_5_times');
        bnt_missions_increment($shipId, 'trade_10_times');
    }
}
?>

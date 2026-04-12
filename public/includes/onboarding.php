<?php
// File: includes/onboarding.php

function bnt_onboarding_definitions(): array
{
    return array(
        'scan_route' => array(
            'title' => 'Scout the route',
            'description' => 'Run a long-range scan on a neighboring sector before moving.',
            'reward_credits' => 250,
            'action_url' => 'lrscan.php?sector=1',
            'action_label' => 'Scan Sector 1',
            'action_modal' => true,
            'action_modal_title' => 'Scan Sector 1',
            'action_refresh_on_close' => true,
        ),
        'move_sector_1' => array(
            'title' => 'Leave Sol',
            'description' => 'Warp from Sol to sector 1 to begin your first trade run.',
            'reward_credits' => 300,
            'action_url' => 'move.php?sector=1',
            'action_label' => 'Warp To Sector 1',
        ),
        'dock_first_port' => array(
            'title' => 'Dock at a port',
            'description' => 'Open a trading port and inspect what it buys and sells.',
            'reward_credits' => 450,
            'action_url' => 'port.php',
            'action_label' => 'Open Port',
            'action_modal' => true,
            'action_modal_title' => 'Trading Port',
            'action_refresh_on_close' => true,
        ),
        'trade_once' => array(
            'title' => 'Complete a trade',
            'description' => 'Buy or sell at least one commodity to learn the turn-for-profit loop.',
            'reward_credits' => 900,
            'action_url' => 'port.php',
            'action_label' => 'Trade Commodities',
            'action_modal' => true,
            'action_modal_title' => 'Trading Port',
            'action_refresh_on_close' => true,
        ),
        'return_sol' => array(
            'title' => 'Return to Sol',
            'description' => 'Head back to sector 0 so you can access the Sol supply depot.',
            'reward_credits' => 500,
            'action_url' => 'move.php?sector=0',
            'action_label' => 'Return To Sol',
        ),
        'buy_upgrade' => array(
            'title' => 'Buy your first upgrade',
            'description' => 'Use the Sol special port to improve your ship or install a device.',
            'reward_credits' => 1600,
            'action_url' => 'port.php',
            'action_label' => 'Open Sol Depot',
            'action_modal' => true,
            'action_modal_title' => 'Sol Depot',
            'action_refresh_on_close' => true,
        ),
    );
}

function bnt_onboarding_bonus_definition(): array
{
    return array(
        'mission_key' => 'starter_bonus',
        'title' => 'Starter flight complete',
        'description' => 'You finished the first-session mission chain.',
        'reward_credits' => 2500,
    );
}

function bnt_onboarding_ensure_table(): void
{
    global $db;

    static $initialized = false;
    if ($initialized) {
        return;
    }

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}onboarding_progress (" .
        "ship_id int unsigned NOT NULL," .
        "mission_key varchar(64) NOT NULL," .
        "completed_at datetime NOT NULL," .
        "reward_credits int unsigned NOT NULL default 0," .
        "context varchar(255) NOT NULL default ''," .
        "PRIMARY KEY (ship_id, mission_key)," .
        "KEY mission_key (mission_key)" .
        ")"
    );

    $initialized = true;
}

function bnt_onboarding_has_completion(int $shipId, string $missionKey): bool
{
    global $db;

    bnt_onboarding_ensure_table();

    $result = $db->Execute(
        "SELECT mission_key FROM {$db->prefix}onboarding_progress WHERE ship_id=? AND mission_key=? LIMIT 1",
        array($shipId, $missionKey)
    );

    return (bool) ($result && !$result->EOF);
}

function bnt_onboarding_has_any_progress(int $shipId): bool
{
    global $db;

    bnt_onboarding_ensure_table();

    $result = $db->Execute(
        "SELECT mission_key FROM {$db->prefix}onboarding_progress WHERE ship_id=? LIMIT 1",
        array($shipId)
    );

    return (bool) ($result && !$result->EOF);
}

function bnt_onboarding_should_track_ship(int $shipId): bool
{
    global $db;

    $shipResult = $db->Execute(
        "SELECT turns_used, ship_destroyed FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$shipResult || $shipResult->EOF) {
        return false;
    }
    if ((string) $shipResult->fields['ship_destroyed'] === 'Y') {
        return false; // Dead ships don't earn onboarding credit
    }

    if (bnt_onboarding_has_any_progress($shipId)) {
        return true;
    }

    return ((int) $shipResult->fields['turns_used'] <= 75);
}

function bnt_onboarding_reward_ship(int $shipId, int $credits, string $title, string $description): void
{
    global $db;

    if ($credits > 0) {
        $db->Execute(
            "UPDATE {$db->prefix}ships SET credits=credits+? WHERE ship_id=?",
            array($credits, $shipId)
        );
    }

    $summary = $title . ': ' . $description;
    if ($credits > 0) {
        $summary .= ' +' . NUMBER($credits) . ' credits.';
    }

    playerlog($db, $shipId, LOG_RAW, $summary);
}

function bnt_onboarding_maybe_grant_bonus(int $shipId): void
{
    $bonus = bnt_onboarding_bonus_definition();
    if (bnt_onboarding_has_completion($shipId, $bonus['mission_key'])) {
        return;
    }

    foreach (array_keys(bnt_onboarding_definitions()) as $missionKey) {
        if (!bnt_onboarding_has_completion($shipId, $missionKey)) {
            return;
        }
    }

    global $db;

    $db->Execute(
        "INSERT INTO {$db->prefix}onboarding_progress (ship_id, mission_key, completed_at, reward_credits, context) VALUES (?, ?, UTC_TIMESTAMP(), ?, ?)",
        array($shipId, $bonus['mission_key'], (int) $bonus['reward_credits'], 'starter-campaign-complete')
    );

    bnt_onboarding_reward_ship(
        $shipId,
        (int) $bonus['reward_credits'],
        $bonus['title'],
        $bonus['description']
    );
}

function bnt_onboarding_customize_mission(int $shipId, string $missionKey, array $mission): array
{
    global $db;

    if ($missionKey !== 'scan_route' && $missionKey !== 'move_sector_1' && $missionKey !== 'return_sol') {
        return $mission;
    }

    $shipResult = $db->Execute(
        "SELECT sector FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$shipResult || $shipResult->EOF) {
        return $mission;
    }

    $currentSector = (int) $shipResult->fields['sector'];
    if ($missionKey === 'scan_route') {
        $linkResult = $db->Execute(
            "SELECT link_dest FROM {$db->prefix}links WHERE link_start=? ORDER BY link_dest ASC LIMIT 1",
            array($currentSector)
        );
        if (!$linkResult || $linkResult->EOF) {
            $mission['description'] = 'Run a long-range scan on a sector directly linked from your current location before moving.';
            $mission['action_label'] = 'Scan A Linked Sector';
            $mission['action_modal_title'] = 'Scan A Linked Sector';
            $mission['action_url'] = 'lrscan.php';
            return $mission;
        }

        $targetSector = (int) $linkResult->fields['link_dest'];
        $mission['description'] = 'Run a long-range scan on a sector directly linked from your current location before moving.';
        $mission['action_url'] = 'lrscan.php?sector=' . $targetSector;
        $mission['action_label'] = 'Scan Sector ' . $targetSector;
        $mission['action_modal_title'] = 'Scan Sector ' . $targetSector;

        return $mission;
    }

    $preferredTarget = ($missionKey === 'return_sol') ? 0 : 1;
    $linkResult = $db->Execute(
        "SELECT link_dest FROM {$db->prefix}links WHERE link_start=? ORDER BY CASE WHEN link_dest=? THEN 0 ELSE 1 END, link_dest ASC LIMIT 1",
        array($currentSector, $preferredTarget)
    );
    if (!$linkResult || $linkResult->EOF) {
        if ($missionKey === 'return_sol') {
            $mission['description'] = 'Warp to sector 0 from a directly linked neighboring sector so you can access the Sol supply depot.';
            $mission['action_label'] = 'Warp To A Linked Sector';
            $mission['action_modal_title'] = 'Warp';
            $mission['action_url'] = 'move.php';
        } else {
            $mission['description'] = 'Warp to a directly linked neighboring sector to begin your first trade run.';
            $mission['action_label'] = 'Warp To A Linked Sector';
            $mission['action_modal_title'] = 'Warp';
            $mission['action_url'] = 'move.php';
        }
        $mission['action_modal'] = true;
        $mission['action_refresh_on_close'] = true;
        return $mission;
    }

    $targetSector = (int) $linkResult->fields['link_dest'];
    if ($missionKey === 'return_sol') {
        $mission['description'] = 'Warp to sector 0 from a directly linked neighboring sector so you can access the Sol supply depot.';
        $mission['action_label'] = 'Return To Sector ' . $targetSector;
    } else {
        $mission['description'] = 'Warp to a directly linked neighboring sector to begin your first trade run.';
        $mission['action_label'] = 'Warp To Sector ' . $targetSector;
    }
    $mission['action_url'] = 'move.php?sector=' . $targetSector;
    $mission['action_modal'] = true;
    $mission['action_modal_title'] = 'Warp To Sector ' . $targetSector;
    $mission['action_refresh_on_close'] = true;

    return $mission;
}

function bnt_onboarding_mark_complete(int $shipId, string $missionKey, string $context = ''): bool
{
    global $db;

    $definitions = bnt_onboarding_definitions();
    if (!isset($definitions[$missionKey])) {
        return false;
    }

    bnt_onboarding_ensure_table();

    if (!bnt_onboarding_should_track_ship($shipId)) {
        return false;
    }

    if (bnt_onboarding_has_completion($shipId, $missionKey)) {
        return false;
    }

    $mission = $definitions[$missionKey];
    $db->Execute(
        "INSERT INTO {$db->prefix}onboarding_progress (ship_id, mission_key, completed_at, reward_credits, context) VALUES (?, ?, UTC_TIMESTAMP(), ?, ?)",
        array($shipId, $missionKey, (int) $mission['reward_credits'], substr($context, 0, 255))
    );

    bnt_onboarding_reward_ship(
        $shipId,
        (int) $mission['reward_credits'],
        'Starter mission complete',
        $mission['title']
    );

    bnt_onboarding_maybe_grant_bonus($shipId);

    return true;
}

function bnt_onboarding_get_progress(int $shipId): array
{
    global $db;

    bnt_onboarding_ensure_table();

    $result = $db->Execute(
        "SELECT mission_key, completed_at, reward_credits, context
           FROM {$db->prefix}onboarding_progress
          WHERE ship_id=?",
        array($shipId)
    );

    $completed = array();
    if ($result) {
        while (!$result->EOF) {
            $row = $result->fields;
            $completed[(string) $row['mission_key']] = $row;
            $result->MoveNext();
        }
    }

    $missions = array();
    foreach (bnt_onboarding_definitions() as $missionKey => $definition) {
        $definition = bnt_onboarding_customize_mission($shipId, $missionKey, $definition);
        $row = $completed[$missionKey] ?? null;
        $missions[] = array(
            'mission_key' => $missionKey,
            'title' => $definition['title'],
            'description' => $definition['description'],
            'reward_credits' => (int) $definition['reward_credits'],
            'action_url' => $definition['action_url'],
            'action_label' => $definition['action_label'],
            'action_modal' => !empty($definition['action_modal']),
            'action_modal_title' => $definition['action_modal_title'] ?? null,
            'action_refresh_on_close' => !empty($definition['action_refresh_on_close']),
            'is_complete' => ($row !== null),
            'completed_at' => $row['completed_at'] ?? null,
        );
    }

    $completedCount = 0;
    foreach ($missions as $mission) {
        if (!empty($mission['is_complete'])) {
            $completedCount++;
        }
    }

    $bonus = bnt_onboarding_bonus_definition();
    $bonusComplete = isset($completed[$bonus['mission_key']]);

    return array(
        'missions' => $missions,
        'completed_count' => $completedCount,
        'total_count' => count($missions),
        'is_complete' => ($completedCount === count($missions)),
        'bonus_complete' => $bonusComplete,
        'bonus_reward_credits' => (int) $bonus['reward_credits'],
    );
}

function bnt_onboarding_sync_player_state(array $playerinfo): void
{
    $shipId = (int) ($playerinfo['ship_id'] ?? 0);
    if ($shipId < 1 || !bnt_onboarding_should_track_ship($shipId)) {
        return;
    }

    $hasUpgrade = (
        (int) ($playerinfo['hull'] ?? 0) > 0 ||
        (int) ($playerinfo['engines'] ?? 0) > 0 ||
        (int) ($playerinfo['power'] ?? 0) > 0 ||
        (int) ($playerinfo['computer'] ?? 0) > 0 ||
        (int) ($playerinfo['sensors'] ?? 0) > 0 ||
        (int) ($playerinfo['beams'] ?? 0) > 0 ||
        (int) ($playerinfo['torp_launchers'] ?? 0) > 0 ||
        (int) ($playerinfo['shields'] ?? 0) > 0 ||
        (int) ($playerinfo['armor'] ?? 0) > 0 ||
        (int) ($playerinfo['cloak'] ?? 0) > 0 ||
        (int) ($playerinfo['dev_warpedit'] ?? 0) > 0 ||
        (int) ($playerinfo['dev_genesis'] ?? 0) > 0 ||
        (int) ($playerinfo['dev_beacon'] ?? 0) > 0 ||
        (int) ($playerinfo['dev_emerwarp'] ?? 0) > 0 ||
        (int) ($playerinfo['dev_minedeflector'] ?? 0) > 0 ||
        (string) ($playerinfo['dev_escapepod'] ?? 'N') === 'Y' ||
        (string) ($playerinfo['dev_fuelscoop'] ?? 'N') === 'Y' ||
        (string) ($playerinfo['dev_lssd'] ?? 'N') === 'Y'
    );

    if ((int) ($playerinfo['sector'] ?? -1) > 0) {
        bnt_onboarding_mark_complete($shipId, 'move_sector_1', 'sync:left-sol');
    }

    if ((int) ($playerinfo['sector'] ?? -1) === 0 && bnt_onboarding_has_completion($shipId, 'move_sector_1')) {
        bnt_onboarding_mark_complete($shipId, 'return_sol', 'sync:sector-0');
    }

    if ((int) ($playerinfo['rating'] ?? 0) > 0) {
        bnt_onboarding_mark_complete($shipId, 'trade_once', 'sync:rating');
        bnt_onboarding_mark_complete($shipId, 'dock_first_port', 'sync:trade-implies-port');
    }

    if ($hasUpgrade) {
        bnt_onboarding_mark_complete($shipId, 'buy_upgrade', 'sync:upgrade-state');
        bnt_onboarding_mark_complete($shipId, 'dock_first_port', 'sync:upgrade-implies-port');
    }
}

function bnt_onboarding_next_mission(array $progress): ?array
{
    foreach ($progress['missions'] as $mission) {
        if (empty($mission['is_complete'])) {
            return $mission;
        }
    }

    return null;
}

function bnt_onboarding_note_scan(int $shipId, int $sectorId): void
{
    bnt_onboarding_mark_complete($shipId, 'scan_route', 'scan:' . $sectorId);
}

function bnt_onboarding_note_move(int $shipId, int $sectorId): void
{
    if ($sectorId > 0) {
        bnt_onboarding_mark_complete($shipId, 'move_sector_1', 'move:left-sol');
    }

    if ($sectorId === 0 && bnt_onboarding_has_completion($shipId, 'move_sector_1')) {
        bnt_onboarding_mark_complete($shipId, 'return_sol', 'move:0');
    }
}

function bnt_onboarding_note_port_visit(int $shipId, string $portType): void
{
    bnt_onboarding_mark_complete($shipId, 'dock_first_port', 'port:' . $portType);
}

function bnt_onboarding_note_trade(int $shipId, string $context = 'commodity'): void
{
    bnt_onboarding_mark_complete($shipId, 'trade_once', 'trade:' . $context);
}

function bnt_onboarding_note_upgrade(int $shipId, string $context = 'special-port'): void
{
    bnt_onboarding_mark_complete($shipId, 'buy_upgrade', 'upgrade:' . $context);
}
?>

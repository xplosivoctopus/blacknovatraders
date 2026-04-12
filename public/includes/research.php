<?php
// File: includes/research.php

function bnt_research_definitions(): array
{
    return array(
        'commerce_haggling_1' => array(
            'track' => 'Commerce',
            'tier' => 1,
            'title' => 'Market Haggling I',
            'description' => 'Standardized trade contracts shave 2% off commodity buy prices.',
            'effect' => '-2% commodity buy prices',
            'cost_credits' => 5000,
            'duration_seconds' => 2 * 3600,
            'prereq' => null,
        ),
        'commerce_haggling_2' => array(
            'track' => 'Commerce',
            'tier' => 2,
            'title' => 'Market Haggling II',
            'description' => 'Refined broker channels improve commodity sale prices by 3%.',
            'effect' => '+3% commodity sale prices',
            'cost_credits' => 20000,
            'duration_seconds' => 6 * 3600,
            'prereq' => 'commerce_haggling_1',
        ),
        'commerce_broker_network' => array(
            'track' => 'Commerce',
            'tier' => 3,
            'title' => 'Broker Network',
            'description' => 'Dedicated freight brokers add another 3% to both buy and sell efficiency.',
            'effect' => 'Additional +3% trade efficiency',
            'cost_credits' => 60000,
            'duration_seconds' => 18 * 3600,
            'prereq' => 'commerce_haggling_2',
        ),
        'engineering_depot_1' => array(
            'track' => 'Engineering',
            'tier' => 1,
            'title' => 'Depot Contracts I',
            'description' => 'Preferred depot pricing reduces special-port purchase costs by 5%.',
            'effect' => '-5% special-port prices',
            'cost_credits' => 8000,
            'duration_seconds' => 3 * 3600,
            'prereq' => null,
        ),
        'engineering_depot_2' => array(
            'track' => 'Engineering',
            'tier' => 2,
            'title' => 'Depot Contracts II',
            'description' => 'Expanded supply access reduces special-port costs by another 5%.',
            'effect' => 'Additional -5% special-port prices',
            'cost_credits' => 30000,
            'duration_seconds' => 8 * 3600,
            'prereq' => 'engineering_depot_1',
        ),
        'engineering_rapid_refit' => array(
            'track' => 'Engineering',
            'tier' => 3,
            'title' => 'Rapid Refit',
            'description' => 'Dockyard procedure upgrades remove the turn cost from special-port purchases.',
            'effect' => 'Special-port purchases no longer cost a turn',
            'cost_credits' => 90000,
            'duration_seconds' => 24 * 3600,
            'prereq' => 'engineering_depot_2',
        ),
        'command_planning_1' => array(
            'track' => 'Command',
            'tier' => 1,
            'title' => 'Mission Planning I',
            'description' => 'Better contract discipline increases mission payouts by 10%.',
            'effect' => '+10% mission rewards',
            'cost_credits' => 4000,
            'duration_seconds' => 90 * 60,
            'prereq' => null,
        ),
        'command_planning_2' => array(
            'track' => 'Command',
            'tier' => 2,
            'title' => 'Mission Planning II',
            'description' => 'Premium contacts increase mission payouts by another 10%.',
            'effect' => 'Additional +10% mission rewards',
            'cost_credits' => 18000,
            'duration_seconds' => 5 * 3600,
            'prereq' => 'command_planning_1',
        ),
        'command_patronage' => array(
            'track' => 'Command',
            'tier' => 3,
            'title' => 'Patronage Network',
            'description' => 'Major patrons back your operations, adding 15% more mission payout value.',
            'effect' => 'Additional +15% mission rewards',
            'cost_credits' => 50000,
            'duration_seconds' => 16 * 3600,
            'prereq' => 'command_planning_2',
        ),
    );
}

function bnt_research_ensure_tables(): void
{
    global $db;

    static $initialized = false;
    if ($initialized) {
        return;
    }

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}player_research (" .
        "ship_id int unsigned NOT NULL," .
        "research_key varchar(64) NOT NULL," .
        "started_at datetime NOT NULL," .
        "completes_at datetime NOT NULL," .
        "cost_credits int unsigned NOT NULL DEFAULT 0," .
        "PRIMARY KEY (ship_id)," .
        "KEY completes_at (completes_at)" .
        ")"
    );

    $db->Execute(
        "CREATE TABLE IF NOT EXISTS {$db->prefix}player_research_completed (" .
        "ship_id int unsigned NOT NULL," .
        "research_key varchar(64) NOT NULL," .
        "completed_at datetime NOT NULL," .
        "PRIMARY KEY (ship_id, research_key)," .
        "KEY ship_completed (ship_id, completed_at)" .
        ")"
    );

    $initialized = true;
}

function bnt_research_duration_label(int $seconds): string
{
    if ($seconds % 86400 === 0) {
        $days = (int) ($seconds / 86400);
        return $days . ' day' . ($days === 1 ? '' : 's');
    }
    if ($seconds % 3600 === 0) {
        $hours = (int) ($seconds / 3600);
        return $hours . ' hour' . ($hours === 1 ? '' : 's');
    }
    $minutes = max(1, (int) round($seconds / 60));
    return $minutes . ' minute' . ($minutes === 1 ? '' : 's');
}

function bnt_research_sync_ship(int $shipId): void
{
    global $db;

    bnt_research_ensure_tables();

    $active = $db->Execute(
        "SELECT research_key, completes_at FROM {$db->prefix}player_research WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$active || $active->EOF) {
        return;
    }

    $completesAt = strtotime((string) $active->fields['completes_at']);
    if ($completesAt === false || $completesAt > time()) {
        return;
    }

    $researchKey = (string) $active->fields['research_key'];
    $definitions = bnt_research_definitions();
    if (!isset($definitions[$researchKey])) {
        $db->Execute("DELETE FROM {$db->prefix}player_research WHERE ship_id=?", array($shipId));
        return;
    }

    $db->Execute(
        "INSERT IGNORE INTO {$db->prefix}player_research_completed (ship_id, research_key, completed_at) VALUES (?, ?, UTC_TIMESTAMP())",
        array($shipId, $researchKey)
    );
    $db->Execute("DELETE FROM {$db->prefix}player_research WHERE ship_id=?", array($shipId));
    unset($GLOBALS['bnt_research_completed_cache'][$shipId]);

    playerlog($db, $shipId, LOG_RAW, 'Research completed: ' . $definitions[$researchKey]['title'] . '.');
}

function bnt_research_get_active(int $shipId): ?array
{
    global $db;

    bnt_research_sync_ship($shipId);

    $active = $db->Execute(
        "SELECT research_key, started_at, completes_at, cost_credits FROM {$db->prefix}player_research WHERE ship_id=? LIMIT 1",
        array($shipId)
    );
    if (!$active || $active->EOF) {
        return null;
    }

    $definitions = bnt_research_definitions();
    $researchKey = (string) $active->fields['research_key'];
    $definition = $definitions[$researchKey] ?? null;
    if ($definition === null) {
        return null;
    }

    return array(
        'research_key' => $researchKey,
        'title' => $definition['title'],
        'track' => $definition['track'],
        'tier' => (int) $definition['tier'],
        'description' => $definition['description'],
        'effect' => $definition['effect'],
        'started_at' => (string) $active->fields['started_at'],
        'completes_at' => (string) $active->fields['completes_at'],
        'cost_credits' => (int) $active->fields['cost_credits'],
    );
}

function bnt_research_completed_keys(int $shipId): array
{
    global $db;

    bnt_research_sync_ship($shipId);

    if (isset($GLOBALS['bnt_research_completed_cache'][$shipId])) {
        return $GLOBALS['bnt_research_completed_cache'][$shipId];
    }

    $result = $db->Execute(
        "SELECT research_key FROM {$db->prefix}player_research_completed WHERE ship_id=?",
        array($shipId)
    );
    $keys = array();
    if ($result) {
        while (!$result->EOF) {
            $keys[(string) $result->fields['research_key']] = true;
            $result->MoveNext();
        }
    }

    $GLOBALS['bnt_research_completed_cache'][$shipId] = $keys;
    return $keys;
}

function bnt_research_has(int $shipId, string $researchKey): bool
{
    $keys = bnt_research_completed_keys($shipId);
    return isset($keys[$researchKey]);
}

function bnt_research_can_start(int $shipId, string $researchKey, string &$reason = ''): bool
{
    global $db;

    bnt_research_ensure_tables();
    bnt_research_sync_ship($shipId);

    $definitions = bnt_research_definitions();
    $definition = $definitions[$researchKey] ?? null;
    if ($definition === null) {
        $reason = 'Unknown research project.';
        return false;
    }

    if (bnt_research_has($shipId, $researchKey)) {
        $reason = 'This project is already completed.';
        return false;
    }

    if (bnt_research_get_active($shipId) !== null) {
        $reason = 'Another research project is already in progress.';
        return false;
    }

    $prereq = $definition['prereq'] ?? null;
    if ($prereq !== null && !bnt_research_has($shipId, $prereq)) {
        $reason = 'A prerequisite project is not complete yet.';
        return false;
    }

    $ship = $db->Execute("SELECT credits FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1", array($shipId));
    if (!$ship || $ship->EOF) {
        $reason = 'Pilot not found.';
        return false;
    }

    if ((int) $ship->fields['credits'] < (int) $definition['cost_credits']) {
        $reason = 'Not enough credits.';
        return false;
    }

    return true;
}

function bnt_research_start(int $shipId, string $researchKey, string &$reason = ''): bool
{
    global $db;

    if (!bnt_research_can_start($shipId, $researchKey, $reason)) {
        return false;
    }

    $definition = bnt_research_definitions()[$researchKey];
    $cost = (int) $definition['cost_credits'];
    $duration = (int) $definition['duration_seconds'];

    $db->Execute("UPDATE {$db->prefix}ships SET credits=credits-? WHERE ship_id=?", array($cost, $shipId));
    $db->Execute(
        "INSERT INTO {$db->prefix}player_research (ship_id, research_key, started_at, completes_at, cost_credits) VALUES (?, ?, UTC_TIMESTAMP(), ?, ?)",
        array($shipId, $researchKey, gmdate('Y-m-d H:i:s', time() + $duration), $cost)
    );
    unset($GLOBALS['bnt_research_completed_cache'][$shipId]);

    playerlog($db, $shipId, LOG_RAW, 'Research started: ' . $definition['title'] . '.');

    return true;
}

function bnt_research_get_all(int $shipId): array
{
    $active = bnt_research_get_active($shipId);
    $completed = bnt_research_completed_keys($shipId);
    $rows = array();

    foreach (bnt_research_definitions() as $researchKey => $definition) {
        $status = 'available';
        if (isset($completed[$researchKey])) {
            $status = 'completed';
        } elseif ($active !== null && $active['research_key'] === $researchKey) {
            $status = 'active';
        } elseif (($definition['prereq'] ?? null) !== null && !isset($completed[$definition['prereq']])) {
            $status = 'locked';
        } elseif ($active !== null) {
            $status = 'queued';
        }

        $rows[] = array(
            'research_key' => $researchKey,
            'track' => $definition['track'],
            'tier' => (int) $definition['tier'],
            'title' => $definition['title'],
            'description' => $definition['description'],
            'effect' => $definition['effect'],
            'cost_credits' => (int) $definition['cost_credits'],
            'duration_seconds' => (int) $definition['duration_seconds'],
            'duration_label' => bnt_research_duration_label((int) $definition['duration_seconds']),
            'prereq' => $definition['prereq'],
            'status' => $status,
            'active_completes_at' => ($status === 'active' && $active !== null) ? $active['completes_at'] : null,
        );
    }

    usort($rows, function (array $a, array $b): int {
        if ($a['track'] === $b['track']) {
            return $a['tier'] <=> $b['tier'];
        }
        return strcmp($a['track'], $b['track']);
    });

    return $rows;
}

function bnt_research_track_summary(int $shipId): array
{
    $rows = bnt_research_get_all($shipId);
    $summary = array();
    foreach ($rows as $row) {
        $track = $row['track'];
        if (!isset($summary[$track])) {
            $summary[$track] = array('completed' => 0, 'total' => 0);
        }
        $summary[$track]['total']++;
        if ($row['status'] === 'completed') {
            $summary[$track]['completed']++;
        }
    }
    return $summary;
}

function bnt_research_trade_buy_discount_pct(int $shipId): int
{
    $pct = 0;
    if (bnt_research_has($shipId, 'commerce_haggling_1')) {
        $pct += 2;
    }
    if (bnt_research_has($shipId, 'commerce_broker_network')) {
        $pct += 3;
    }
    return $pct;
}

function bnt_research_trade_sell_bonus_pct(int $shipId): int
{
    $pct = 0;
    if (bnt_research_has($shipId, 'commerce_haggling_2')) {
        $pct += 3;
    }
    if (bnt_research_has($shipId, 'commerce_broker_network')) {
        $pct += 3;
    }
    return $pct;
}

function bnt_research_adjust_trade_price(int $shipId, float $price, bool $playerIsBuying): float
{
    if ($playerIsBuying) {
        $discount = bnt_research_trade_buy_discount_pct($shipId);
        return round($price * (1 - ($discount / 100)), 3);
    }

    $bonus = bnt_research_trade_sell_bonus_pct($shipId);
    return round($price * (1 + ($bonus / 100)), 3);
}

function bnt_research_special_port_discount_pct(int $shipId): int
{
    $pct = 0;
    if (bnt_research_has($shipId, 'engineering_depot_1')) {
        $pct += 5;
    }
    if (bnt_research_has($shipId, 'engineering_depot_2')) {
        $pct += 5;
    }
    return $pct;
}

function bnt_research_adjust_special_port_price(int $shipId, float $price): int
{
    $discount = bnt_research_special_port_discount_pct($shipId);
    return (int) round($price * (1 - ($discount / 100)));
}

function bnt_research_special_port_turn_cost(int $shipId): int
{
    return bnt_research_has($shipId, 'engineering_rapid_refit') ? 0 : 1;
}

function bnt_research_mission_reward_bonus_pct(int $shipId): int
{
    $pct = 0;
    if (bnt_research_has($shipId, 'command_planning_1')) {
        $pct += 10;
    }
    if (bnt_research_has($shipId, 'command_planning_2')) {
        $pct += 10;
    }
    if (bnt_research_has($shipId, 'command_patronage')) {
        $pct += 15;
    }
    return $pct;
}

function bnt_research_mission_reward_credits(int $shipId, int $baseCredits): int
{
    $pct = bnt_research_mission_reward_bonus_pct($shipId);
    if ($pct <= 0) {
        return $baseCredits;
    }

    return (int) floor($baseCredits * (1 + ($pct / 100)));
}
?>

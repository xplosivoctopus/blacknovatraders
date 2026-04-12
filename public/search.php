<?php
// Blacknova Traders - A web-based massively multiplayer space combat and trading game
// Copyright (C) 2001-2012 Ron Harwood and the BNT development team
//
//  This program is free software: you can redistribute it and/or modify
//  it under the terms of the GNU Affero General Public License as
//  published by the Free Software Foundation, either version 3 of the
//  License, or (at your option) any later version.
//
//  This program is distributed in the hope that it will be useful,
//  but WITHOUT ANY WARRANTY; without even the implied warranty of
//  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
//  GNU Affero General Public License for more details.
//
//  You should have received a copy of the GNU Affero General Public License
//  along with this program.  If not, see <http://www.gnu.org/licenses/>.
//
// File: search.php

include "config/config.php";
updatecookie();

load_languages($db, $lang, array('common', 'global_includes', 'global_funcs', 'footer', 'news'), $langvars, $db_logging);

$title = 'Search';
$body_class = 'search';

if (checklogin()) {
    die();
}

$res = $db->Execute("SELECT ship_id, character_name, sector FROM {$db->prefix}ships WHERE email=? LIMIT 1", array($username));
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
$playerinfo = $res->fields;
$playerId = (int) $playerinfo['ship_id'];

$scope = trim((string) ($_GET['scope'] ?? 'all'));
if (!bnt_search_scope_allowed($scope)) {
    $scope = 'all';
}

$query = trim((string) ($_GET['q'] ?? ''));
$queryReady = bnt_search_min_query_length($scope, $query);
$results = $queryReady ? bnt_search_run($playerId, $scope, $query) : array(
    'players' => array(),
    'planets' => array(),
    'sectors' => array(),
    'messages' => array(),
);

$resultCounts = array(
    'players' => count($results['players']),
    'planets' => count($results['planets']),
    'sectors' => count($results['sectors']),
    'messages' => count($results['messages']),
);
$totalResults = array_sum($resultCounts);

include "header.php";

echo <<<HTML
<style>
.search-shell {
  width: min(1180px, calc(100% - 24px));
  margin: 16px auto 28px;
  color: #dbefff;
}
.search-hero {
  padding: 26px 28px;
  margin-bottom: 18px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: linear-gradient(135deg, rgba(4,15,30,0.98), rgba(8,26,50,0.96));
  box-shadow: 0 10px 36px rgba(0,0,0,0.42);
}
.search-eyebrow {
  color: #7edfff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.search-title {
  margin: 0 0 8px;
  font-size: 32px;
  color: #f2fbff;
}
.search-copy {
  margin: 0;
  line-height: 1.6;
  color: rgba(220, 238, 248, 0.9);
}
.search-toolbar {
  display: grid;
  gap: 14px;
  margin-top: 20px;
}
.search-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 180px 150px;
  gap: 10px;
}
.search-form input,
.search-form select {
  padding: 11px 12px;
  background: rgba(6, 20, 34, 0.95);
  border: 1px solid rgba(0, 238, 255, 0.14);
  color: #eefbff;
}
.search-button,
.search-link {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 10px 12px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: rgba(8, 29, 48, 0.96);
  color: #eaf9ff;
  text-decoration: none;
  cursor: pointer;
}
.search-nav {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
.search-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}
.search-filter {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 9px 12px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: rgba(8, 29, 48, 0.96);
  color: #eaf9ff;
  text-decoration: none;
}
.search-filter--active {
  background: #00eeff;
  color: #001620;
  border-color: rgba(0, 238, 255, 0.45);
}
.search-grid {
  display: grid;
  gap: 16px;
}
.search-panel {
  border: 1px solid rgba(0, 238, 255, 0.12);
  background: rgba(4, 14, 26, 0.82);
  padding: 18px;
}
.search-panel h2 {
  margin: 0 0 14px;
  color: #eefbff;
  font-size: 20px;
}
.search-card-list {
  display: grid;
  gap: 12px;
}
.search-card {
  border: 1px solid rgba(0, 238, 255, 0.12);
  background: rgba(5, 16, 29, 0.96);
  padding: 14px 16px;
}
.search-card__top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: flex-start;
  margin-bottom: 8px;
}
.search-card__title {
  margin: 0;
  color: #eefbff;
  font-size: 20px;
}
.search-card__meta,
.search-card__excerpt {
  color: rgba(220, 238, 248, 0.84);
  line-height: 1.55;
}
.search-card__small {
  color: #7edfff;
  font-size: 12px;
}
.search-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 12px;
}
.search-alert {
  padding: 12px 14px;
  margin: 0 0 16px;
  border-left: 3px solid;
}
.search-alert--hint {
  border-color: #00eeff;
  color: #9feeff;
  background: rgba(0,238,255,0.06);
}
.search-alert--empty {
  border-color: #f59e0b;
  color: #f8c765;
  background: rgba(245,158,11,0.07);
}
.search-summary {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin: 0 0 16px;
}
.search-summary__item {
  min-width: 120px;
  border: 1px solid rgba(0, 238, 255, 0.1);
  background: rgba(5, 16, 29, 0.96);
  padding: 12px 14px;
}
.search-summary__label {
  display: block;
  margin-bottom: 5px;
  color: rgba(122, 176, 204, 0.92);
  font-size: 10px;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}
.search-summary__value {
  display: block;
  font-size: 22px;
  color: #eefbff;
  font-family: var(--font-hud, monospace);
}
@media (max-width: 900px) {
  .search-form {
    grid-template-columns: 1fr;
  }
}
</style>
HTML;

echo "<div class='search-shell'>";
echo "<section class='search-hero'>";
echo "<div class='search-eyebrow'>Intelligence Network</div>";
echo "<h1 class='search-title'>Search &amp; Filter</h1>";
echo "<p class='search-copy'>Search pilots, planets, sectors, and your inbox from one place. Use a broad sweep or lock the scanner to a single category when you know what you are hunting for.</p>";
echo "<div class='search-toolbar'>";
echo "  <div class='search-nav'>";
echo "    <a class='search-link' href='main.php'>&lt; Dashboard</a>";
echo "    <a class='search-link' href='readmail.php'>Threaded Inbox</a>";
echo "  </div>";
echo "  <form class='search-form' method='get' action='search.php'>";
echo "    <input type='text' name='q' value='" . htmlspecialchars($query, ENT_QUOTES, 'UTF-8') . "' placeholder='Search players, planets, sectors, or message threads'>";
echo "    <select name='scope'>";
$scopeOptions = array(
    'all' => 'Everything',
    'players' => 'Players',
    'planets' => 'Planets',
    'sectors' => 'Sectors',
    'messages' => 'Messages',
);
foreach ($scopeOptions as $scopeValue => $scopeLabel) {
    $selected = ($scope === $scopeValue) ? " selected" : "";
    echo "<option value='" . htmlspecialchars($scopeValue, ENT_QUOTES, 'UTF-8') . "'{$selected}>" . htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') . "</option>";
}
echo "    </select>";
echo "    <button class='search-button' type='submit'>Run Search</button>";
echo "  </form>";
echo "  <div class='search-filters'>";
foreach ($scopeOptions as $scopeValue => $scopeLabel) {
    $filterClass = ($scope === $scopeValue) ? 'search-filter search-filter--active' : 'search-filter';
    echo "<a class='{$filterClass}' href='search.php?scope=" . urlencode($scopeValue) . "&amp;q=" . urlencode($query) . "'>" . htmlspecialchars($scopeLabel, ENT_QUOTES, 'UTF-8') . "</a>";
}
echo "  </div>";
echo "</div>";
echo "</section>";

if ($query === '') {
    echo "<div class='search-alert search-alert--hint'>Start with a pilot name, ship name, planet name, sector number, beacon, or message keyword.</div>";
} elseif (!$queryReady) {
    echo "<div class='search-alert search-alert--hint'>Use at least 2 characters for text searches. Sector lookups can use a single numeric ID.</div>";
} else {
    echo "<div class='search-summary'>";
    echo "  <div class='search-summary__item'><span class='search-summary__label'>Total Results</span><span class='search-summary__value'>" . NUMBER($totalResults) . "</span></div>";
    echo "  <div class='search-summary__item'><span class='search-summary__label'>Players</span><span class='search-summary__value'>" . NUMBER($resultCounts['players']) . "</span></div>";
    echo "  <div class='search-summary__item'><span class='search-summary__label'>Planets</span><span class='search-summary__value'>" . NUMBER($resultCounts['planets']) . "</span></div>";
    echo "  <div class='search-summary__item'><span class='search-summary__label'>Sectors</span><span class='search-summary__value'>" . NUMBER($resultCounts['sectors']) . "</span></div>";
    echo "  <div class='search-summary__item'><span class='search-summary__label'>Messages</span><span class='search-summary__value'>" . NUMBER($resultCounts['messages']) . "</span></div>";
    echo "</div>";

    if ($totalResults === 0) {
        echo "<div class='search-alert search-alert--empty'>No matches found for <strong>" . htmlspecialchars($query, ENT_QUOTES, 'UTF-8') . "</strong>.</div>";
    }
}

echo "<div class='search-grid'>";

if (($scope === 'all' || $scope === 'players') && !empty($results['players'])) {
    echo "<section class='search-panel'>";
    echo "<h2>Players</h2>";
    echo "<div class='search-card-list'>";
    foreach ($results['players'] as $row) {
        echo "<article class='search-card'>";
        echo "  <div class='search-card__top'>";
        echo "    <div>";
        echo "      <h3 class='search-card__title'>" . htmlspecialchars((string) $row['character_name'], ENT_QUOTES, 'UTF-8') . "</h3>";
        echo "      <div class='search-card__small'>Ship: " . htmlspecialchars((string) $row['ship_name'], ENT_QUOTES, 'UTF-8') . "</div>";
        echo "    </div>";
        echo "    <div class='search-card__small'>Score " . NUMBER($row['score']) . "</div>";
        echo "  </div>";
        echo "  <div class='search-card__meta'>Sector " . NUMBER($row['sector']) . " | Last login " . htmlspecialchars((string) $row['last_login'], ENT_QUOTES, 'UTF-8') . "</div>";
        echo "  <div class='search-card__actions'>";
        echo "    <a class='search-link' href='profile.php?ship_id=" . (int) $row['ship_id'] . "'>Open Profile</a>";
        echo "    <a class='search-link' href='mailto2.php?to=" . rawurlencode((string) $row['character_name']) . "'>Send Message</a>";
        echo "  </div>";
        echo "</article>";
    }
    echo "</div>";
    echo "</section>";
}

if (($scope === 'all' || $scope === 'planets') && !empty($results['planets'])) {
    echo "<section class='search-panel'>";
    echo "<h2>Planets</h2>";
    echo "<div class='search-card-list'>";
    foreach ($results['planets'] as $row) {
        $planetName = trim((string) ($row['name'] ?? ''));
        if ($planetName === '') {
            $planetName = 'Unnamed Planet';
        }
        $ownerName = trim((string) ($row['owner_name'] ?? ''));
        if ($ownerName === '') {
            $ownerName = ((int) $row['owner'] > 0) ? 'Unknown Owner' : 'Unclaimed';
        }
        echo "<article class='search-card'>";
        echo "  <div class='search-card__top'>";
        echo "    <div>";
        echo "      <h3 class='search-card__title'>" . htmlspecialchars($planetName, ENT_QUOTES, 'UTF-8') . "</h3>";
        echo "      <div class='search-card__small'>Planet ID " . NUMBER($row['planet_id']) . "</div>";
        echo "    </div>";
        echo "    <div class='search-card__small'>Sector " . NUMBER($row['sector_id']) . "</div>";
        echo "  </div>";
        echo "  <div class='search-card__meta'>Owner: " . htmlspecialchars($ownerName, ENT_QUOTES, 'UTF-8') . "</div>";
        echo "  <div class='search-card__actions'>";
        echo "    <a class='search-link' href='planet.php?planet_id=" . (int) $row['planet_id'] . "'>Open Planet</a>";
        echo "    <a class='search-link' href='lrscan.php?sector=" . (int) $row['sector_id'] . "'>Scan Sector</a>";
        echo "  </div>";
        echo "</article>";
    }
    echo "</div>";
    echo "</section>";
}

if (($scope === 'all' || $scope === 'sectors') && !empty($results['sectors'])) {
    echo "<section class='search-panel'>";
    echo "<h2>Sectors</h2>";
    echo "<div class='search-card-list'>";
    foreach ($results['sectors'] as $row) {
        $sectorName = trim((string) ($row['sector_name'] ?? ''));
        if ($sectorName === '') {
            $sectorName = 'Sector ' . NUMBER($row['sector_id']);
        }
        $beacon = trim((string) ($row['beacon'] ?? ''));
        if ($beacon === '') {
            $beacon = 'No beacon registered';
        }
        echo "<article class='search-card'>";
        echo "  <div class='search-card__top'>";
        echo "    <div>";
        echo "      <h3 class='search-card__title'>" . htmlspecialchars($sectorName, ENT_QUOTES, 'UTF-8') . "</h3>";
        echo "      <div class='search-card__small'>Sector " . NUMBER($row['sector_id']) . "</div>";
        echo "    </div>";
        echo "    <div class='search-card__small'>Port " . htmlspecialchars((string) $row['port_type'], ENT_QUOTES, 'UTF-8') . "</div>";
        echo "  </div>";
        echo "  <div class='search-card__meta'>Beacon: " . htmlspecialchars($beacon, ENT_QUOTES, 'UTF-8') . " | Ships: " . NUMBER($row['ship_count']) . " | Planets: " . NUMBER($row['planet_count']) . "</div>";
        echo "  <div class='search-card__actions'>";
        echo "    <a class='search-link' href='lrscan.php?sector=" . (int) $row['sector_id'] . "'>Scan Sector</a>";
        echo "    <a class='search-link' href='move.php?sector=" . (int) $row['sector_id'] . "'>Plot Move</a>";
        echo "  </div>";
        echo "</article>";
    }
    echo "</div>";
    echo "</section>";
}

if (($scope === 'all' || $scope === 'messages') && !empty($results['messages'])) {
    echo "<section class='search-panel'>";
    echo "<h2>Messages</h2>";
    echo "<div class='search-card-list'>";
    foreach ($results['messages'] as $row) {
        $latest = $row['latest'] ?? array();
        $subject = trim((string) ($latest['subject'] ?? ''));
        if ($subject === '') {
            $subject = 'No Subject';
        }
        $excerpt = trim((string) ($latest['message'] ?? ''));
        if (mb_strlen($excerpt, 'UTF-8') > 180) {
            $excerpt = mb_substr($excerpt, 0, 177, 'UTF-8') . '...';
        }
        echo "<article class='search-card'>";
        echo "  <div class='search-card__top'>";
        echo "    <div>";
        echo "      <h3 class='search-card__title'>" . htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') . "</h3>";
        echo "      <div class='search-card__small'>From " . htmlspecialchars((string) ($latest['character_name'] ?? 'Unknown Sender'), ENT_QUOTES, 'UTF-8') . "</div>";
        echo "    </div>";
        echo "    <div class='search-card__small'>" . NUMBER($row['message_count']) . " msgs" . ((int) $row['unread_count'] > 0 ? " | " . NUMBER($row['unread_count']) . " unread" : "") . "</div>";
        echo "  </div>";
        echo "  <div class='search-card__excerpt'>" . nl2br(htmlspecialchars($excerpt, ENT_QUOTES, 'UTF-8')) . "</div>";
        echo "  <div class='search-card__actions'>";
        echo "    <a class='search-link' href='readmail.php?thread=" . rawurlencode((string) $row['thread_key']) . "'>Open Thread</a>";
        echo "    <a class='search-link' href='readmail.php?filter=unread&amp;q=" . urlencode($query) . "'>View In Inbox</a>";
        echo "  </div>";
        echo "</article>";
    }
    echo "</div>";
    echo "</section>";
}

echo "</div>";
echo "<div style='margin-top:18px; display:flex; gap:10px; flex-wrap:wrap;'><a class='search-link' href='main.php'>&lt; Dashboard</a><a class='search-link' href='readmail.php'>Threaded Inbox</a></div>";
echo "</div>";

include "footer.php";
?>

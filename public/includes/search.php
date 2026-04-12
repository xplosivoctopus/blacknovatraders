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
// File: includes/search.php

function bnt_search_scope_allowed(string $scope): bool
{
    static $allowed = array('all', 'players', 'planets', 'sectors', 'messages');
    return in_array($scope, $allowed, true);
}

function bnt_search_min_query_length(string $scope, string $query): bool
{
    if ($query === '') {
        return false;
    }

    if ($scope === 'sectors' && ctype_digit($query)) {
        return true;
    }

    return mb_strlen($query, 'UTF-8') >= 2;
}

function bnt_search_players(string $query, int $limit = 15): array
{
    global $db;

    $like = '%' . $query . '%';
    $result = $db->SelectLimit(
        "SELECT ship_id, character_name, ship_name, team, score, sector, last_login
           FROM {$db->prefix}ships
          WHERE ship_destroyed='N'
            AND email NOT LIKE '%@xenobe'
            AND (character_name LIKE ? OR ship_name LIKE ?)
          ORDER BY score DESC, character_name ASC",
        max(1, $limit),
        -1,
        array($like, $like)
    );

    if (!$result) {
        return array();
    }

    $matches = array();
    while (!$result->EOF) {
        $matches[] = $result->fields;
        $result->MoveNext();
    }

    return $matches;
}

function bnt_search_planets(string $query, int $limit = 15): array
{
    global $db;

    $params = array();
    $clauses = array();

    if (ctype_digit($query)) {
        $clauses[] = "(p.planet_id=? OR p.sector_id=?)";
        $params[] = (int) $query;
        $params[] = (int) $query;
    }

    $clauses[] = "p.name LIKE ?";
    $params[] = '%' . $query . '%';

    $sql = "SELECT p.planet_id, p.name, p.sector_id, p.owner, p.corp, s.character_name AS owner_name
              FROM {$db->prefix}planets p
         LEFT JOIN {$db->prefix}ships s ON s.ship_id = p.owner
             WHERE " . implode(' OR ', $clauses) . "
          ORDER BY p.sector_id ASC, p.planet_id ASC";

    $result = $db->SelectLimit($sql, max(1, $limit), -1, $params);
    if (!$result) {
        return array();
    }

    $matches = array();
    while (!$result->EOF) {
        $matches[] = $result->fields;
        $result->MoveNext();
    }

    return $matches;
}

function bnt_search_sectors(string $query, int $limit = 15): array
{
    global $db;

    $params = array();
    $clauses = array();

    if (ctype_digit($query)) {
        $clauses[] = "u.sector_id=?";
        $params[] = (int) $query;
    }

    $clauses[] = "u.sector_name LIKE ?";
    $params[] = '%' . $query . '%';
    $clauses[] = "u.beacon LIKE ?";
    $params[] = '%' . $query . '%';

    $sql = "SELECT u.sector_id, u.sector_name, u.zone_id, u.port_type, u.beacon,
                   (SELECT COUNT(*) FROM {$db->prefix}planets p WHERE p.sector_id=u.sector_id) AS planet_count,
                   (SELECT COUNT(*) FROM {$db->prefix}ships s WHERE s.sector=u.sector_id AND s.ship_destroyed='N' AND s.on_planet='N') AS ship_count
              FROM {$db->prefix}universe u
             WHERE " . implode(' OR ', $clauses) . "
          ORDER BY u.sector_id ASC";

    $result = $db->SelectLimit($sql, max(1, $limit), -1, $params);
    if (!$result) {
        return array();
    }

    $matches = array();
    while (!$result->EOF) {
        $matches[] = $result->fields;
        $result->MoveNext();
    }

    return $matches;
}

function bnt_search_message_threads(int $recipientId, string $query, int $limit = 15): array
{
    global $db;

    bnt_ensure_messages_schema();

    $like = '%' . $query . '%';
    $sql = "SELECT m.thread_key,
                   MAX(m.last_reply_at) AS last_reply_at,
                   MAX(m.sent) AS last_sent,
                   MAX(m.ID) AS latest_id,
                   SUM(CASE WHEN m.notified='N' THEN 1 ELSE 0 END) AS unread_count,
                   COUNT(*) AS message_count
              FROM {$db->prefix}messages m
             WHERE m.recp_id=?
               AND (m.subject LIKE ? OR m.message LIKE ?)
          GROUP BY m.thread_key
          ORDER BY MAX(m.last_reply_at) DESC, MAX(m.ID) DESC";

    $result = $db->SelectLimit($sql, max(1, $limit), -1, array($recipientId, $like, $like));
    if (!$result) {
        return array();
    }

    $matches = array();
    while (!$result->EOF) {
        $thread = $result->fields;
        $latest = $db->Execute(
            "SELECT m.*, s.character_name, s.ship_name
               FROM {$db->prefix}messages m
          LEFT JOIN {$db->prefix}ships s ON s.ship_id = m.sender_id
              WHERE m.ID=? LIMIT 1",
            array((int) $thread['latest_id'])
        );
        $thread['latest'] = ($latest && !$latest->EOF) ? $latest->fields : array();
        $matches[] = $thread;
        $result->MoveNext();
    }

    return $matches;
}

function bnt_search_run(int $recipientId, string $scope, string $query): array
{
    $query = trim($query);
    if (!bnt_search_scope_allowed($scope) || !bnt_search_min_query_length($scope, $query)) {
        return array(
            'players' => array(),
            'planets' => array(),
            'sectors' => array(),
            'messages' => array(),
        );
    }

    $results = array(
        'players' => array(),
        'planets' => array(),
        'sectors' => array(),
        'messages' => array(),
    );

    if ($scope === 'all' || $scope === 'players') {
        $results['players'] = bnt_search_players($query);
    }
    if ($scope === 'all' || $scope === 'planets') {
        $results['planets'] = bnt_search_planets($query);
    }
    if ($scope === 'all' || $scope === 'sectors') {
        $results['sectors'] = bnt_search_sectors($query);
    }
    if ($scope === 'all' || $scope === 'messages') {
        $results['messages'] = bnt_search_message_threads($recipientId, $query);
    }

    return $results;
}

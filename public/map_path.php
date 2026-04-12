<?php
// Blacknova Traders
// File: map_path.php — AJAX BFS pathfinder for galaxy map

include "config/config.php";
updatecookie();

// Auth check without calling checklogin() (which emits HTML).
// $username and $_SESSION['logged_in'] are set by global_cleanups.php.
// The ob_start() buffer from global_cleanups is still active; discard it
// before writing the JSON response so the Content-Type header can be sent.
ob_end_clean();

if (empty($username) || empty($_SESSION['logged_in'])) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Unauthorized', 'path' => null, 'hops' => -1]);
    exit;
}

// Validate GET parameters
$from = (isset($_GET['from']) && ctype_digit((string)$_GET['from'])) ? (int)$_GET['from'] : 0;
$to   = (isset($_GET['to'])   && ctype_digit((string)$_GET['to']))   ? (int)$_GET['to']   : 0;

header('Content-Type: application/json; charset=utf-8');

if ($from <= 0 || $to <= 0) {
    echo json_encode(['path' => null, 'hops' => -1]);
    exit;
}

if ($from === $to) {
    echo json_encode(['path' => [$from], 'hops' => 0]);
    exit;
}

// Load ALL links in one query, build adjacency list
$adj = [];
$res = $db->Execute("SELECT link_start, link_dest FROM {$db->prefix}links");
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
while (!$res->EOF) {
    $s = (int)$res->fields['link_start'];
    $d = (int)$res->fields['link_dest'];
    $adj[$s][] = $d;
    $res->MoveNext();
}

// BFS — find shortest path from $from to $to
$visited = [$from => true];
$queue   = [[$from]];   // each element is the full path so far

while (!empty($queue)) {
    $path = array_shift($queue);
    $cur  = end($path);

    foreach (($adj[$cur] ?? []) as $next) {
        if (isset($visited[$next])) {
            continue;
        }
        $newPath   = $path;
        $newPath[] = $next;

        if ($next === $to) {
            echo json_encode(['path' => $newPath, 'hops' => count($newPath) - 1]);
            exit;
        }

        $visited[$next] = true;
        $queue[]        = $newPath;
    }
}

// No path found
echo json_encode(['path' => null, 'hops' => -1]);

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
// File: navcomp.php

include "config/config.php";
updatecookie ();

// New database driven language entries
load_languages($db, $lang, array('navcomp', 'common', 'global_includes', 'global_funcs', 'footer'), $langvars, $db_logging);

$title = $l_nav_title;
include "header.php";

if (checklogin () )
{
    die ();
}

bigtitle ();

echo <<<HTML
<style>
.bnt-navcomp-shell {
  width: min(1040px, calc(100% - 24px));
  margin: 0 auto 18px;
}
.bnt-navcomp-card {
  border: 1px solid rgba(102, 210, 255, 0.22);
  background: linear-gradient(180deg, rgba(7, 18, 34, 0.98), rgba(10, 25, 46, 0.96));
  box-shadow: 0 14px 34px rgba(0, 0, 0, 0.32);
  padding: 22px 24px 20px;
  text-align: center;
}
.bnt-navcomp-card__eyebrow {
  color: #80ddff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.bnt-navcomp-card__title {
  margin: 0 0 10px;
  color: #f2fbff;
  font-size: 30px;
}
.bnt-navcomp-card__copy {
  margin: 0 auto 16px;
  max-width: 760px;
  color: rgba(217, 237, 247, 0.9);
  line-height: 1.65;
}
.bnt-navcomp-card__meta {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin: 0 auto 18px;
  max-width: 760px;
}
.bnt-navcomp-card__tile {
  padding: 14px 15px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  background: rgba(255, 255, 255, 0.04);
}
.bnt-navcomp-card__tile-label {
  display: block;
  color: rgba(153, 213, 240, 0.85);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  margin-bottom: 6px;
}
.bnt-navcomp-card__tile-value {
  display: block;
  color: #ffffff;
  font-size: 18px;
  font-weight: bold;
}
.bnt-navcomp-form {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14px;
}
.bnt-navcomp-input {
  width: min(100%, 240px);
  padding: 10px 12px;
  border: 1px solid rgba(126, 203, 255, 0.26);
  background: rgba(4, 11, 21, 0.9);
  color: #f6fdff;
  text-align: center;
}
.bnt-navcomp-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: center;
  margin-top: 4px;
}
.bnt-navcomp-button {
  appearance: none;
  display: inline-block;
  padding: 10px 14px;
  border: 1px solid rgba(113, 201, 255, 0.28);
  background: rgba(11, 37, 63, 0.94);
  color: #effbff;
  text-decoration: none;
  font-size: 13px;
  letter-spacing: 0.04em;
  cursor: pointer;
}
.bnt-navcomp-button:hover {
  background: rgba(28, 72, 114, 0.98);
}
.bnt-navcomp-button--primary {
  border-color: rgba(120, 255, 160, 0.35);
  background: linear-gradient(180deg, rgba(22, 106, 49, 0.96), rgba(14, 71, 33, 0.98));
  color: #f5fff7;
}
.bnt-navcomp-result {
  margin-top: 18px;
  padding: 18px 20px;
  border: 1px solid rgba(102, 210, 255, 0.16);
  background: rgba(7, 18, 32, 0.92);
}
.bnt-navcomp-path {
  margin: 0 0 10px;
  color: #f4fbff;
  font-family: 'Orbitron', monospace;
  font-size: 20px;
  letter-spacing: 0.06em;
}
.bnt-navcomp-note {
  margin: 0;
  color: rgba(210, 232, 242, 0.88);
  line-height: 1.6;
}
.bnt-navcomp-error {
  color: #ffd7d7;
}
@media (max-width: 860px) {
  .bnt-navcomp-card__meta {
    grid-template-columns: 1fr;
  }
}
</style>
HTML;

if (!$allow_navcomp)
{
    echo "<section class='bnt-navcomp-shell'><div class='bnt-navcomp-card'>";
    echo "<div class='bnt-navcomp-card__eyebrow'>Navigation Computer</div>";
    echo "<h2 class='bnt-navcomp-card__title'>Navigation Offline</h2>";
    echo "<p class='bnt-navcomp-card__copy'>" . htmlspecialchars($l_nav_nocomp, ENT_QUOTES, 'UTF-8') . "</p>";
    echo "<div class='bnt-navcomp-actions'><a class='bnt-navcomp-button bnt-navcomp-button--primary' href='main.php'>&lt; Dashboard</a></div>";
    echo "</div></section>";
    TEXT_GOTOMAIN();
    include "footer.php";
    die ();
}

if (isset($_REQUEST['state']) && $_REQUEST['state'] !== '' && ctype_digit((string) $_REQUEST['state']))
{
    $state = (int) $_REQUEST['state'];
}
else
{
    $state = 0;
}

unset ($stop_sector);

$result = $db->Execute ("SELECT * FROM {$db->prefix}ships WHERE email='$username'");
db_op_result ($db, $result, __LINE__, __FILE__, $db_logging);
$playerinfo = $result->fields;

$current_sector = $playerinfo['sector'];
$computer_tech  = $playerinfo['computer'];

$result2 = $db->Execute ("SELECT * FROM {$db->prefix}universe WHERE sector_id='$current_sector'");
db_op_result ($db, $result2, __LINE__, __FILE__, $db_logging);
$sectorinfo = $result2->fields;

// Gets the stop_sector POST Variable.
// Validats the post variable as a number.
// Typecast variable into an integer.

if (isset($_POST['stop_sector']))
{
    $stop_sector = $_POST['stop_sector'];
    if (!is_numeric($stop_sector))
    {
        adminlog($db, 902, "{$playerinfo['ship_id']}|Tried to insert a hardcoded NavComp Info, to show planets|{$stop_sector}.");
        echo "<section class='bnt-navcomp-shell'><div class='bnt-navcomp-card'>";
        echo "<div class='bnt-navcomp-card__eyebrow'>Navigation Computer</div>";
        echo "<h2 class='bnt-navcomp-card__title'>Invalid Destination</h2>";
        echo "<p class='bnt-navcomp-card__copy bnt-navcomp-error'>Detected invalid navigation target. Enter a sector number only.</p>";
        echo "<div class='bnt-navcomp-actions'>";
        echo "<a class='bnt-navcomp-button bnt-navcomp-button--primary' href='navcomp.php'>Try Again</a>";
        echo "<a class='bnt-navcomp-button' href='main.php'>&lt; Dashboard</a>";
        echo "</div></div></section>";
        TEXT_GOTOMAIN();
        include "footer.php";
        die();
    }

    $stop_sector = (int)$stop_sector;
}
else
{
    $stop_sector = '';
}

echo "<section class='bnt-navcomp-shell'>\n";
echo "<div class='bnt-navcomp-card'>\n";
echo "<div class='bnt-navcomp-card__eyebrow'>Navigation Computer</div>\n";
echo "<h2 class='bnt-navcomp-card__title'>Plan A Safe Warp Route</h2>\n";
echo "<p class='bnt-navcomp-card__copy'>Use your ship computer to find the shortest known warp path from your current sector to a target destination. Better computer systems can search deeper into the network.</p>\n";
echo "<div class='bnt-navcomp-card__meta'>\n";
echo "  <div class='bnt-navcomp-card__tile'><span class='bnt-navcomp-card__tile-label'>Current Sector</span><span class='bnt-navcomp-card__tile-value'>" . NUMBER((int) $current_sector) . "</span></div>\n";
echo "  <div class='bnt-navcomp-card__tile'><span class='bnt-navcomp-card__tile-label'>Computer Level</span><span class='bnt-navcomp-card__tile-value'>" . NUMBER((int) $computer_tech) . "</span></div>\n";
echo "  <div class='bnt-navcomp-card__tile'><span class='bnt-navcomp-card__tile-label'>Search Capacity</span><span class='bnt-navcomp-card__tile-value'>Up to " . NUMBER((int) max(2, min(6, (int) floor($computer_tech / 5) + 2))) . " hops</span></div>\n";
echo "</div>\n";

if ($state == 0)
{
    echo "<form class='bnt-navcomp-form' action='navcomp.php' method='post'>\n";
    echo "<label class='bnt-navcomp-card__copy' for='bnt-nav-stop-sector'>" . htmlspecialchars($l_nav_query, ENT_QUOTES, 'UTF-8') . "</label>\n";
    echo "<input class='bnt-navcomp-input' id='bnt-nav-stop-sector' name='stop_sector' type='text' inputmode='numeric' pattern='[0-9]*' maxlength='10' placeholder='Enter sector number'>\n";
    echo "<input name='state' value='1' type='hidden'>\n";
    echo "<div class='bnt-navcomp-actions'>\n";
    echo "  <input class='bnt-navcomp-button bnt-navcomp-button--primary' type='submit' value='" . htmlspecialchars($l_submit, ENT_QUOTES, 'UTF-8') . "'>\n";
    echo "  <a class='bnt-navcomp-button' href='main.php'>&lt; Dashboard</a>\n";
    echo "</div>\n";
    echo "</form>\n";
}
elseif ($state == 1)
{
    if ($computer_tech < 5)
    {
        $max_search_depth = 2;
    }
    elseif ($computer_tech < 10)
    {
        $max_search_depth = 3;
    }
    elseif ($computer_tech < 15)
    {
        $max_search_depth = 4;
    }
    elseif ($computer_tech < 20)
    {
        $max_search_depth = 5;
    }
    else
    {
        $max_search_depth = 6;
    }

    for ($search_depth = 1; $search_depth <= $max_search_depth; $search_depth++)
    {
        $search_query = "SELECT    distinct    a1.link_start    ,a1.link_dest ";
        for ($i = 2; $i<=$search_depth;$i++)
        {
            $search_query = $search_query . "    ,a". $i . ".link_dest ";
        }

        $search_query = $search_query . "FROM     {$db->prefix}links AS a1 ";

        for ($i = 2; $i<=$search_depth;$i++)
        {
            $search_query = $search_query . "    ,{$db->prefix}links AS a". $i . " ";
        }

        $search_query = $search_query . "WHERE         a1.link_start = $current_sector ";

        for ($i = 2; $i<=$search_depth; $i++)
        {
            $k = $i-1;
            $search_query = $search_query . "    AND a" . $k . ".link_dest = a" . $i . ".link_start ";
        }

        $search_query = $search_query . "    AND a" . $search_depth . ".link_dest = $stop_sector ";
        $search_query = $search_query . "    AND a1.link_dest != a1.link_start ";

        for ($i=2; $i<=$search_depth;$i++)
        {
            $search_query = $search_query . "    AND a" . $i . ".link_dest not in (a1.link_dest, a1.link_start ";

            for ($j=2; $j<$i;$j++)
            {
                $search_query = $search_query . ",a".$j.".link_dest ";
            }
            $search_query = $search_query . ")";
        }

        $search_query = $search_query . "ORDER BY a1.link_start, a1.link_dest ";
        for ($i=2;$i<=$search_depth;$i++)
        {
            $search_query = $search_query . ", a" . $i . ".link_dest";
        }

        $search_query = $search_query . " LIMIT 1";
        //echo "$search_query\n\n";
        $ADODB_FETCH_MODE = ADODB_FETCH_NUM;
        $search_result = $db->Execute ($search_query) or die ("Invalid Query");
        db_op_result ($db, $search_result, __LINE__, __FILE__, $db_logging);
        $found = $search_result->RecordCount();
        if ($found > 0)
        {
            break;
        }
    }

    if ($found > 0)
    {
        $links = $search_result->fields;
        $pathText = (string) $links[0];
        for ($i=1; $i<$search_depth+1; $i++)
        {
            $pathText .= " &raquo; " . $links[$i];
        }
        $ADODB_FETCH_MODE = ADODB_FETCH_ASSOC;
        echo "<div class='bnt-navcomp-result'>\n";
        echo "  <div class='bnt-navcomp-card__eyebrow'>" . htmlspecialchars($l_nav_pathfnd, ENT_QUOTES, 'UTF-8') . "</div>\n";
        echo "  <div class='bnt-navcomp-path'>{$pathText}</div>\n";
        echo "  <p class='bnt-navcomp-note'>" . htmlspecialchars($l_nav_answ1 . ' ' . $search_depth . ' ' . $l_nav_answ2, ENT_QUOTES, 'UTF-8') . "</p>\n";
        echo "</div>\n";
    }
    else
    {
        echo "<div class='bnt-navcomp-result'>\n";
        echo "  <div class='bnt-navcomp-card__eyebrow'>No Route Found</div>\n";
        echo "  <p class='bnt-navcomp-note bnt-navcomp-error'>" . htmlspecialchars($l_nav_proper, ENT_QUOTES, 'UTF-8') . "</p>\n";
        echo "</div>\n";
    }

    echo "<div class='bnt-navcomp-actions'>\n";
    echo "  <a class='bnt-navcomp-button bnt-navcomp-button--primary' href='navcomp.php'>Plot Another Route</a>\n";
    echo "  <a class='bnt-navcomp-button' href='main.php'>&lt; Dashboard</a>\n";
    echo "</div>\n";
}

echo "</div>\n";
echo "</section>\n";

$ADODB_FETCH_MODE = ADODB_FETCH_ASSOC;
TEXT_GOTOMAIN();
include "footer.php";
?>

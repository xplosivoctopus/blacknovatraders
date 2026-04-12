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
// File: rsmove.php

include "config/config.php";
updatecookie();

// New database driven language entries
load_languages($db, $lang, array('rsmove', 'common', 'global_funcs', 'global_includes', 'combat', 'footer', 'news'), $langvars, $db_logging);

$title = $l_rs_title;
include "header.php";

if (checklogin())
{
    die();
}

$res = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE email='$username'");
db_op_result ($db, $res, __LINE__, __FILE__, $db_logging);
$playerinfo = $res->fields;

bigtitle();

$destination = null;
if (isset($_REQUEST['destination']) && $_REQUEST['destination'] !== '') {
    $destination = (int) round(abs((float) $_REQUEST['destination']));
}

$engage = 0;
if (isset($_REQUEST['engage']) && $_REQUEST['engage'] !== '') {
    $engage = (int) $_REQUEST['engage'];
}

echo <<<HTML
<style>
.bnt-rs-card {
  width: min(980px, calc(100% - 24px));
  margin: 0 auto 18px;
  padding: 22px 24px 20px;
  border: 1px solid rgba(102, 210, 255, 0.2);
  background: linear-gradient(180deg, rgba(7, 18, 34, 0.98), rgba(10, 25, 46, 0.96));
  box-shadow: 0 14px 34px rgba(0, 0, 0, 0.32);
  text-align: center;
}
.bnt-rs-card__eyebrow {
  color: #80ddff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.bnt-rs-card__title {
  margin: 0 0 8px;
  color: #f2fbff;
  font-size: 30px;
}
.bnt-rs-card__copy {
  margin: 0 auto 16px;
  max-width: 760px;
  color: rgba(217, 237, 247, 0.9);
  line-height: 1.65;
}
.bnt-rs-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  justify-content: center;
  margin-top: 16px;
}
.bnt-rs-button {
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
.bnt-rs-button:hover {
  background: rgba(28, 72, 114, 0.98);
}
.bnt-rs-button--primary {
  border-color: rgba(120, 255, 160, 0.35);
  background: linear-gradient(180deg, rgba(22, 106, 49, 0.96), rgba(14, 71, 33, 0.98));
  color: #f5fff7;
}
.bnt-rs-input {
  width: min(100%, 220px);
  padding: 10px 12px;
  border: 1px solid rgba(126, 203, 255, 0.26);
  background: rgba(4, 11, 21, 0.9);
  color: #f6fdff;
  text-align: center;
}
</style>
HTML;

$deg = pi() / 180;

if ($destination !== null)
{
    $result2 = $db->Execute("SELECT angle1,angle2,distance FROM {$db->prefix}universe WHERE sector_id=$playerinfo[sector]");
    db_op_result ($db, $result2, __LINE__, __FILE__, $db_logging);
    $start = $result2->fields;
    $result3 = $db->Execute("SELECT angle1,angle2,distance FROM {$db->prefix}universe WHERE sector_id=$destination");
    db_op_result ($db, $result3, __LINE__, __FILE__, $db_logging);
    $finish = $result3->fields;
    $sa1 = $start['angle1'] * $deg;
    $sa2 = $start['angle2'] * $deg;
    $fa1 = $finish['angle1'] * $deg;
    $fa2 = $finish['angle2'] * $deg;
    $x = ($start['distance'] * sin($sa1) * cos($sa2)) - ($finish['distance'] * sin($fa1) * cos($fa2));
    $y = ($start['distance'] * sin($sa1) * sin($sa2)) - ($finish['distance'] * sin($fa1) * sin($fa2));
    $z = ($start['distance'] * cos($sa1)) - ($finish['distance'] * cos($fa1));
    $distance = round(sqrt(pow ($x, 2) + pow ($y, 2) + pow ($z, 2)));
    $shipspeed = pow($level_factor, $playerinfo['engines']);
    $triptime = round($distance / $shipspeed);

    if ($triptime == 0 && $destination != $playerinfo['sector'])
    {
        $triptime = 1;
    }

    if ($destination == $playerinfo['sector'])
    {
        $triptime = 0;
        $energyscooped = 0;
    }

    // Federation bounty travel penalty: +1 turn per 100,000 credits of bounty
    if ($triptime > 0)
    {
        $bounty_res = $db->Execute("SELECT SUM(amount) as total_bounty FROM {$db->prefix}bounty WHERE placed_by = 0 AND bounty_on = " . (int)$playerinfo['ship_id']);
        if ($bounty_res && !$bounty_res->EOF && $bounty_res->fields['total_bounty'] > 0)
        {
            $triptime += (int)floor($bounty_res->fields['total_bounty'] / 100000);
        }
    }
}

if ($destination === null)
{
    $intro = str_replace("[sector]", $playerinfo['sector'], $l_rs_insector);
    $intro = str_replace("[sector_max]", $sector_max - 1, $intro);
    echo "<section class='bnt-rs-card'>";
    echo "<div class='bnt-rs-card__eyebrow'>Realspace Navigation</div>";
    echo "<h2 class='bnt-rs-card__title'>Plot A Direct Course</h2>";
    echo "<p class='bnt-rs-card__copy'>{$intro}</p>";
    echo "<form action='rsmove.php' method='post'>";
    echo "<label class='bnt-rs-card__copy' for='bnt-rs-destination' style='display:block;margin-bottom:10px;'>" . $l_rs_whichsector . "</label>";
    echo "<input class='bnt-rs-input' id='bnt-rs-destination' type='text' name='destination' size='10' maxlength='10'>";
    echo "<div class='bnt-rs-card__actions'>";
    echo "<input class='bnt-rs-button bnt-rs-button--primary' type='submit' value='{$l_rs_submit}'>";
    echo "<a class='bnt-rs-button' href='main.php'>&lt; Dashboard</a>";
    echo "</div>";
    echo "</form>";
    echo "</section>";
}
elseif (($destination < $sector_max && empty($engage)) || ($destination < $sector_max && $triptime > 100 && $engage == 1))
{
    if ($playerinfo['dev_fuelscoop'] == "Y")
    {
        $energyscooped = $distance * 100;
    }
    else
    {
        $energyscooped = 0;
    }

    if ($playerinfo['dev_fuelscoop'] == "Y" && $energyscooped == 0 && $triptime == 1)
    {
        $energyscooped = 100;
    }

    $free_power = NUM_ENERGY($playerinfo['power']) - $playerinfo['ship_energy'];
    if ($free_power < $energyscooped)
    {
        $energyscooped = $free_power;
    }

    if ($energyscooped < 1)
    {
        $energyscooped = 0;
    }

    $l_rs_movetime=str_replace("[triptime]",NUMBER($triptime),$l_rs_movetime);
    $l_rs_energy=str_replace("[energy]",NUMBER($energyscooped),$l_rs_energy);
    echo "<section class='bnt-rs-card'>";
    echo "<div class='bnt-rs-card__eyebrow'>Realspace Navigation</div>";
    echo "<h2 class='bnt-rs-card__title'>Course To Sector " . NUMBER($destination) . "</h2>";
    echo "<p class='bnt-rs-card__copy'>$l_rs_movetime $l_rs_energy</p>";

    if ($triptime > $playerinfo['turns'])
    {
        echo "<p class='bnt-rs-card__copy'>{$l_rs_noturns}</p>";
    }
    else
    {
        echo "<p class='bnt-rs-card__copy'>You have " . NUMBER($playerinfo['turns']) . " turns available for this trip.</p>";
        echo "<div class='bnt-rs-card__actions'>";
        echo "<a class='bnt-rs-button bnt-rs-button--primary' href='rsmove.php?engage=2&destination=$destination'>Engage Realspace Drive</a>";
        echo "<a class='bnt-rs-button' href='main.php'>&lt; Dashboard</a>";
        echo "</div>";
    }
    echo "</section>";
}
elseif ($destination < $sector_max && $engage > 0)
{
    if ($playerinfo['dev_fuelscoop'] == "Y")
    {
        $energyscooped = $distance * 100;
    }
    else
    {
        $energyscooped = 0;
    }

    if ($playerinfo['dev_fuelscoop'] == "Y" && $energyscooped == 0 && $triptime == 1)
    {
        $energyscooped = 100;
    }

    $free_power = NUM_ENERGY($playerinfo['power']) - $playerinfo['ship_energy'];
    if ($free_power < $energyscooped)
    {
        $energyscooped = $free_power;
    }

    if (!isset($energyscooped) || $energyscooped < 1)
    {
        $energyscooped = 0;
    }

    if ($triptime > $playerinfo['turns'])
    {
        $l_rs_movetime=str_replace("[triptime]",NUMBER($triptime),$l_rs_movetime);
        echo "<section class='bnt-rs-card'>";
        echo "<div class='bnt-rs-card__eyebrow'>Realspace Navigation</div>";
        echo "<h2 class='bnt-rs-card__title'>Unable To Complete Course</h2>";
        echo "<p class='bnt-rs-card__copy'>$l_rs_movetime</p>";
        echo "<p class='bnt-rs-card__copy'>$l_rs_noturns</p>";
        echo "<div class='bnt-rs-card__actions'><a class='bnt-rs-button' href='main.php'>&lt; Dashboard</a></div>";
        echo "</section>";
        $resx = $db->Execute("UPDATE {$db->prefix}ships SET cleared_defences=' ' WHERE ship_id=$playerinfo[ship_id]");
        db_op_result ($db, $resx, __LINE__, __FILE__, $db_logging);
    }
    else
    {
        $ok=1;
        $sector = $destination;
        $calledfrom = "rsmove.php";
        include_once "check_fighters.php";
        if ($ok>0)
        {
            $stamp = date("Y-m-d H-i-s");
            $update = $db->Execute("UPDATE {$db->prefix}ships SET last_login='$stamp',sector=$destination,ship_energy=ship_energy+$energyscooped,turns=turns-$triptime,turns_used=turns_used+$triptime WHERE ship_id=$playerinfo[ship_id]");
            db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
            log_move ($db, $playerinfo['ship_id'], $destination);
            $l_rs_ready = str_replace("[sector]", $destination, $l_rs_ready);
            $l_rs_ready = str_replace("[triptime]", NUMBER($triptime), $l_rs_ready);
            $l_rs_ready = str_replace("[energy]", NUMBER($energyscooped), $l_rs_ready);
            echo "<section class='bnt-rs-card'>";
            echo "<div class='bnt-rs-card__eyebrow'>Realspace Navigation</div>";
            echo "<h2 class='bnt-rs-card__title'>Course Complete</h2>";
            echo "<p class='bnt-rs-card__copy'>{$l_rs_ready}</p>";
            echo "<div class='bnt-rs-card__actions'><a class='bnt-rs-button bnt-rs-button--primary' href='main.php'>&lt; Return To Cockpit</a></div>";
            echo "</section>";
            include_once "check_mines.php";
        }
    }
}
else
{
    echo "<section class='bnt-rs-card'>";
    echo "<div class='bnt-rs-card__eyebrow'>Realspace Navigation</div>";
    echo "<h2 class='bnt-rs-card__title'>Invalid Destination</h2>";
    echo "<p class='bnt-rs-card__copy'>{$l_rs_invalid}.</p>";
    echo "<div class='bnt-rs-card__actions'><a class='bnt-rs-button' href='main.php'>&lt; Dashboard</a></div>";
    echo "</section>";
    $resx = $db->Execute("UPDATE {$db->prefix}ships SET cleared_defences=' ' WHERE ship_id=$playerinfo[ship_id]");
    db_op_result ($db, $resx, __LINE__, __FILE__, $db_logging);
}

TEXT_GOTOMAIN();
include "footer.php";

?>

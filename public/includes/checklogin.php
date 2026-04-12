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
// File: includes/checklogin.php

if (preg_match("/checklogin.php/i", $_SERVER['PHP_SELF'])) {
      echo "You can not access this file directly!";
      die();
}

function checklogin ()
{
    $flag = 0;

    global $username, $db, $l;

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $result1 = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE email=? LIMIT 1", array($username));
    db_op_result ($db, $result1, __LINE__, __FILE__);
    $playerinfo = $result1->fields;

    // Require an authenticated session and a matching player record.
    if ($username == "" || empty($_SESSION['logged_in']) || !$playerinfo)
    {
        $title = $l->get('l_error');
        if (!defined('BNT_HEADER_RENDERED')) {
            include "header.php";
        }
        echo <<<HTML
<style>
.bnt-auth-gate {
  width: min(760px, calc(100% - 24px));
  margin: 18px auto 28px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: linear-gradient(135deg, rgba(4,15,30,0.98), rgba(8,26,50,0.96));
  box-shadow: 0 10px 36px rgba(0,0,0,0.42);
}
.bnt-auth-gate__inner {
  padding: 24px 26px 26px;
}
.bnt-auth-gate__eyebrow {
  color: #7edfff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.bnt-auth-gate__title {
  margin: 0 0 8px;
  color: #f2fbff;
  font-size: 30px;
}
.bnt-auth-gate__copy {
  margin: 0;
  color: rgba(220, 238, 248, 0.9);
  line-height: 1.65;
}
.bnt-auth-gate__actions {
  margin-top: 18px;
}
</style>
<section class="bnt-auth-gate">
  <div class="bnt-auth-gate__inner">
    <div class="bnt-auth-gate__eyebrow">Authentication Required</div>
    <h1 class="bnt-auth-gate__title">Sign In Required</h1>
    <p class="bnt-auth-gate__copy">This area of BlackNova Traders requires an authenticated session. Sign in to continue to the requested page.</p>
    <div class="bnt-auth-gate__actions">
HTML;
        TEXT_GOTOLOGIN();
        echo <<<HTML
    </div>
  </div>
</section>
HTML;
        if (!defined('BNT_FOOTER_RENDERED')) {
            include "footer.php";
        }
        $flag = 1;
    }

    if ($playerinfo)
    {
        $ip = $_SERVER['REMOTE_ADDR'];
        $stamp = date("Y-m-d H:i:s");
        $timestamp['now']  = (int)strtotime ($stamp);
        $timestamp['last'] = (int)strtotime ($playerinfo['last_login']);

        // Update the players last_login ever 60 seconds to cut back SQL Queries.
        if($timestamp['now'] >= ($timestamp['last'] +60))
        {
            $update = $db->Execute("UPDATE {$db->prefix}ships SET last_login = ?, ip_address = ? WHERE ship_id = ?;", array($stamp, $ip, $playerinfo['ship_id']));
        }
    }

    // Check for destroyed ship
    if ($playerinfo['ship_destroyed'] == "Y")
    {
        // if the player has an escapepod, set the player up with a new ship
        if ($playerinfo['dev_escapepod'] == "Y")
        {
            $result2 = $db->Execute("UPDATE {$db->prefix}ships SET hull=0, engines=0, power=0, computer=0,sensors=0, beams=0, torp_launchers=0, torps=0, armor=0, armor_pts=100, cloak=0, shields=0, sector=0, ship_ore=0, ship_organics=0, ship_energy=1000, ship_colonists=0, ship_goods=0, ship_fighters=100, ship_damage=0, on_planet='N', dev_warpedit=0, dev_genesis=0, dev_beacon=0, dev_emerwarp=0, dev_escapepod='N', dev_fuelscoop='N', dev_minedeflector=0, ship_destroyed='N',dev_lssd='N' WHERE email=?", array($username));
            db_op_result ($db, $result2, __LINE__, __FILE__);
            echo str_replace("[here]", "<a href='main.php'>" . $l->get('l_here') . "</a>", $l->get('l_login_died'));
            $flag = 1;
        }
        else
        {
            // if the player doesn't have an escapepod - they're dead, delete them. But we can't delete them yet.
            // (This prevents the self-distruct inherit bug)
            echo str_replace("[here]", "<a href='log.php'>" . ucfirst($l->get('l_here')) . "</a>", $l->get('l_global_died')) . "<br><br>" . $l->get('l_global_died2');
            echo str_replace("[logout]", "<a href='logout.php'>" . $l->get('l_logout') . "</a>", $l->get('l_die_please'));
            $flag = 1;
        }
    }

    global $server_closed;
    if ($server_closed && $flag == 0)
    {
        $title = $l->get('l_login_closed_message');
        include "header.php";
        echo $l->get('l_login_closed_message');
        include "footer.php";
        $flag = 1;
    }

    return $flag;
}
?>

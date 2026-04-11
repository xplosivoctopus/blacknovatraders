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
// File: options.php

include "config/config.php";

// New database driven language entries
load_languages($db, $lang, array('options', 'common', 'global_includes', 'global_funcs', 'footer'), $langvars, $db_logging);
updatecookie ();

$body_class = 'options';
$title = $l_opt_title;
include "header.php";

if (checklogin () )
{
    die ();
}

bigtitle ();
$res = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE email=?", array($username));
$playerinfo = $res->fields;

echo "<form action=option2.php method=post>";
echo "<table>";
echo "<tr>";
echo "<th colspan=2><strong>$l_opt_chpass</strong></th>";
echo "</tr>";
echo "<tr>";
echo "<td>$l_opt_curpass</td>";
echo "<td><input type=password name=oldpass size=16 maxlength=16 value=\"\"></td>";
echo "</tr>";
echo "<tr>";
echo "<td>$l_opt_newpass</td>";
echo "<td><input type=password name=newpass1 size=16 maxlength=16 value=\"\"></td>";
echo "</tr>";
echo "<tr>";
echo "<td>$l_opt_newpagain</td>";
echo "<td><input type=password name=newpass2 size=16 maxlength=16 value=\"\"></td>";
echo "</tr>";
echo "<tr>";
echo "<th colspan=2><strong>$l_opt_lang</strong></th>";
echo "</tr>";
echo "<tr>";
echo "<td>$l_opt_select</td><td><select name=newlang>";

foreach ($avail_lang as $curlang)
{
    if ($curlang['file'] == $playerinfo['lang'])
    {
        $selected = "selected";
    }
    else
    {
        $selected = "";
    }
    echo "<option value=" . $curlang['file'] . " " . $selected . ">" . $curlang['name'] . "</option>";
}

echo "</select></td>";
echo "</tr>";
echo "</table>";
echo "<br>";
echo "<input type=submit value=$l_opt_save>";
echo "</form><br>";
echo "<div style='width:min(760px,100%); border:1px solid rgba(0,238,255,0.12); background:rgba(4,14,26,0.82); padding:16px; margin:18px 0;'>";
echo "<div style='color:#7edfff; font-size:11px; letter-spacing:0.18em; text-transform:uppercase; margin-bottom:8px;'>Integration Access</div>";
echo "<div style='color:#eefbff; font-size:20px; margin-bottom:8px;'>API Tokens</div>";
echo "<div style='color:rgba(220,238,248,0.9); line-height:1.6; margin-bottom:12px;'>Create and revoke player API tokens for the Discord bot and other integrations without sharing your account password.</div>";
echo "<a href='api_tokens.php' style='display:inline-block; padding:9px 12px; border:1px solid rgba(0,238,255,0.16); background:rgba(8,29,48,0.96); color:#eaf9ff; text-decoration:none;'>Manage API Tokens</a>";
echo "</div>";

TEXT_GOTOMAIN ();
include "footer.php";
?>

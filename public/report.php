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
// File: report.php

include "config/config.php";
updatecookie();

// New database driven language entries
load_languages($db, $lang, array('main', 'report', 'device', 'common', 'global_includes', 'global_funcs', 'footer'), $langvars, $db_logging);

$body_class = 'report';
$title = $l_report_title;
include "header.php";

if (checklogin())
{
    die();
}

$result = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE email='$username'");
db_op_result ($db, $result, __LINE__, __FILE__, $db_logging);
$playerinfo = $result->fields;

$result2 = $db->Execute("SELECT port_type FROM {$db->prefix}universe WHERE sector_id='" . (int)$playerinfo['sector'] . "'");
db_op_result ($db, $result2, __LINE__, __FILE__, $db_logging);
$sectorinfo = $result2->fields;
$at_special_port = ($sectorinfo['port_type'] == 'special');

$shiptypes[0] = "tinyship.png";
$shiptypes[1] = "smallship.png";
$shiptypes[2] = "mediumship.png";
$shiptypes[3] = "largeship.png";
$shiptypes[4] = "hugeship.png";

$shipavg = get_avg_tech($playerinfo, "ship");

if ($shipavg < 8)
   $shiplevel = 0;
elseif ($shipavg < 12)
   $shiplevel = 1;
elseif ($shipavg < 16)
   $shiplevel = 2;
elseif ($shipavg < 20)
   $shiplevel = 3;
else
   $shiplevel = 4;

// Cost to upgrade a component from current level to current+1
function nextLevelCost($current)
{
    global $upgrade_cost;
    return (int)(pow(2, $current) * $upgrade_cost);
}

bigtitle();

$holds_used = $playerinfo['ship_ore'] + $playerinfo['ship_organics'] + $playerinfo['ship_goods'] + $playerinfo['ship_colonists'];
$holds_max  = NUM_HOLDS($playerinfo['hull']);
$armor_pts_max    = NUM_ARMOR($playerinfo['armor']);
$ship_fighters_max = NUM_FIGHTERS($playerinfo['computer']);
$torps_max        = NUM_TORPEDOES($playerinfo['torp_launchers']);
$energy_max       = NUM_ENERGY($playerinfo['power']);

$escape_pod = ($playerinfo['dev_escapepod'] == 'Y') ? $l_yes : $l_no;
$fuel_scoop = ($playerinfo['dev_fuelscoop'] == 'Y') ? $l_yes : $l_no;
$lssd       = ($playerinfo['dev_lssd'] == 'Y') ? $l_yes : $l_no;
?>
<div class="report-page">

  <!-- ── Identity bar ─────────────────────────────────────────── -->
  <div class="report-identity">
    <div class="report-identity__item">
      <span class="report-identity__label"><?php echo $l_player; ?></span>
      <span class="report-identity__value"><?php echo htmlspecialchars($playerinfo['character_name'], ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="report-identity__item report-identity__item--center">
      <span class="report-identity__label"><?php echo $l_ship; ?></span>
      <span class="report-identity__value report-identity__value--bright"><?php echo htmlspecialchars($playerinfo['ship_name'], ENT_QUOTES, 'UTF-8'); ?></span>
    </div>
    <div class="report-identity__item report-identity__item--right">
      <span class="report-identity__label"><?php echo $l_credits; ?></span>
      <span class="report-identity__value report-identity__value--credits"><?php echo NUMBER($playerinfo['credits']); ?></span>
    </div>
  </div>

  <!-- ── Stats grid ───────────────────────────────────────────── -->
  <div class="report-grid">

    <!-- Column 1: Ship component levels -->
    <div class="report-panel">
      <table width="100%">
        <tr><th colspan="2"><?php echo $l_ship_levels; ?></th></tr>
        <tr><td><?php echo $l_hull; ?></td>      <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['hull']; ?></td></tr>
        <tr><td><?php echo $l_engines; ?></td>   <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['engines']; ?></td></tr>
        <tr><td><?php echo $l_power; ?></td>     <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['power']; ?></td></tr>
        <tr><td><?php echo $l_computer; ?></td>  <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['computer']; ?></td></tr>
        <tr><td><?php echo $l_sensors; ?></td>   <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['sensors']; ?></td></tr>
        <tr><td><?php echo $l_armor; ?></td>     <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['armor']; ?></td></tr>
        <tr><td><?php echo $l_shields; ?></td>   <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['shields']; ?></td></tr>
        <tr><td><?php echo $l_beams; ?></td>     <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['beams']; ?></td></tr>
        <tr><td><?php echo $l_torp_launch; ?></td><td class="report-level"><?php echo $l_level . ' ' . $playerinfo['torp_launchers']; ?></td></tr>
        <tr><td><?php echo $l_cloak; ?></td>     <td class="report-level"><?php echo $l_level . ' ' . $playerinfo['cloak']; ?></td></tr>
        <tr><td><em><?php echo $l_shipavg; ?></em></td><td class="report-level report-level--avg"><?php echo $l_level . ' ' . NUMBER($shipavg, 2); ?></td></tr>
      </table>
    </div>

    <!-- Column 2: Cargo + Weapons -->
    <div class="report-panel">
      <table width="100%">
        <tr><th><?php echo $l_holds; ?></th><th class="report-th-right"><?php echo NUMBER($holds_used) . ' / ' . NUMBER($holds_max); ?></th></tr>
        <tr><td><?php echo $l_ore; ?></td>          <td class="report-num"><?php echo NUMBER($playerinfo['ship_ore']); ?></td></tr>
        <tr><td><?php echo $l_organics; ?></td>     <td class="report-num"><?php echo NUMBER($playerinfo['ship_organics']); ?></td></tr>
        <tr><td><?php echo $l_goods; ?></td>        <td class="report-num"><?php echo NUMBER($playerinfo['ship_goods']); ?></td></tr>
        <tr><td><?php echo $l_colonists; ?></td>    <td class="report-num"><?php echo NUMBER($playerinfo['ship_colonists']); ?></td></tr>
      </table>
      <div class="report-panel-spacer"></div>
      <table width="100%">
        <tr><th colspan="2"><?php echo $l_arm_weap; ?></th></tr>
        <tr><td><?php echo $l_armorpts; ?></td>  <td class="report-num"><?php echo NUMBER($playerinfo['armor_pts']) . ' / ' . NUMBER($armor_pts_max); ?></td></tr>
        <tr><td><?php echo $l_fighters; ?></td>  <td class="report-num"><?php echo NUMBER($playerinfo['ship_fighters']) . ' / ' . NUMBER($ship_fighters_max); ?></td></tr>
        <tr><td><?php echo $l_torps; ?></td>     <td class="report-num"><?php echo NUMBER($playerinfo['torps']) . ' / ' . NUMBER($torps_max); ?></td></tr>
      </table>
    </div>

    <!-- Column 3: Energy + Devices -->
    <div class="report-panel">
      <table width="100%">
        <tr><th><?php echo $l_energy; ?></th><th class="report-th-right"><?php echo NUMBER($playerinfo['ship_energy']) . ' / ' . NUMBER($energy_max); ?></th></tr>
      </table>
      <div class="report-panel-spacer"></div>
      <table width="100%">
        <tr><th colspan="2"><?php echo $l_devices; ?></th></tr>
        <tr><td><?php echo $l_beacons; ?></td>      <td class="report-num"><?php echo $playerinfo['dev_beacon']; ?></td></tr>
        <tr><td><?php echo $l_warpedit; ?></td>     <td class="report-num"><?php echo $playerinfo['dev_warpedit']; ?></td></tr>
        <tr><td><?php echo $l_genesis; ?></td>      <td class="report-num"><?php echo $playerinfo['dev_genesis']; ?></td></tr>
        <tr><td><?php echo $l_deflect; ?></td>      <td class="report-num"><?php echo $playerinfo['dev_minedeflector']; ?></td></tr>
        <tr><td><?php echo $l_ewd; ?></td>          <td class="report-num"><?php echo $playerinfo['dev_emerwarp']; ?></td></tr>
        <tr><td><?php echo $l_escape_pod; ?></td>   <td class="report-num"><?php echo $escape_pod; ?></td></tr>
        <tr><td><?php echo $l_fuel_scoop; ?></td>   <td class="report-num"><?php echo $fuel_scoop; ?></td></tr>
        <tr><td><?php echo $l_lssd; ?></td>         <td class="report-num"><?php echo $lssd; ?></td></tr>
      </table>
    </div>

  </div><!-- /.report-grid -->

  <!-- ── Ship image ───────────────────────────────────────────── -->
  <div class="report-ship-image">
    <img src="images/<?php echo $shiptypes[$shiplevel]; ?>" alt="Ship" border="0">
  </div>

  <!-- ── Ship Yard ────────────────────────────────────────────── -->
  <div class="report-yard">
    <div class="report-yard__header">
      <span class="report-yard__title">Ship Yard</span>
      <?php if ($at_special_port): ?>
        <span class="report-yard__badge report-yard__badge--docked">Docked at Special Port</span>
      <?php else: ?>
        <span class="report-yard__badge report-yard__badge--away">Not at Special Port</span>
      <?php endif; ?>
    </div>

    <div class="report-yard__body">
      <div class="report-yard__components">
        <table class="report-yard__table">
          <tr>
            <th>Component</th>
            <th>Level</th>
            <th>Next Upgrade Cost</th>
          </tr>
          <?php
          $components = [
              [$l_hull,        $playerinfo['hull']],
              [$l_engines,     $playerinfo['engines']],
              [$l_power,       $playerinfo['power']],
              [$l_computer,    $playerinfo['computer']],
              [$l_sensors,     $playerinfo['sensors']],
              [$l_armor,       $playerinfo['armor']],
              [$l_shields,     $playerinfo['shields']],
              [$l_beams,       $playerinfo['beams']],
              [$l_torp_launch, $playerinfo['torp_launchers']],
              [$l_cloak,       $playerinfo['cloak']],
          ];
          foreach ($components as $comp):
              $name = $comp[0];
              $level = (int)$comp[1];
              $cost = nextLevelCost($level);
              $canAfford = ($playerinfo['credits'] >= $cost);
          ?>
          <tr>
            <td class="report-yard__comp-name"><?php echo $name; ?></td>
            <td class="report-yard__comp-level"><?php echo $level; ?></td>
            <td class="report-yard__comp-cost <?php echo $canAfford ? 'report-yard__comp-cost--affordable' : 'report-yard__comp-cost--expensive'; ?>">
              <?php echo NUMBER($cost); ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>

      <div class="report-yard__cta">
        <?php if ($at_special_port): ?>
          <p class="report-yard__cta-msg report-yard__cta-msg--docked">
            Your ship is docked at a Special Port.<br>
            All upgrades are available now.
          </p>
          <a href="port.php" class="report-yard__btn report-yard__btn--upgrade">Upgrade Ship</a>
        <?php else: ?>
          <p class="report-yard__cta-msg">
            Ship upgrades require docking at a<br>
            <strong>Special Port</strong>.
          </p>
          <a href="navcomp.php" class="report-yard__btn report-yard__btn--nav">Navigate to Special Port</a>
        <?php endif; ?>
      </div>
    </div><!-- /.report-yard__body -->
  </div><!-- /.report-yard -->

</div><!-- /.report-page -->

<?php
TEXT_GOTOMAIN();
include "footer.php";
?>

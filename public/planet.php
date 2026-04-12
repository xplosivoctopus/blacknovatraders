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
// File: planet.php

include "config/config.php";
include "combat.php";
updatecookie ();

// New database driven language entries
load_languages($db, $lang, array('bounty', 'port', 'main', 'planet', 'report', 'common', 'global_includes', 'global_funcs', 'footer', 'news', 'combat'), $langvars, $db_logging);

$isModalRequest = !empty($_REQUEST['modal']);

$title = $l_planet_title;
if (!$isModalRequest) {
    include "header.php";
}

if (checklogin () )
{
    die ();
}

$destroy = null;
if (array_key_exists('destroy', $_GET) == true)
{
    $destroy = $_GET['destroy'];
}

$command = null;
if (array_key_exists('command', $_REQUEST) == true)
{
    $command = $_REQUEST['command'];
}

$planet_id = null;
if (array_key_exists('planet_id', $_GET) == true)
{
    $planet_id = (int) $_GET['planet_id'];
}

if (!$isModalRequest) {
    bigtitle ();
}

function bnt_planet_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function bnt_planet_name_label(array $planetinfo, string $fallback = 'Unnamed Planet'): string
{
    if (!empty($planetinfo['name'])) {
        return (string) $planetinfo['name'];
    }

    return $fallback;
}

function bnt_planet_print_styles(): void
{
    static $stylesPrinted = false;

    if (!$stylesPrinted) {
        $stylesPrinted = true;
        echo <<<HTML
<style>
.bnt-planet-panel {
  width: min(1040px, calc(100% - 24px));
  margin: 0 auto 18px;
  border: 1px solid rgba(100, 210, 255, 0.22);
  background: linear-gradient(180deg, rgba(6, 16, 30, 0.98), rgba(10, 24, 42, 0.96));
  box-shadow: 0 14px 36px rgba(0, 0, 0, 0.34);
}
.bnt-planet-panel__hero {
  display: grid;
  gap: 18px;
  grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
  padding: 22px 24px 18px;
}
.bnt-planet-panel__eyebrow {
  color: #79dfff;
  font-size: 11px;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.bnt-planet-panel__title {
  margin: 0 0 10px;
  color: #f3fbff;
  font-size: 32px;
  line-height: 1.05;
}
.bnt-planet-panel__copy {
  margin: 0;
  color: rgba(219, 238, 247, 0.92);
  line-height: 1.65;
  font-size: 15px;
}
.bnt-planet-panel__status {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 12px;
  border: 1px solid rgba(255, 255, 255, 0.14);
  border-radius: 999px;
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #f6fbff;
  background: rgba(255, 255, 255, 0.06);
}
.bnt-planet-panel__status--claimable {
  border-color: rgba(87, 219, 121, 0.36);
  background: rgba(20, 74, 28, 0.36);
  color: #cbffd5;
}
.bnt-planet-panel__status--owned {
  border-color: rgba(94, 196, 255, 0.34);
  background: rgba(8, 54, 88, 0.34);
  color: #d4f3ff;
}
.bnt-planet-panel__status--hostile {
  border-color: rgba(255, 121, 121, 0.34);
  background: rgba(92, 18, 18, 0.34);
  color: #ffd4d4;
}
.bnt-planet-panel__meta {
  display: grid;
  gap: 10px;
  grid-template-columns: repeat(2, minmax(0, 1fr));
}
.bnt-planet-panel__tile {
  padding: 14px 15px;
  border: 1px solid rgba(255, 255, 255, 0.08);
  background: rgba(255, 255, 255, 0.04);
}
.bnt-planet-panel__tile-label {
  display: block;
  color: rgba(153, 213, 240, 0.85);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  margin-bottom: 6px;
}
.bnt-planet-panel__tile-value {
  display: block;
  color: #ffffff;
  font-size: 18px;
  font-weight: bold;
}
.bnt-planet-panel__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 16px;
  justify-content: center;
}
.bnt-planet-panel__action {
  display: inline-block;
  padding: 10px 14px;
  border: 1px solid rgba(113, 201, 255, 0.28);
  background: rgba(11, 37, 63, 0.94);
  color: #effbff;
  text-decoration: none;
  font-size: 13px;
  letter-spacing: 0.04em;
}
.bnt-planet-panel__action:hover {
  background: rgba(28, 72, 114, 0.98);
}
.bnt-planet-panel__action--primary {
  border-color: rgba(120, 255, 160, 0.35);
  background: linear-gradient(180deg, rgba(22, 106, 49, 0.96), rgba(14, 71, 33, 0.98));
  color: #f5fff7;
}
.bnt-planet-panel__action--danger {
  border-color: rgba(255, 133, 133, 0.36);
  background: linear-gradient(180deg, rgba(120, 28, 28, 0.96), rgba(74, 14, 14, 0.98));
  color: #fff0f0;
}
.bnt-planet-panel__button {
  appearance: none;
  display: inline-block;
  padding: 10px 14px;
  border: 1px solid rgba(113, 201, 255, 0.28);
  background: rgba(11, 37, 63, 0.94);
  color: #effbff;
  font-size: 13px;
  letter-spacing: 0.04em;
  cursor: pointer;
}
.bnt-planet-panel__button:hover {
  background: rgba(28, 72, 114, 0.98);
}
.bnt-planet-panel__button--primary {
  border-color: rgba(120, 255, 160, 0.35);
  background: linear-gradient(180deg, rgba(22, 106, 49, 0.96), rgba(14, 71, 33, 0.98));
  color: #f5fff7;
}
.bnt-planet-panel__hint {
  margin-top: 12px;
  color: rgba(196, 225, 238, 0.85);
  font-size: 13px;
  line-height: 1.55;
}
.bnt-planet-legacy {
  width: min(1040px, calc(100% - 24px));
  margin: 0 auto;
  text-align: center;
}
.bnt-planet-legacy table {
  margin: 0 auto;
}
.bnt-planet-legacy form {
  display: inline-block;
  max-width: 100%;
  text-align: left;
}
.bnt-planet-card {
  width: min(1040px, calc(100% - 24px));
  margin: 0 auto 18px;
  padding: 22px 24px 20px;
  border: 1px solid rgba(100, 210, 255, 0.22);
  background: linear-gradient(180deg, rgba(6, 16, 30, 0.98), rgba(10, 24, 42, 0.96));
  box-shadow: 0 14px 36px rgba(0, 0, 0, 0.34);
  text-align: center;
}
.bnt-planet-card__eyebrow {
  color: #86dcff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.bnt-planet-card__title {
  margin: 0 0 8px;
  color: #f2fbff;
  font-size: 30px;
}
.bnt-planet-card__copy {
  margin: 0 auto 16px;
  max-width: 760px;
  color: rgba(219, 238, 247, 0.9);
  line-height: 1.6;
}
.bnt-planet-card__label {
  display: block;
  margin-bottom: 6px;
  color: #d7f4ff;
  font-size: 12px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
}
.bnt-planet-card__input {
  width: min(100%, 360px);
  padding: 10px 12px;
  border: 1px solid rgba(126, 203, 255, 0.26);
  background: rgba(4, 11, 21, 0.9);
  color: #f6fdff;
}
.bnt-planet-card__actions {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 16px;
  justify-content: center;
}
.bnt-planet-card form {
  display: inline-block;
  width: min(100%, 780px);
  text-align: center;
}
.bnt-planet-card table {
  margin: 0 auto;
}
.bnt-planet-ops {
  width: min(1040px, calc(100% - 24px));
  margin: 18px auto 0;
  padding: 18px 24px 20px;
  border: 1px solid rgba(100, 210, 255, 0.16);
  background: rgba(7, 18, 32, 0.92);
  text-align: center;
}
.bnt-planet-ops__title {
  margin: 0 0 8px;
  color: #eefaff;
  font-size: 22px;
}
.bnt-planet-ops__copy {
  margin: 0 auto 14px;
  max-width: 760px;
  color: rgba(210, 232, 242, 0.88);
  line-height: 1.6;
}
@media (max-width: 860px) {
  .bnt-planet-panel__hero {
    grid-template-columns: 1fr;
  }
  .bnt-planet-panel__meta {
    grid-template-columns: 1fr 1fr;
  }
}
</style>
HTML;
    }
}

function bnt_planet_render_panel(array $planetinfo, array $options = array()): void
{
    bnt_planet_print_styles();

    $title = bnt_planet_escape((string) ($options['title'] ?? bnt_planet_name_label($planetinfo)));
    $eyebrow = bnt_planet_escape((string) ($options['eyebrow'] ?? 'Planet Control'));
    $copy = bnt_planet_escape((string) ($options['copy'] ?? ''));
    $status = bnt_planet_escape((string) ($options['status'] ?? 'Planet'));
    $statusClass = bnt_planet_escape((string) ($options['status_class'] ?? 'owned'));
    $owner = bnt_planet_escape((string) ($options['owner'] ?? 'Unknown'));
    $sectorId = NUMBER((int) ($planetinfo['sector_id'] ?? 0));
    $colonists = NUMBER((int) ($planetinfo['colonists'] ?? 0));
    $credits = NUMBER((int) ($planetinfo['credits'] ?? 0));
    $base = ((string) ($planetinfo['base'] ?? 'N') === 'Y') ? 'Built' : 'None';
    $market = ((string) ($planetinfo['sells'] ?? 'N') === 'Y') ? 'Selling' : 'Closed';
    $hint = trim((string) ($options['hint'] ?? ''));
    $actions = $options['actions'] ?? array();

    echo "<section class='bnt-planet-panel'>\n";
    echo "  <div class='bnt-planet-panel__hero'>\n";
    echo "    <div>\n";
    echo "      <div class='bnt-planet-panel__eyebrow'>{$eyebrow}</div>\n";
    echo "      <div class='bnt-planet-panel__status bnt-planet-panel__status--{$statusClass}'>{$status}</div>\n";
    echo "      <h2 class='bnt-planet-panel__title'>{$title}</h2>\n";
    echo "      <p class='bnt-planet-panel__copy'>{$copy}</p>\n";
    if (!empty($actions)) {
        echo "      <div class='bnt-planet-panel__actions'>\n";
        foreach ($actions as $action) {
            $href = bnt_planet_escape((string) ($action['href'] ?? 'main.php'));
            $label = bnt_planet_escape((string) ($action['label'] ?? 'Continue'));
            $class = bnt_planet_escape((string) ($action['class'] ?? ''));
            $extraAttributes = '';
            if (!empty($action['data_modal_fetch'])) {
                $extraAttributes .= " data-modal-fetch='1'";
            }
            if (!empty($action['data_modal_title'])) {
                $extraAttributes .= " data-modal-title='" . bnt_planet_escape((string) $action['data_modal_title']) . "'";
            }
            if (!empty($action['data_refresh_on_close'])) {
                $extraAttributes .= " data-refresh-on-close='" . bnt_planet_escape((string) $action['data_refresh_on_close']) . "'";
            }
            echo "        <a class='bnt-planet-panel__action {$class}' href='{$href}'{$extraAttributes}>{$label}</a>\n";
        }
        echo "      </div>\n";
    }
    if ($hint !== '') {
        echo "      <p class='bnt-planet-panel__hint'>{$hint}</p>\n";
    }
    echo "    </div>\n";
    echo "    <div class='bnt-planet-panel__meta'>\n";
    echo "      <div class='bnt-planet-panel__tile'><span class='bnt-planet-panel__tile-label'>Sector</span><span class='bnt-planet-panel__tile-value'>{$sectorId}</span></div>\n";
    echo "      <div class='bnt-planet-panel__tile'><span class='bnt-planet-panel__tile-label'>Owner</span><span class='bnt-planet-panel__tile-value'>{$owner}</span></div>\n";
    echo "      <div class='bnt-planet-panel__tile'><span class='bnt-planet-panel__tile-label'>Colonists</span><span class='bnt-planet-panel__tile-value'>{$colonists}</span></div>\n";
    echo "      <div class='bnt-planet-panel__tile'><span class='bnt-planet-panel__tile-label'>Stored Credits</span><span class='bnt-planet-panel__tile-value'>{$credits}</span></div>\n";
    echo "      <div class='bnt-planet-panel__tile'><span class='bnt-planet-panel__tile-label'>Base</span><span class='bnt-planet-panel__tile-value'>" . bnt_planet_escape($base) . "</span></div>\n";
    echo "      <div class='bnt-planet-panel__tile'><span class='bnt-planet-panel__tile-label'>Market</span><span class='bnt-planet-panel__tile-value'>" . bnt_planet_escape($market) . "</span></div>\n";
        echo "    </div>\n";
    echo "  </div>\n";
    echo "</section>\n";
}

function bnt_planet_owner_actions(array $planetinfo, array $playerinfo, int $planetId, bool $allowGenesisDestroy): array
{
    $actions = array();
    $isLanded = ((string) ($playerinfo['on_planet'] ?? 'N') === 'Y' && (int) ($playerinfo['planet_id'] ?? 0) === $planetId);

    $actions[] = array(
        'href' => "planet.php?planet_id=$planetId&command=" . ($isLanded ? 'leave' : 'land'),
        'label' => $isLanded ? 'Leave Surface' : 'Land On Planet',
        'class' => 'bnt-planet-panel__action--primary',
    );
    $actions[] = array(
        'href' => "planet.php?planet_id=$planetId&command=transfer",
        'label' => 'Transfer Cargo',
    );
    $actions[] = array(
        'href' => "planet.php?planet_id=$planetId&command=name",
        'label' => 'Rename Planet',
    );
    $actions[] = array(
        'href' => "planet.php?planet_id=$planetId&command=sell",
        'label' => ((string) ($planetinfo['sells'] ?? 'N') === 'Y') ? 'Close Market' : 'Open Market',
    );

    if ((string) ($planetinfo['base'] ?? 'N') !== 'Y') {
        $actions[] = array(
            'href' => "planet.php?planet_id=$planetId&command=base",
            'label' => 'Build Base',
        );
    }

    $actions[] = array(
        'href' => 'planet_report.php',
        'label' => 'Open Planet Report',
    );

    if ($allowGenesisDestroy) {
        $actions[] = array(
            'href' => "planet.php?planet_id=$planetId&destroy=1",
            'label' => 'Destroy Planet',
            'class' => 'bnt-planet-panel__action--danger',
        );
    }

    return $actions;
}

function bnt_planet_render_card(string $eyebrow, string $title, string $copy, string $bodyHtml = ''): void
{
    bnt_planet_print_styles();
    echo "<section class='bnt-planet-card'>\n";
    echo "  <div class='bnt-planet-card__eyebrow'>" . bnt_planet_escape($eyebrow) . "</div>\n";
    echo "  <h3 class='bnt-planet-card__title'>" . bnt_planet_escape($title) . "</h3>\n";
    echo "  <p class='bnt-planet-card__copy'>" . bnt_planet_escape($copy) . "</p>\n";
    echo $bodyHtml;
    echo "</section>\n";
}

function bnt_planet_action_links_html(array $actions): string
{
    $html = "<div class='bnt-planet-card__actions'>";
    foreach ($actions as $action) {
        $href = bnt_planet_escape((string) ($action['href'] ?? 'planet.php'));
        $label = bnt_planet_escape((string) ($action['label'] ?? 'Continue'));
        $class = bnt_planet_escape((string) ($action['class'] ?? ''));
        $extraAttributes = '';
        if (!empty($action['data_modal_fetch'])) {
            $extraAttributes .= " data-modal-fetch='1'";
        }
        if (!empty($action['data_modal_title'])) {
            $extraAttributes .= " data-modal-title='" . bnt_planet_escape((string) $action['data_modal_title']) . "'";
        }
        if (!empty($action['data_refresh_on_close'])) {
            $extraAttributes .= " data-refresh-on-close='" . bnt_planet_escape((string) $action['data_refresh_on_close']) . "'";
        }
        $html .= "<a class='bnt-planet-panel__action {$class}' href='{$href}'{$extraAttributes}>{$label}</a>";
    }
    $html .= "</div>";

    return $html;
}

function bnt_planet_render_ops(string $title, string $copy, array $actions): void
{
    echo "<section class='bnt-planet-ops'>\n";
    echo "  <h3 class='bnt-planet-ops__title'>" . bnt_planet_escape($title) . "</h3>\n";
    echo "  <p class='bnt-planet-ops__copy'>" . bnt_planet_escape($copy) . "</p>\n";
    echo bnt_planet_action_links_html($actions);
    echo "</section>\n";
}

function bnt_planet_finish(bool $isModalRequest): void
{
    if (!$isModalRequest) {
        text_GOTOMAIN();
        include "footer.php";
    }
}

function bnt_planet_render_modal_shell(): void
{
    echo <<<HTML
<style>
#planet-modal{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.78);z-index:1000}
#planet-modal .planet-modal-shell{position:relative;width:min(960px,92vw);height:min(760px,88vh);margin:4vh auto 0;background:linear-gradient(135deg,rgba(10,33,60,.98),rgba(5,18,35,.98));border:1px solid rgba(0,238,255,.32);box-shadow:0 0 18px rgba(0,238,255,.14),0 16px 40px rgba(0,0,0,.55)}
#planet-modal .planet-modal-header{display:flex;align-items:center;justify-content:space-between;padding:8px 12px;background:linear-gradient(90deg,rgba(64,0,64,.95),rgba(6,23,38,.98));color:#fff;border-bottom:1px solid rgba(0,238,255,.22)}
#planet-modal .planet-modal-body{height:calc(100% - 44px);overflow:auto;padding:14px;color:#ddeeff}
#planet-modal .planet-modal-loading,#planet-modal .planet-modal-error{padding:12px;border:1px solid rgba(0,238,255,.16);background:rgba(4,18,34,.78)}
#planet-modal .planet-modal-error{color:#ff9fb0}
</style>
<div id="planet-modal">
  <div class="planet-modal-shell" role="dialog" aria-modal="true" aria-labelledby="planet-modal-title">
    <div class="planet-modal-header">
      <strong id="planet-modal-title">Planet Scan</strong>
      <button id="planet-modal-close" type="button" style="border:1px solid #fff;background:#500050;color:#fff;padding:4px 10px;cursor:pointer;">Close</button>
    </div>
    <div id="planet-modal-body" class="planet-modal-body"><div class="planet-modal-loading">Loading...</div></div>
  </div>
</div>
<script>
(function(){
  var modal=document.getElementById('planet-modal');
  var body=document.getElementById('planet-modal-body');
  var closeButton=document.getElementById('planet-modal-close');
  var title=document.getElementById('planet-modal-title');
  var refreshOnClose=false;
  function closeModal(){ modal.style.display='none'; body.innerHTML='<div class="planet-modal-loading">Loading...</div>'; if(refreshOnClose){ window.location.reload(); } refreshOnClose=false; }
  function withModalParam(url){ return url+(url.indexOf('?')===-1?'?':'&')+'modal=1'; }
  function load(url){
    body.innerHTML='<div class="planet-modal-loading">Loading...</div>';
    modal.style.display='block';
    var xhr=new XMLHttpRequest();
    xhr.open('GET', withModalParam(url), true);
    xhr.setRequestHeader('X-Requested-With','XMLHttpRequest');
    xhr.onreadystatechange=function(){
      if(xhr.readyState!==4){return;}
      if(xhr.status>=200 && xhr.status<300){ body.innerHTML=xhr.responseText; }
      else { body.innerHTML='<div class="planet-modal-error">Unable to load content.</div>'; }
    };
    xhr.send();
  }
  document.addEventListener('click', function(event){
    var trigger=event.target.closest('a[data-modal-fetch]');
    if(!trigger){
      if(event.target===modal){ closeModal(); }
      return;
    }
    event.preventDefault();
    title.textContent=trigger.getAttribute('data-modal-title') || trigger.textContent.trim();
    refreshOnClose=trigger.getAttribute('data-refresh-on-close')==='1';
    load(trigger.href);
  });
  closeButton.addEventListener('click', closeModal);
  document.addEventListener('keydown', function(event){ if(event.key==='Escape' && modal.style.display==='block'){ closeModal(); }});
})();
</script>
HTML;
}

bnt_planet_print_styles();
echo "<div class='bnt-planet-legacy'>\n";

// Get the Player Info
$result = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE email=?;", array($username));
db_op_result ($db, $result, __LINE__, __FILE__, $db_logging);
$playerinfo = $result->fields;

// Empty out Planet and Ship vars
$planetinfo = null;

// Check if planet_id is valid.
if ($planet_id <= 0 )
{
    bnt_planet_render_card(
        'Planet Control',
        'Invalid Planet',
        'That planet reference is not valid.',
        bnt_planet_action_links_html(array(
            array('href' => 'main.php', 'label' => 'Back To Cockpit', 'class' => 'bnt-planet-panel__action--primary'),
        ))
    );
    text_GOTOMAIN ();
    include "footer.php";
    die ();
}

$result2 = $db->Execute("SELECT * FROM {$db->prefix}universe WHERE sector_id=?;", array($playerinfo['sector']));
db_op_result ($db, $result2, __LINE__, __FILE__, $db_logging);
$sectorinfo = $result2->fields;

$result3 = $db->Execute("SELECT * FROM {$db->prefix}planets WHERE planet_id=?;", array($planet_id));
db_op_result ($db, $result3, __LINE__, __FILE__, $db_logging);
$planetinfo = $result3->fields;

// Check to see if it returned valid planet info.
if (!$result3 instanceof ADORecordSet || (is_bool($planetinfo) && $planetinfo == false))
{
  bnt_planet_render_card(
      'Planet Control',
      'Invalid Planet',
      'That planet could not be found.',
      bnt_planet_action_links_html(array(
          array('href' => 'main.php', 'label' => 'Back To Cockpit', 'class' => 'bnt-planet-panel__action--primary'),
      ))
  );
  text_GOTOMAIN ();
  die ();
}

if (!is_bool($planetinfo) && $planetinfo != false )
// If there is a planet in the sector show appropriate menu
{
    if ($playerinfo['sector'] != $planetinfo['sector_id'])
    {
        if ($playerinfo['on_planet'] == 'Y')
        {
            $resx = $db->Execute("UPDATE {$db->prefix}ships SET on_planet='N' WHERE ship_id=$playerinfo[ship_id]");
            db_op_result ($db, $resx, __LINE__, __FILE__, $db_logging);
        }

        bnt_planet_render_card(
            'Planet Navigation',
            'Wrong Sector',
            trim($l_planet_none),
            bnt_planet_action_links_html(array(
                array('href' => 'main.php', 'label' => 'Back To Cockpit', 'class' => 'bnt-planet-panel__action--primary'),
            ))
        );
        text_GOTOMAIN ();
        include "footer.php";
        die ();
    }

    if (($planetinfo['owner'] == 0  || $planetinfo['defeated'] == 'Y') && $command != "capture")
    {
        $captureHref = "planet.php?planet_id=$planet_id&command=capture";
        $captureHint = "Capturing an unclaimed planet immediately makes it yours. Once captured, you can land, transfer cargo, store credits, and start building the world into a long-term asset.";
        if ($planetinfo['defeated'] == 'Y') {
            $captureHint = "This planet has already been defeated and is ready to be claimed. Capture it now to take ownership and unlock full planet management.";
        }
        bnt_planet_render_panel(
            $planetinfo,
            array(
                'eyebrow' => 'Planet Discovery',
                'title' => bnt_planet_name_label($planetinfo, 'Unclaimed World'),
                'status' => ($planetinfo['defeated'] == 'Y') ? 'Ready To Claim' : 'Unclaimed Planet',
                'status_class' => 'claimable',
                'owner' => 'No owner',
                'copy' => 'You are in orbit around a world that is not currently under active control. This is a claimable opportunity, not just background scenery.',
                'hint' => $captureHint,
                'actions' => array(
                    array(
                        'href' => $captureHref,
                        'label' => 'Capture Planet',
                        'class' => 'bnt-planet-panel__action--primary',
                    ),
                    array(
                        'href' => 'main.php',
                        'label' => 'Back To Cockpit',
                    ),
                ),
            )
        );
        text_GOTOMAIN ();
        include "footer.php";
        die ();
    }

    if ($planetinfo['owner'] != 0)
    {
        $result3 = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE ship_id=$planetinfo[owner]");
        db_op_result ($db, $result3, __LINE__, __FILE__, $db_logging);
        $ownerinfo = $result3->fields;
    }

    if (empty($command))
    {
        // Kami Multi Browser Window Attack Fix
        $_SESSION['planet_selected'] = $planet_id;

        $ownerName = (string) ($ownerinfo['character_name'] ?? $l_unknown);
        if ($planetinfo['owner'] == $playerinfo['ship_id']) {
            bnt_planet_render_panel(
                $planetinfo,
                array(
                    'eyebrow' => 'Planet Control',
                    'status' => 'You Control This Planet',
                    'status_class' => 'owned',
                    'owner' => $ownerName,
                    'copy' => 'This world is under your command. From here you can land, transfer cargo, manage production, build a base, and decide whether the planet sells to outsiders.',
                    'hint' => 'If this is your first planet: land on it, transfer some cargo or credits, then consider building a base once you have enough ore, organics, goods, and credits stored here.',
                    'actions' => bnt_planet_owner_actions($planetinfo, $playerinfo, $planet_id, (bool) $allow_genesis_destroy),
                )
            );
        } elseif ($planetinfo['corp'] == $playerinfo['team'] && $playerinfo['team'] > 0) {
            bnt_planet_render_panel(
                $planetinfo,
                array(
                    'eyebrow' => 'Team Planet',
                    'status' => 'Friendly Team World',
                    'status_class' => 'owned',
                    'owner' => $ownerName,
                    'copy' => 'This planet belongs to your team network, so you can work with it as a friendly asset while coordinating with the owner and your corporation.',
                    'hint' => 'Friendly planets are useful logistics anchors. Land if you need local access, or use transfers and reports to support team operations.',
                    'actions' => array(
                        array('href' => "planet.php?planet_id=$planet_id&command=" . (((string) ($playerinfo['on_planet'] ?? 'N') === 'Y' && (int) ($playerinfo['planet_id'] ?? 0) === $planet_id) ? 'leave' : 'land'), 'label' => (((string) ($playerinfo['on_planet'] ?? 'N') === 'Y' && (int) ($playerinfo['planet_id'] ?? 0) === $planet_id) ? 'Leave Surface' : 'Land On Planet'), 'class' => 'bnt-planet-panel__action--primary'),
                        array('href' => "planet.php?planet_id=$planet_id&command=transfer", 'label' => 'Transfer Cargo'),
                        array('href' => 'planet_report.php', 'label' => 'Open Planet Report'),
                    ),
                )
            );
        } else {
            bnt_planet_render_panel(
                $planetinfo,
                array(
                    'eyebrow' => 'Foreign World',
                    'status' => 'Owned By Another Pilot',
                    'status_class' => 'hostile',
                    'owner' => $ownerName,
                    'copy' => 'This planet is already under another pilot’s control. You can inspect, scan, trade if the market is open, or attack if you are prepared for the consequences.',
                    'hint' => 'Use scan first if you need intel. Attack only if you are ready for planetary defenses, retaliation, and the wider PvP consequences around this sector.',
                    'actions' => array(
                        array('href' => "planet.php?planet_id=$planet_id&command=scan", 'label' => 'Scan Planet', 'data_modal_fetch' => '1', 'data_modal_title' => 'Planet Scan', 'data_refresh_on_close' => '1'),
                        array('href' => "planet.php?planet_id=$planet_id&command=attack", 'label' => 'Attack Planet', 'class' => 'bnt-planet-panel__action--danger'),
                        array('href' => 'main.php', 'label' => 'Back To Cockpit'),
                    ),
                )
            );
        }

        if ($playerinfo['ship_id'] == $planetinfo['owner'])
        {
            if ($destroy == 1 && $allow_genesis_destroy)
            {
                echo "<font color=red>$l_planet_confirm</font><br><a href=planet.php?planet_id=$planet_id&destroy=2>yes</A><br>";
                echo "<a href=planet.php?planet_id=$planet_id>no!</A><br><br>";
            }
            elseif ($destroy == 2 && $allow_genesis_destroy)
            {
                if ($playerinfo['dev_genesis'] > 0)
                {
                    $update = $db->Execute("DELETE FROM {$db->prefix}planets WHERE planet_id=$planet_id");
                    db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
                    $update2 = $db->Execute("UPDATE {$db->prefix}ships SET turns_used=turns_used+1, turns=turns-1,dev_genesis=dev_genesis-1 WHERE ship_id=$playerinfo[ship_id]");
                    db_op_result ($db, $update2, __LINE__, __FILE__, $db_logging);
                    $update3 = $db->Execute("UPDATE {$db->prefix}ships SET on_planet='N' WHERE planet_id=$planet_id");
                    db_op_result ($db, $update3, __LINE__, __FILE__, $db_logging);
                    calc_ownership ($playerinfo['sector']);
                    header("Location: main.php");
                }
                else
                {
                    echo "$l_gns_nogenesis<br>";
                }
            }
            elseif ($allow_genesis_destroy)
            {
                echo "<A onclick=\"javascript: alert ('alert:$l_planet_warning');\" href=planet.php?planet_id=$planet_id&destroy=1>$l_planet_destroyplanet</a><br>";
            }
        }

        if ($planetinfo['owner'] == $playerinfo['ship_id'] || ($planetinfo['corp'] == $playerinfo['team'] && $playerinfo['team'] > 0))
        {
            // Change production rates
            echo "<form action=planet.php?planet_id=$planet_id&command=productions method=post>";
            echo "<table border=0 cellspacing=0 cellpadding=2>";
            echo "<tr bgcolor=\"$color_header\"><td></td><td><strong>$l_ore</strong></td><td><strong>$l_organics</strong></td><td><strong>$l_goods</strong></td><td><strong>$l_energy</strong></td><td><strong>$l_colonists</strong></td><td><strong>$l_credits</strong></td><td><strong>$l_fighters</strong></td><td><strong>$l_torps</td></tr>";
            echo "<tr bgcolor=\"$color_line1\">";
            echo "<td>$l_current_qty</td>";
            echo "<td>" . NUMBER ($planetinfo['ore']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['organics']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['goods']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['energy']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['colonists']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['credits']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['fighters']) . "</td>";
            echo "<td>" . NUMBER ($planetinfo['torps']) . "</td>";
            echo "</tr>";
            echo "<tr bgcolor=\"$color_line2\"><td>$l_planet_perc</td>";
            echo "<td><input type=text name=pore value=\"$planetinfo[prod_ore]\" size=6 maxlength=6></td>";
            echo "<td><input type=text name=porganics value=\"$planetinfo[prod_organics]\" size=6 maxlength=6></td>";
            echo "<td><input type=text name=pgoods value=\"" .round ($planetinfo['prod_goods'])."\" size=6 maxlength=6></td>";
            echo "<td><input type=text name=penergy value=\"$planetinfo[prod_energy]\" size=6 maxlength=6></td>";
            echo "<td>n/a</td><td>*</td>";
            echo "<td><input type=text name=pfighters value=\"$planetinfo[prod_fighters]\" size=6 maxlength=6></td>";
            echo "<td><input type=text name=ptorp value=\"$planetinfo[prod_torp]\" size=6 maxlength=6></td>";
            echo "</table>$l_planet_interest<br><br>";
            echo "<div class='bnt-planet-card__actions'>";
            echo "<input class='bnt-planet-panel__button bnt-planet-panel__button--primary' type=submit value=\"$l_planet_update\">";
            echo "</div>";
            echo "</form>";
        }
        else
        {
            // Visitor menu
            if ($planetinfo['sells'] == "Y")
            {
                $l_planet_buy_link = "<a href=planet.php?planet_id=$planet_id&command=buy>" . $l_planet_buy_link ."</a>";
                $l_planet_buy = str_replace ("[buy]", $l_planet_buy_link, $l_planet_buy);
                echo "$l_planet_buy<br>";
            }
            else
            {
                echo "$l_planet_not_selling.<br>";
            }

            // Fix for corp member leaving a non corp planet
            if (($planetinfo['planet_id'] == $playerinfo['planet_id'] && $playerinfo['on_planet'] == "Y") && $planetinfo['corp'] == 0)
            {
                $l_planet_leave_link = "<a href=planet.php?planet_id=$planet_id&command=leave>Leave Friendly Planet</a>";
                echo "<p>$l_planet_leave_link</p>\n";
            }

            $retOwnerInfo = NULL;

            $owner_found = get_planet_owner_information ($db, $planetinfo['planet_id'], $retOwnerInfo);
            if ($owner_found == true && !is_null($retOwnerInfo))
            {
                if ($retOwnerInfo['team'] == $playerinfo['team'] && ($playerinfo['team'] != 0 || $retOwnerInfo['team'] != 0))
                {
                    echo "<div style='color:#ff0;'>Sorry, no Options available for Friendly Owned Private Planets.</div>\n";
                }
                else
                {
                    $l_planet_att_link = "<a href=planet.php?planet_id=$planet_id&command=attac>" . $l_planet_att_link ."</a>";
                    $l_planet_att = str_replace ("[attack]", $l_planet_att_link, $l_planet_att);
                    $l_planet_scn_link = "<a href=planet.php?planet_id=$planet_id&command=scan>" . $l_planet_scn_link ."</a>";
                    $l_planet_scn = str_replace ("[scan]", $l_planet_scn_link, $l_planet_scn);
                    echo "$l_planet_att<br>";
                    echo "$l_planet_scn<br>";
                    if ($sofa_on)
                    {
                        echo "<a href=planet.php?planet_id=$planet_id&command=bom>$l_sofa</a><br>";
                    }
                }
            }
        }
    }
    elseif ($planetinfo['owner'] == $playerinfo['ship_id'] || ($planetinfo['corp'] == $playerinfo['team'] && $playerinfo['team'] > 0))
    {
        // Player owns planet and there is a command
        if ($command == "sell")
        {
            if ($planetinfo['sells'] == "Y")
            {
                $result4 = $db->Execute("UPDATE {$db->prefix}planets SET sells='N' WHERE planet_id=$planet_id");
                db_op_result ($db, $result4, __LINE__, __FILE__, $db_logging);
                bnt_planet_render_card(
                    'Planet Market',
                    'Market Closed',
                    trim($l_planet_nownosell),
                    bnt_planet_action_links_html(array(
                        array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                        array('href' => "planet.php?planet_id=$planet_id&command=sell", 'label' => 'Open Market Again'),
                    ))
                );
            }
            else
            {
                $result4b = $db->Execute ("UPDATE {$db->prefix}planets SET sells='Y' WHERE planet_id=$planet_id");
                db_op_result ($db, $result4b, __LINE__, __FILE__, $db_logging);
                bnt_planet_render_card(
                    'Planet Market',
                    'Market Open',
                    trim($l_planet_nowsell),
                    bnt_planet_action_links_html(array(
                        array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                        array('href' => "planet.php?planet_id=$planet_id&command=transfer", 'label' => 'Transfer Cargo'),
                    ))
                );
            }
        }
        elseif ($command == "name")
        {
            $currentName = bnt_planet_escape((string) ($planetinfo['name'] ?? ''));
            $bodyHtml = "<form action=\"planet.php?planet_id=$planet_id&command=cname\" method=\"post\">";
            $bodyHtml .= "<label class='bnt-planet-card__label' for='planet-name-input'>Planet Name</label>";
            $bodyHtml .= "<input class='bnt-planet-card__input' id='planet-name-input' type='text' name='new_name' size='20' maxlength='20' value=\"$currentName\">";
            $bodyHtml .= "<div class='bnt-planet-card__actions'>";
            $bodyHtml .= "<input class='bnt-planet-panel__action bnt-planet-panel__action--primary' type='submit' value=\"" . bnt_planet_escape($l_submit) . "\">";
            $bodyHtml .= "<input class='bnt-planet-panel__action' type='reset' value=\"" . bnt_planet_escape($l_reset) . "\">";
            $bodyHtml .= "<a class='bnt-planet-panel__action' href='planet.php?planet_id=$planet_id'>Back To Planet</a>";
            $bodyHtml .= "</div>";
            $bodyHtml .= "</form>";
            bnt_planet_render_card(
                'Planet Identity',
                'Rename This Planet',
                'Set a clear name for this world so it is easier to recognize in orbit, in reports, and throughout your logistics network.',
                $bodyHtml
            );
        }
        elseif ($command == "cname")
        {
            $new_name = trim (strip_tags ($_POST['new_name']) );
            $new_name = addslashes ($new_name);
            $result5 = $db->Execute("UPDATE {$db->prefix}planets SET name='$new_name' WHERE planet_id=$planet_id");
            db_op_result ($db, $result5, __LINE__, __FILE__, $db_logging);
            $new_name = stripslashes ($new_name);
            $bodyHtml = "<div class='bnt-planet-card__actions'>";
            $bodyHtml .= "<a class='bnt-planet-panel__action bnt-planet-panel__action--primary' href='planet.php?planet_id=$planet_id'>Return To Planet</a>";
            $bodyHtml .= "<a class='bnt-planet-panel__action' href='planet.php?planet_id=$planet_id&command=name'>Rename Again</a>";
            $bodyHtml .= "</div>";
            bnt_planet_render_card(
                'Planet Identity',
                'Planet Renamed',
                trim($l_planet_cname . ' ' . $new_name . '.'),
                $bodyHtml
            );
        }
        elseif ($command == "land")
        {
            $update = $db->Execute("UPDATE {$db->prefix}ships SET on_planet='Y', planet_id=$planet_id WHERE ship_id=$playerinfo[ship_id]");
            db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
            bnt_planet_render_card(
                'Surface Access',
                'Landing Complete',
                trim($l_planet_landed),
                bnt_planet_action_links_html(array(
                    array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                    array('href' => "planet.php?planet_id=$planet_id&command=transfer", 'label' => 'Transfer Cargo'),
                    array('href' => "planet.php?planet_id=$planet_id&command=leave", 'label' => 'Leave Surface'),
                ))
            );
        }
        elseif ($command == "leave")
        {
            $update = $db->Execute("UPDATE {$db->prefix}ships SET on_planet='N' WHERE ship_id=$playerinfo[ship_id]");
            db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
            bnt_planet_render_card(
                'Surface Access',
                'Returned To Orbit',
                trim($l_planet_left),
                bnt_planet_action_links_html(array(
                    array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                    array('href' => 'main.php', 'label' => 'Back To Cockpit'),
                ))
            );
        }
        elseif ($command == "transfer")
        {
            global $l_planet;
            $free_holds = NUM_HOLDS ($playerinfo['hull']) - $playerinfo['ship_ore'] - $playerinfo['ship_organics'] - $playerinfo['ship_goods'] - $playerinfo['ship_colonists'];
            $free_power = NUM_ENERGY ($playerinfo['power']) - $playerinfo['ship_energy'];
            $l_planet_cinfo = str_replace ("[cargo]", NUMBER ($free_holds), $l_planet_cinfo);
            $l_planet_cinfo = str_replace ("[energy]", NUMBER ($free_power), $l_planet_cinfo);
            $bodyHtml = "<p class='bnt-planet-card__copy'>" . bnt_planet_escape($l_planet_cinfo) . "</p>";
            $bodyHtml .= "<form action=planet2.php?planet_id=$planet_id method=post>";
            $bodyHtml .= "<table width=\"100%\" border=0 cellspacing=0 cellpadding=0>";
            $bodyHtml .= "<tr bgcolor=\"$color_header\"><td><strong>$l_commodity</strong></td><td><strong>$l_planet</strong></td><td><strong>$l_ship</strong></td><td><strong>$l_planet_transfer_link</strong></td><td><strong>$l_planet_toplanet</strong></td><td><strong>$l_all?</strong></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line1\"><td>$l_ore</td><td>" . NUMBER ($planetinfo['ore']) . "</td><td>" . NUMBER ($playerinfo['ship_ore']) . "</td><td><input type=text name=transfer_ore size=10 maxlength=20></td><td><input type=CHECKBOX name=tpore value=-1></td><td><input type=CHECKBOX name=allore value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line2\"><td>$l_organics</td><td>" . NUMBER ($planetinfo['organics']) . "</td><td>" . NUMBER ($playerinfo['ship_organics']) . "</td><td><input type=text name=transfer_organics size=10 maxlength=20></td><td><input type=CHECKBOX name=tporganics value=-1></td><td><input type=CHECKBOX name=allorganics value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line1\"><td>$l_goods</td><td>" . NUMBER ($planetinfo['goods']) . "</td><td>" . NUMBER ($playerinfo['ship_goods']) . "</td><td><input type=text name=transfer_goods size=10 maxlength=20></td><td><input type=CHECKBOX name=tpgoods value=-1></td><td><input type=CHECKBOX name=allgoods value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line2\"><td>$l_energy</td><td>" . NUMBER ($planetinfo['energy']) . "</td><td>" . NUMBER ($playerinfo['ship_energy']) . "</td><td><input type=text name=transfer_energy size=10 maxlength=20></td><td><input type=CHECKBOX name=tpenergy value=-1></td><td><input type=CHECKBOX name=allenergy value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line1\"><td>$l_colonists</td><td>" . NUMBER ($planetinfo['colonists']) . "</td><td>" . NUMBER ($playerinfo['ship_colonists']) . "</td><td><input type=text name=transfer_colonists size=10 maxlength=20></td><td><input type=CHECKBOX name=tpcolonists value=-1></td><td><input type=CHECKBOX name=allcolonists value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line2\"><td>$l_fighters</td><td>" . NUMBER ($planetinfo['fighters']) . "</td><td>" . NUMBER ($playerinfo['ship_fighters']) . "</td><td><input type=text name=transfer_fighters size=10 maxlength=20></td><td><input type=CHECKBOX name=tpfighters value=-1></td><td><input type=CHECKBOX name=allfighters value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line1\"><td>$l_torps</td><td>" . NUMBER ($planetinfo['torps']) . "</td><td>" . NUMBER ($playerinfo['torps']) . "</td><td><input type=text name=transfer_torps size=10 maxlength=20></td><td><input type=CHECKBOX name=tptorps value=-1></td><td><input type=CHECKBOX name=alltorps value=-1></td></tr>";
            $bodyHtml .= "<tr bgcolor=\"$color_line2\"><td>$l_credits</td><td>" . NUMBER ($planetinfo['credits']) . "</td><td>" . NUMBER ($playerinfo['credits']) . "</td><td><input type=text name=transfer_credits size=10 maxlength=20></td><td><input type=CHECKBOX name=tpcredits value=-1></td><td><input type=CHECKBOX name=allcredits value=-1></td></tr>";
            $bodyHtml .= "</table><div class='bnt-planet-card__actions'><input class='bnt-planet-panel__action bnt-planet-panel__action--primary' type=submit value=\"$l_planet_transfer_link\"><input class='bnt-planet-panel__action' type=RESET value=\"Reset\"><a class='bnt-planet-panel__action' href='planet.php?planet_id=$planet_id'>Back To Planet</a></div>";
            $bodyHtml .= "</form>";
            bnt_planet_render_card(
                'Planet Logistics',
                'Transfer Cargo And Credits',
                'Move resources between your ship and the planet. Use this to stockpile cargo, store credits, or load up before your next run.',
                $bodyHtml
            );
        }
        elseif ($command == "base")
        {
            if (array_key_exists('planet_selected', $_SESSION) == false )
            {
                $_SESSION['planet_selected'] = '';
            }

            // Kami Multi Browser Window Attack Fix
            if ($_SESSION['planet_selected'] != $planet_id && $_SESSION['planet_selected'] != '')
            {
                adminlog($db, 57, "{$ip}|{$playerinfo['ship_id']}|Tried to create a base without clicking on the Planet.");
                echo "You need to Click on the planet first.<br><br>";
                text_GOTOMAIN ();
                include "footer.php";
                die ();
            }
            unset($_SESSION['planet_selected']);

            // Build a base
            if ($planetinfo['ore'] >= $base_ore && $planetinfo['organics'] >= $base_organics && $planetinfo['goods'] >= $base_goods && $planetinfo['credits'] >= $base_credits)
            {
                // Check if the player has enough turns to create the base.
                if ($playerinfo['turns'] <= 0)
                {
                    bnt_planet_render_card(
                        'Base Construction',
                        'Not Enough Turns',
                        trim($l_igb_notenturns),
                        bnt_planet_action_links_html(array(
                            array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                        ))
                    );
                }
                else
                {
                    // Create The Base
                    $update1 = $db->Execute("UPDATE {$db->prefix}planets SET base='Y', ore=$planetinfo[ore]-$base_ore, organics=$planetinfo[organics]-$base_organics, goods=$planetinfo[goods]-$base_goods, credits=$planetinfo[credits]-$base_credits WHERE planet_id=$planet_id");
                    db_op_result ($db, $update1, __LINE__, __FILE__, $db_logging);

                    // Update User Turns
                    $update1b = $db->Execute("UPDATE {$db->prefix}ships SET turns=turns-1, turns_used=turns_used+1 WHERE ship_id=$playerinfo[ship_id]");
                    db_op_result ($db, $update1b, __LINE__, __FILE__, $db_logging);

                    // Refresh Plant Info
                    $result3 = $db->Execute("SELECT * FROM {$db->prefix}planets WHERE planet_id=$planet_id");
                    db_op_result ($db, $result3, __LINE__, __FILE__, $db_logging);
                    $planetinfo = $result3->fields;

                    // Calc Ownership and Notify User Of Results
                    $ownership = calc_ownership ($playerinfo['sector'] );
                    $copy = trim($l_planet_bbuild);
                    if (!empty($ownership)) {
                        $copy .= ' ' . trim(strip_tags($ownership));
                    }
                    bnt_planet_render_card(
                        'Base Construction',
                        'Base Built',
                        $copy,
                        bnt_planet_action_links_html(array(
                            array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                            array('href' => 'planet_report.php', 'label' => 'Open Planet Report'),
                        ))
                    );
                }
            }
            else
            {
                $l_planet_baseinfo = str_replace ("[base_credits]", $base_credits, $l_planet_baseinfo);
                $l_planet_baseinfo = str_replace ("[base_ore]", $base_ore, $l_planet_baseinfo);
                $l_planet_baseinfo = str_replace ("[base_organics]", $base_organics, $l_planet_baseinfo);
                $l_planet_baseinfo = str_replace ("[base_goods]", $base_goods, $l_planet_baseinfo);
                bnt_planet_render_card(
                    'Base Construction',
                    'Base Requirements Not Met',
                    trim($l_planet_baseinfo),
                    bnt_planet_action_links_html(array(
                        array('href' => "planet.php?planet_id=$planet_id&command=transfer", 'label' => 'Transfer Resources', 'class' => 'bnt-planet-panel__action--primary'),
                        array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet'),
                    ))
                );
            }
        }
        elseif ($command == "productions")
        {
            // Change production percentages
            $pore       = (int) array_key_exists('pore', $_POST)?$_POST['pore']:0;
            $porganics  = (int) array_key_exists('porganics', $_POST)?$_POST['porganics']:0;
            $pgoods     = (int) array_key_exists('pgoods', $_POST)?$_POST['pgoods']:0;
            $penergy    = (int) array_key_exists('penergy', $_POST)?$_POST['penergy']:0;
            $pfighters  = (int) array_key_exists('pfighters', $_POST)?$_POST['pfighters']:0;
            $ptorp      = (int) array_key_exists('ptorp', $_POST)?$_POST['ptorp']:0;

            if ($porganics < 0.0 || $pore < 0.0 || $pgoods < 0.0 || $penergy < 0.0 || $pfighters < 0.0 || $ptorp < 0.0)
            {
                echo "$l_planet_p_under<br><br>";
            }
            elseif (($porganics + $pore + $pgoods + $penergy + $pfighters + $ptorp) > 100.0)
            {
                echo "$l_planet_p_over<br><br>";
            }
            else
            {
                $resx = $db->Execute("UPDATE {$db->prefix}planets SET prod_ore=$pore,prod_organics=$porganics,prod_goods=$pgoods,prod_energy=$penergy,prod_fighters=$pfighters,prod_torp=$ptorp WHERE planet_id=$planet_id");
                db_op_result ($db, $resx, __LINE__, __FILE__, $db_logging);
                echo "$l_planet_p_changed<br><br>";
            }
        }
        else
        {
            echo "$l_command_no<br>";
        }
    }
    elseif (($planetinfo['planet_id'] == $playerinfo['planet_id'] && $playerinfo['on_planet'] == "Y") && $planetinfo['corp'] == 0) // Fix for corp member leaving a non corp planet
    {
        if ($command == "leave")
        {
            // Leave menu
            echo "$l_planet_left<br><br>";
            $update = $db->Execute("UPDATE {$db->prefix}ships SET on_planet = 'N', planet_id = 0 WHERE ship_id=$playerinfo[ship_id]");
            db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
            TEXT_GOTOMAIN();
            header("Location: main.php");
        }
    }
    else
    {
        // Player doesn't own planet and there is a command
        if ($command == "buy")
        {
            if ($planetinfo['sells'] == "Y")
            {
                $ore_price = ($ore_price + $ore_delta / 4);
                $organics_price = ($organics_price + $organics_delta / 4);
                $goods_price = ($goods_price + $goods_delta / 4);
                $energy_price = ($energy_price + $energy_delta / 4);
                echo "<form action=planet3.php?planet_id=$planet_id method=post>";
                echo "<table>";
                echo "<tr><td>$l_commodity</td><td>$l_avail</td><td>$l_price</td><td>$l_buy</td><td>$l_cargo</td></tr>";
                echo "<tr><td>$l_ore</td><td>$planetinfo[ore]</td><td>$ore_price</td><td><input type=text name=trade_ore size=10 maxlength=20 value=0></td><td>$playerinfo[ship_ore]</td></tr>";
                echo "<tr><td>$l_organics</td><td>$planetinfo[organics]</td><td>$organics_price</td><td><input type=text name=trade_organics size=10 maxlength=20 value=0></td><td>$playerinfo[ship_organics]</td></tr>";
                echo "<tr><td>$l_goods</td><td>$planetinfo[goods]</td><td>$goods_price</td><td><input type=text name=trade_goods size=10 maxlength=20 value=0></td><td>$playerinfo[ship_goods]</td></tr>";
                echo "<tr><td>$l_energy</td><td>$planetinfo[energy]</td><td>$energy_price</td><td><input type=text name=trade_energy size=10 maxlength=20 value=0></td><td>$playerinfo[ship_energy]</td></tr>";
                echo "</table>";
                echo "<input type=submit value=$l_submit><input type=reset value=$l_reset><br></form>";
            }
            else
            {
                echo "$l_planet_not_selling<br>";
            }
        }
        elseif ($command == "attac")
        {
            // Kami Multi Browser Window Attack Fix
            if (array_key_exists('planet_selected', $_SESSION) == false || $_SESSION['planet_selected'] != $planet_id)
            {
                adminlog($db, 57, "{$ip}|{$playerinfo['ship_id']}|Tried to start an attack without clicking on the Planet.");
                echo "You need to Click on the planet first.<br><br>";
                text_GOTOMAIN ();
                include "footer.php";
                die ();
            }

            // Check to see if sure
            if ($planetinfo['sells'] == "Y")
            {
                $l_planet_buy_link = "<a href=planet.php?planet_id=$planet_id&command=buy>" . $l_planet_buy_link ."</a>";
                $l_planet_buy = str_replace ("[buy]", $l_planet_buy_link, $l_planet_buy);
                echo "$l_planet_buy<br>";
            }
            else
            {
                echo "$l_planet_not_selling<br>";
            }

            $retOwnerInfo = NULL;
            $owner_found = get_planet_owner_information ($db, $planetinfo['planet_id'], $retOwnerInfo);
            if ($owner_found == true && !is_null($retOwnerInfo))
            {
                if ($retOwnerInfo['team'] == $playerinfo['team'] && ($playerinfo['team'] != 0 || $retOwnerInfo['team'] != 0))
                {
                    echo "<div style='color:#ff0;'>Sorry, You cannot attack a Friendly Owned Private Planet.</div>\n";
                }
                else
                {
                    $l_planet_att_link = "<a href=planet.php?planet_id=$planet_id&command=attack>" . $l_planet_att_link ."</a>";
                    $l_planet_att = str_replace ("[attack]", $l_planet_att_link, $l_planet_att);
                    $l_planet_scn_link = "<a href=planet.php?planet_id=$planet_id&command=scan>" . $l_planet_scn_link ."</a>";
                    $l_planet_scn = str_replace ("[scan]", $l_planet_scn_link, $l_planet_scn);
                    echo "$l_planet_att <strong>$l_planet_att_sure</strong><br>";
                    echo "$l_planet_scn<br>";
                    if ($sofa_on)
                    {
                        echo "<a href=planet.php?planet_id=$planet_id&command=bom>$l_sofa</a><br>";
                    }
                }
            }
        }
        elseif ($command == "attack")
        {
            // Kami Multi Browser Window Attack Fix
            if (array_key_exists('planet_selected', $_SESSION) == false || $_SESSION['planet_selected'] != $planet_id)
            {
                adminlog($db, 57, "{$ip}|{$playerinfo['ship_id']}|Tried to Attack without clicking on the Planet.");
                echo "You need to Click on the planet first.<br><br>";
                text_GOTOMAIN ();
                include "footer.php";
                die ();
            }
            unset ($_SESSION['planet_selected']);

            $retOwnerInfo = NULL;
            $owner_found = get_planet_owner_information ($db, $planetinfo['planet_id'], $retOwnerInfo);
            if ($owner_found == true && !is_null($retOwnerInfo))
            {
                if ($retOwnerInfo['team'] == $playerinfo['team'] && ($playerinfo['team'] != 0 || $retOwnerInfo['team'] != 0))
                {
                    echo "<div style='color:#f00;'>Look we have told you, You cannot attack a Friendly Owned Private Planet!</div>\n";
                }
                else
                {
                    planetcombat ();
                }
            }
        }
        elseif ($command == "bom")
        {
            // Check to see if sure...
            if ($planetinfo['sells'] == "Y" && $sofa_on)
            {
                $l_planet_buy_link = "<a href=planet.php?planet_id=$planet_id&command=buy>" . $l_planet_buy_link ."</a>";
                $l_planet_buy = str_replace ("[buy]", $l_planet_buy_link, $l_planet_buy);
                echo "$l_planet_buy<br>";
            }
            else
            {
                echo "$l_planet_not_selling<br>";
            }

            $l_planet_att_link = "<a href=planet.php?planet_id=$planet_id&command=attac>" . $l_planet_att_link ."</a>";
            $l_planet_att = str_replace ("[attack]", $l_planet_att_link, $l_planet_att);
            $l_planet_scn_link="<a href=planet.php?planet_id=$planet_id&command=scan>" . $l_planet_scn_link ."</a>";
            $l_planet_scn = str_replace ("[scan]", $l_planet_scn_link, $l_planet_scn);
            echo "$l_planet_att<br>";
            echo "$l_planet_scn<br>";
            echo "<a href=planet.php?planet_id=$planet_id&command=bomb>$l_sofa</a><strong>$l_planet_att_sure</strong><br>";
        }
        elseif ($command == "bomb" && $sofa_on)
        {
            planetbombing ();
        }
        elseif ($command == "scan")
        {
            // Kami Multi Browser Window Attack Fix
            if (array_key_exists('planet_selected', $_SESSION) == false || $_SESSION['planet_selected'] != $planet_id)
            {
                adminlog($db, 57, "{$ip}|{$playerinfo['ship_id']}|Tried to Scan without clicking on the Planet.");
                echo "You need to Click on the planet first.<br><br>";
                bnt_planet_finish($isModalRequest);
                die ();
            }
            unset($_SESSION['planet_selected']);

            // Scan menu
            if ($playerinfo['turns'] < 1)
            {
                bnt_planet_render_card(
                    'Planet Scan',
                    'Insufficient Turns',
                    trim($l_plant_scn_turn),
                    bnt_planet_action_links_html(array(
                        array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                    ))
                );
                bnt_planet_finish($isModalRequest);
                die ();
            }

            // Determine per cent chance of success in scanning target ship - based on player's sensors and opponent's cloak
            $success = (10 - $ownerinfo['cloak'] / 2 + $playerinfo['sensors']) * 5;
            if ($success < 5)
            {
                $success = 5;
            }
            if ($success > 95)
            {
                $success = 95;
            }

            $roll = mt_rand (1, 100);
            if ($roll > $success)
            {
                // If scan fails - inform both player and target.
                bnt_planet_render_card(
                    'Planet Scan',
                    'Scan Failed',
                    'Sensors cannot get a fix on target. Planet scans are opposed by the defending pilot’s cloaking systems, so stronger Sensors improve your odds.',
                    bnt_planet_action_links_html(array(
                        array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                    ))
                );
                playerlog ($db, $ownerinfo['ship_id'], LOG_PLANET_SCAN_FAIL, "$planetinfo[name]|$playerinfo[sector]|$playerinfo[character_name]");
                bnt_planet_finish($isModalRequest);
                die ();
            }
            else
            {
                playerlog ($db, $ownerinfo['ship_id'], LOG_PLANET_SCAN, "$planetinfo[name]|$playerinfo[sector]|$playerinfo[character_name]");
                // Scramble results by scan error factor.
                $sc_error = SCAN_ERROR ($playerinfo['sensors'], $ownerinfo['cloak']);
                if (empty ($planetinfo['name']))
                {
                    $planetinfo['name'] = $l_unnamed;
                }

                $l_planet_scn_report = str_replace ("[name]", $planetinfo['name'], $l_planet_scn_report);
                $l_planet_scn_report = str_replace ("[owner]", $ownerinfo['character_name'], $l_planet_scn_report);
                echo "<section class='bnt-planet-card'>\n";
                echo "  <div class='bnt-planet-card__eyebrow'>Planet Scan</div>\n";
                echo "  <h3 class='bnt-planet-card__title'>Scan Report</h3>\n";
                echo "  <p class='bnt-planet-card__copy'>" . bnt_planet_escape(trim($l_planet_scn_report)) . "</p>\n";
                echo "<table>";
                echo "<tr><td>$l_commodities:</td><td></td>";
                echo "<tr><td>$l_organics:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_organics = NUMBER (round ($planetinfo['organics'] * $sc_error / 100));
                    echo "<td>$sc_planet_organics</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }

                echo "<tr><td>$l_ore:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_ore = NUMBER (round ($planetinfo['ore'] * $sc_error / 100));
                    echo "<td>$sc_planet_ore</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }

                echo "<tr><td>$l_goods:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_goods = NUMBER (round ($planetinfo['goods'] * $sc_error / 100));
                    echo "<td>$sc_planet_goods</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_energy:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_energy = NUMBER (round ($planetinfo['energy'] * $sc_error / 100));
                    echo "<td>$sc_planet_energy</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_colonists:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_colonists = NUMBER (round ($planetinfo['colonists'] * $sc_error / 100));
                    echo "<td>$sc_planet_colonists</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_credits:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_credits = NUMBER (round ($planetinfo['credits'] * $sc_error / 100));
                    echo "<td>$sc_planet_credits</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }

                echo "<tr><td>$l_defense:</td><td></td>";
                echo "<tr><td>$l_base:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    echo "<td>$planetinfo[base]</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }

                echo "<tr><td>$l_base $l_torps:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_base_torp = NUMBER (round ($planetinfo['torps'] * $sc_error / 100));
                    echo "<td>$sc_base_torp</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_fighters:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_planet_fighters = NUMBER (round ($planetinfo['fighters'] * $sc_error / 100));
                    echo "<td>$sc_planet_fighters</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_beams:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_beams = NUMBER (round ($ownerinfo['beams'] * $sc_error / 100));
                    echo "<td>$sc_beams</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_torp_launch:</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_torp_launchers = NUMBER (round ($ownerinfo['torp_launchers'] * $sc_error / 100));
                    echo "<td>$sc_torp_launchers</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "<tr><td>$l_shields</td>";
                $roll = mt_rand (1, 100);
                if ($roll < $success)
                {
                    $sc_shields = NUMBER (round ($ownerinfo['shields'] * $sc_error / 100));
                    echo "<td>$sc_shields</td></tr>";
                }
                else
                {
                    echo "<td>???</td></tr>";
                }
                echo "</table><br>";
//            $roll=mt_rand (1, 100);
//            if ($ownerinfo[sector] == $playerinfo[sector] && $ownerinfo[on_planet] == 'Y' && $roll < $success)
//            {
//               echo "<strong>$ownerinfo[character_name] $l_planet_ison</strong><br>";
//            }

                $res = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE on_planet = 'Y' and planet_id = $planet_id");
                db_op_result ($db, $res, __LINE__, __FILE__, $db_logging);

                while (!$res->EOF)
                {
                    $row = $res->fields;
                    $success = SCAN_SUCCESS ($playerinfo['sensors'], $row['cloak']);
                    if ($success < 5)
                    {
                        $success = 5;
                    }
                    if ($success > 95)
                    {
                        $success = 95;
                    }

                    $roll = mt_rand (1, 100);

                    if ($roll < $success)
                    {
                        echo "<strong>$row[character_name] $l_planet_ison</strong><br>";
                    }
                    $res->MoveNext();
                }
                echo bnt_planet_action_links_html(array(
                    array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Return To Planet', 'class' => 'bnt-planet-panel__action--primary'),
                ));
                echo "</section>\n";
            }
            $update = $db->Execute("UPDATE {$db->prefix}ships SET turns=turns-1, turns_used=turns_used+1 WHERE ship_id=$playerinfo[ship_id]");
            db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
        }
        elseif ($command == "capture" &&  $planetinfo['owner'] == 0)
        {
            echo "$l_planet_captured<br>";
            $update = $db->Execute("UPDATE {$db->prefix}planets SET corp=0, owner=$playerinfo[ship_id], base='N', defeated='N' WHERE planet_id=$planet_id");
            db_op_result ($db, $update, __LINE__, __FILE__, $db_logging);
            $ownership = calc_ownership ($playerinfo['sector']);
            $planetinfo['owner'] = $playerinfo['ship_id'];
            $planetinfo['base'] = 'N';
            $planetinfo['defeated'] = 'N';

            if (!empty($ownership))
            {
                echo "$ownership<p>";
            }

            if ($planetinfo['owner'] != 0)
            {
                gen_score( $planetinfo['owner'] );
            }

            if ($planetinfo['owner'] != 0)
            {
                $res = $db->Execute("SELECT character_name FROM {$db->prefix}ships WHERE ship_id=$planetinfo[owner]");
                db_op_result ($db, $res, __LINE__, __FILE__, $db_logging);
                $query = $res->fields;
                $planetowner = $query['character_name'];
            }
            else
            {
                $planetowner = "$l_planet_noone";
            }

            playerlog ($db, $playerinfo['ship_id'], LOG_PLANET_CAPTURED, "$planetinfo[colonists]|$planetinfo[credits]|$planetowner");
            bnt_planet_render_panel(
                $planetinfo,
                array(
                    'eyebrow' => 'Capture Successful',
                    'status' => 'Planet Secured',
                    'status_class' => 'owned',
                    'owner' => (string) $playerinfo['character_name'],
                    'copy' => 'This world is now under your control. You can land, move resources in and out, and start building it into a production and defense anchor for this sector.',
                    'hint' => 'Best next step: land on the planet or open the transfer screen so you can start stocking it with cargo, credits, or colonists.',
                    'actions' => array(
                        array('href' => "planet.php?planet_id=$planet_id", 'label' => 'Open Planet Controls', 'class' => 'bnt-planet-panel__action--primary'),
                        array('href' => "planet.php?planet_id=$planet_id&command=land", 'label' => 'Land On Planet'),
                        array('href' => 'main.php', 'label' => 'Back To Cockpit'),
                    ),
                )
            );
        }
        elseif ($command == "capture" &&  ($planetinfo['owner'] == 0 || $planetinfo['defeated'] == 'Y'))
        {
            echo "$l_planet_notdef<br>";
            $resx = $db->Execute("UPDATE {$db->prefix}planets SET defeated='N' WHERE planet_id=$planetinfo[planet_id]");
            db_op_result ($db, $resx, __LINE__, __FILE__, $db_logging);
        }
        else
        {
            echo "$l_command_no<br>";
        }
    }
}
else
{
    echo "$l_planet_none<p>";
}

if ($command != "")
{
    echo "<br><a href=planet.php?planet_id=$planet_id>$l_clickme</a> $l_toplanetmenu<br><br>";
}

$canUsePlanetServices = ($planetinfo['owner'] == $playerinfo['ship_id'])
    || ($planetinfo['corp'] == $playerinfo['team'] && $playerinfo['team'] > 0);

if ($canUsePlanetServices) {
    if ($allow_ibank)
    {
        bnt_planet_render_ops(
            'IGB Banking Terminal',
            'Access the in-game banking terminal for this planet to manage financial services, balances, and related account actions without leaving the sector.',
            array(
                array('href' => "igb.php?planet_id=$planet_id", 'label' => $l_igb_term, 'class' => 'bnt-planet-panel__action--primary'),
            )
        );
    }

    bnt_planet_render_ops(
        'Bounties',
        'Open the bounty office to place or review bounties tied to pilots and ongoing conflicts in the sector.',
        array(
            array('href' => 'bounty.php', 'label' => $l_by_placebounty, 'class' => 'bnt-planet-panel__action--danger'),
        )
    );
}

echo "</div>\n";
if (!$isModalRequest) {
    bnt_planet_render_modal_shell();
}
bnt_planet_finish($isModalRequest);
?>

<?php
// Blacknova Traders
// File: map.php — Interactive galaxy map and route planner

include "config/config.php";
updatecookie();

load_languages($db, $lang, array('main', 'common', 'global_includes', 'global_funcs', 'footer'), $langvars, $db_logging);

$title      = 'Galaxy Map';
$body_class = 'map';
include "header.php";

if (checklogin()) {
    die();
}

// ── Player info ──────────────────────────────────────────────────────────────
$res = $db->Execute("SELECT * FROM {$db->prefix}ships WHERE email='$username'");
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
$playerinfo    = $res->fields;
$current_sector = (int)$playerinfo['sector'];

// ── All sectors (id, zone_id, port_type, beacon, angle1, angle2, distance) ──
$sectors = [];
$res = $db->Execute(
    "SELECT sector_id, zone_id, port_type, beacon, angle1, angle2, distance
     FROM {$db->prefix}universe
     ORDER BY sector_id ASC"
);
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
while (!$res->EOF) {
    $sectors[] = [
        'id'        => (int)$res->fields['sector_id'],
        'zone_id'   => (int)$res->fields['zone_id'],
        'port_type' => (string)$res->fields['port_type'],
        'beacon'    => $res->fields['beacon'] !== null ? (string)$res->fields['beacon'] : null,
        'angle1'    => (float)$res->fields['angle1'],
        'angle2'    => (float)$res->fields['angle2'],
        'distance'  => (float)$res->fields['distance'],
    ];
    $res->MoveNext();
}

// ── All warp links ───────────────────────────────────────────────────────────
$links = [];
$res = $db->Execute("SELECT link_start, link_dest FROM {$db->prefix}links");
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
while (!$res->EOF) {
    $links[] = [(int)$res->fields['link_start'], (int)$res->fields['link_dest']];
    $res->MoveNext();
}

// ── Explored sector IDs for this player ─────────────────────────────────────
$explored = [];
$ship_id = (int)$playerinfo['ship_id'];
$res = $db->Execute(
    "SELECT DISTINCT sector_id FROM {$db->prefix}movement_log WHERE ship_id=$ship_id"
);
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
while (!$res->EOF) {
    $explored[] = (int)$res->fields['sector_id'];
    $res->MoveNext();
}

// ── Sectors adjacent (warp-reachable) from current sector ───────────────────
$adjacent = [];
$res = $db->Execute(
    "SELECT link_dest FROM {$db->prefix}links WHERE link_start=$current_sector"
);
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
while (!$res->EOF) {
    $adjacent[] = (int)$res->fields['link_dest'];
    $res->MoveNext();
}

// ── Zone names ───────────────────────────────────────────────────────────────
$zones = [];
$res = $db->Execute("SELECT zone_id, zone_name FROM {$db->prefix}zones ORDER BY zone_id ASC");
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
while (!$res->EOF) {
    $zones[(int)$res->fields['zone_id']] = (string)$res->fields['zone_name'];
    $res->MoveNext();
}

// ── Preset destination from query string ─────────────────────────────────────
$preset_dest = (isset($_GET['to']) && ctype_digit((string)$_GET['to'])) ? (int)$_GET['to'] : null;
?>

<div class="map-page">

<div class="map-toolbar">
  <div class="map-toolbar__left">
    <input  type="number" id="map-jump-input" class="map-input" placeholder="Sector #" min="1" max="<?php echo (int)$sector_max; ?>">
    <button id="map-jump-btn"  class="map-btn">Jump</button>
    <button id="map-path-btn"  class="map-btn map-btn--cyan">Find Path</button>
  </div>
  <div class="map-toolbar__filters">
    <button class="map-toggle map-toggle--active" data-filter="links">Links</button>
    <button class="map-toggle map-toggle--active" data-filter="explored">Explored</button>
    <button class="map-toggle map-toggle--active" data-filter="unknown">Unknown</button>
    <button class="map-toggle map-toggle--active" data-filter="ports">Ports</button>
  </div>
  <div class="map-toolbar__zoom">
    <button id="map-zoom-in"  class="map-btn map-btn--icon" title="Zoom in">+</button>
    <button id="map-zoom-out" class="map-btn map-btn--icon" title="Zoom out">−</button>
    <button id="map-zoom-fit" class="map-btn map-btn--icon" title="Fit to view">⊙</button>
  </div>
  <div class="map-toolbar__hint">Click = select &middot; Right-click = waypoint &middot; Drag = pan &middot; Scroll = zoom</div>
</div>

<div class="map-main">
  <div class="map-canvas-wrap" id="map-canvas-wrap">
    <canvas id="galaxy-canvas"></canvas>
    <div class="map-legend">
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#f59e0b"></span> Ore</div>
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#00ff88"></span> Organics</div>
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#00eeff"></span> Goods</div>
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#3b82f6"></span> Energy</div>
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#bf5fff"></span> Special</div>
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#4e7898"></span> None</div>
      <div class="map-legend__row"><span class="map-legend__dot" style="background:#1e3858"></span> Unknown</div>
    </div>
  </div>

  <div class="map-sidebar" id="map-sidebar">

    <!-- Navigation Computer -->
    <div class="map-panel" id="panel-navcomp">
      <div class="map-panel__header">
        <span class="map-panel__icon">&#x2316;</span>
        Navigation Computer
      </div>
      <div class="map-panel__body">
        <div class="map-navcomp__endpoints">
          <div class="map-navcomp__ep">
            <span class="map-navcomp__ep-label">FROM</span>
            <span class="map-navcomp__ep-val" id="nc-from"><?php echo $current_sector; ?></span>
          </div>
          <div class="map-navcomp__ep-arrow">&#x2192;</div>
          <div class="map-navcomp__ep">
            <span class="map-navcomp__ep-label">TO</span>
            <span class="map-navcomp__ep-val" id="nc-to">?</span>
          </div>
        </div>
        <div id="nc-result" class="map-navcomp__result map-navcomp__result--empty">
          Select a sector to plot a route
        </div>
        <div id="nc-path-row" class="map-navcomp__path" style="display:none"></div>
        <a href="navcomp.php" class="map-btn map-btn--sm map-btn--outline" style="margin-top:8px;display:inline-block">Full NavComp</a>
      </div>
    </div>

    <!-- Sector Intelligence -->
    <div class="map-panel" id="panel-sector">
      <div class="map-panel__header">
        <span class="map-panel__icon">&#x25CE;</span>
        Sector Intelligence
      </div>
      <div class="map-panel__body" id="sector-info-body">
        <div class="sector-info__empty">Click a sector on the map</div>
      </div>
    </div>

    <!-- Route Planner -->
    <div class="map-panel" id="panel-route">
      <div class="map-panel__header">
        <span class="map-panel__icon">&#x2B62;</span>
        Route Planner
        <span class="map-panel__badge" id="route-count">0</span>
      </div>
      <div class="map-panel__body">
        <div id="route-waypoints" class="map-route__list">
          <div class="map-route__empty">Right-click sectors to add waypoints</div>
        </div>
        <div class="map-route__actions">
          <button id="route-clear-btn" class="map-btn map-btn--sm map-btn--danger">Clear All</button>
          <a id="route-trade-link" href="traderoute.php" class="map-btn map-btn--sm map-btn--green" style="display:none">Plan Trade Route</a>
        </div>
      </div>
    </div>

  </div>
</div>
</div>

<script>
// ============================================================
//  MAP DATA  (PHP → JS)
// ============================================================
const MAP_DATA = <?php echo json_encode([
    'sectors'        => $sectors,
    'links'          => $links,
    'explored'       => $explored,
    'adjacent'       => $adjacent,
    'current_sector' => $current_sector,
    'zones'          => $zones,
], JSON_UNESCAPED_UNICODE); ?>;

<?php if ($preset_dest !== null): ?>
const MAP_PRESET_DEST = <?php echo $preset_dest; ?>;
<?php else: ?>
const MAP_PRESET_DEST = null;
<?php endif; ?>

// ============================================================
//  GALAXY MAP — Pure vanilla JS canvas renderer
// ============================================================
(function () {
'use strict';

// ── Constants ───────────────────────────────────────────────
const PORT_COLORS = {
    ore:       '#f59e0b',
    organics:  '#00ff88',
    goods:     '#00eeff',
    energy:    '#3b82f6',
    special:   '#bf5fff',
    none:      '#4e7898',
};
const COLOR_UNKNOWN  = '#1e3858';
const COLOR_CURRENT  = '#00eeff';
const COLOR_SELECTED = '#bf5fff';
const COLOR_PATH     = '#00eeff';
const COLOR_ROUTE    = '#00ff88';
const COLOR_LINK     = 'rgba(30,56,88,0.55)';

// ── State ────────────────────────────────────────────────────
let canvas, ctx, wrap;
let vpX = 0, vpY = 0;          // viewport pan offset (CSS px)
let scale = 1;                  // zoom level
const BASE_SCALE = 3.5;
const CENTER_X   = 800;
const CENTER_Y   = 600;

let animTick     = 0;
let selectedId   = null;
let navPath      = null;        // array of sector IDs from AJAX
let waypoints    = [];          // route planner
let filters      = { links: true, explored: true, unknown: true, ports: true };

let isDragging   = false;
let dragStartX   = 0, dragStartY   = 0;
let dragVpStartX = 0, dragVpStartY = 0;
let mouseX = 0, mouseY = 0;     // CSS px, for hover
let hoverDirty   = false;
let hoveredId    = null;

// Pre-processed sector positions in world-space (logical px before pan/zoom)
const sectorMap  = new Map();   // id → {id, x, y, port_type, zone_id, beacon, explored, adjacent}
const adjacentSet = new Set(MAP_DATA.adjacent);
const exploredSet = new Set(MAP_DATA.explored);

// ── Build sector world positions ────────────────────────────
MAP_DATA.sectors.forEach(s => {
    const angle = (s.angle1 / 90) * Math.PI;
    const x = CENTER_X + Math.cos(angle) * s.distance * BASE_SCALE;
    const y = CENTER_Y + Math.sin(angle) * s.distance * BASE_SCALE;
    sectorMap.set(s.id, {
        id:        s.id,
        x, y,
        port_type: s.port_type,
        zone_id:   s.zone_id,
        beacon:    s.beacon,
        explored:  exploredSet.has(s.id),
        adjacent:  adjacentSet.has(s.id),
    });
});

// ── Coordinate helpers ───────────────────────────────────────
function worldToCanvas(wx, wy) {
    return {
        x: wx * scale + vpX,
        y: wy * scale + vpY,
    };
}
function canvasToWorld(cx, cy) {
    return {
        x: (cx - vpX) / scale,
        y: (cy - vpY) / scale,
    };
}

// ── Fit-to-view ──────────────────────────────────────────────
function fitToView() {
    if (sectorMap.size === 0) return;
    let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
    sectorMap.forEach(s => {
        if (s.x < minX) minX = s.x;
        if (s.x > maxX) maxX = s.x;
        if (s.y < minY) minY = s.y;
        if (s.y > maxY) maxY = s.y;
    });
    const padX = (maxX - minX) * 0.08 + 60;
    const padY = (maxY - minY) * 0.08 + 60;
    const cw = wrap.offsetWidth;
    const ch = wrap.offsetHeight;
    const scaleX = cw / (maxX - minX + padX * 2);
    const scaleY = ch / (maxY - minY + padY * 2);
    scale = Math.min(scaleX, scaleY, 3.0);
    vpX = cw / 2 - ((minX + maxX) / 2) * scale;
    vpY = ch / 2 - ((minY + maxY) / 2) * scale;
}

// ── Center on a specific sector ──────────────────────────────
function centerOnSector(id) {
    const s = sectorMap.get(id);
    if (!s) return;
    const cw = wrap.offsetWidth;
    const ch = wrap.offsetHeight;
    vpX = cw / 2 - s.x * scale;
    vpY = ch / 2 - s.y * scale;
}

// ── Hit detection ────────────────────────────────────────────
function hitTest(cssPx, cssPy) {
    const threshold = Math.max(14 / scale, 8);
    let closest = null, closestDist = Infinity;
    const wPos = canvasToWorld(cssPx, cssPy);
    sectorMap.forEach(s => {
        const dx = s.x - wPos.x;
        const dy = s.y - wPos.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < threshold && dist < closestDist) {
            closestDist = dist;
            closest = s;
        }
    });
    return closest;
}

// ── DPI-aware canvas resize ──────────────────────────────────
function resizeCanvas() {
    const dpr = window.devicePixelRatio || 1;
    const w   = wrap.offsetWidth;
    const h   = wrap.offsetHeight;
    canvas.width  = w * dpr;
    canvas.height = h * dpr;
    canvas.style.width  = w + 'px';
    canvas.style.height = h + 'px';
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
}

// ── Draw one frame ────────────────────────────────────────────
function draw() {
    const W = wrap.offsetWidth;
    const H = wrap.offsetHeight;
    ctx.clearRect(0, 0, W, H);

    // ── Links ──────────────────────────────────────────────
    if (filters.links) {
        ctx.save();
        ctx.strokeStyle = COLOR_LINK;
        ctx.lineWidth   = 0.8;
        ctx.globalAlpha = 1;
        ctx.beginPath();
        MAP_DATA.links.forEach(([s, d]) => {
            const a = sectorMap.get(s);
            const b = sectorMap.get(d);
            if (!a || !b) return;
            const ca = worldToCanvas(a.x, a.y);
            const cb = worldToCanvas(b.x, b.y);
            ctx.moveTo(ca.x, ca.y);
            ctx.lineTo(cb.x, cb.y);
        });
        ctx.stroke();
        ctx.restore();
    }

    // ── Nav path (animated dashed cyan) ───────────────────
    if (navPath && navPath.length >= 2) {
        ctx.save();
        ctx.strokeStyle = COLOR_PATH;
        ctx.lineWidth   = 2;
        ctx.globalAlpha = 0.85;
        ctx.setLineDash([8, 5]);
        ctx.lineDashOffset = -(animTick * 0.3);
        ctx.beginPath();
        navPath.forEach((id, i) => {
            const s = sectorMap.get(id);
            if (!s) return;
            const c = worldToCanvas(s.x, s.y);
            if (i === 0) ctx.moveTo(c.x, c.y);
            else         ctx.lineTo(c.x, c.y);
        });
        ctx.stroke();
        ctx.setLineDash([]);
        ctx.restore();
    }

    // ── Route planner (dashed green) ──────────────────────
    if (waypoints.length >= 2) {
        ctx.save();
        ctx.strokeStyle = COLOR_ROUTE;
        ctx.lineWidth   = 2;
        ctx.globalAlpha = 0.70;
        ctx.setLineDash([6, 6]);
        ctx.lineDashOffset = -(animTick * 0.15);
        ctx.beginPath();
        waypoints.forEach((id, i) => {
            const s = sectorMap.get(id);
            if (!s) return;
            const c = worldToCanvas(s.x, s.y);
            if (i === 0) ctx.moveTo(c.x, c.y);
            else         ctx.lineTo(c.x, c.y);
        });
        ctx.stroke();
        ctx.setLineDash([]);
        ctx.restore();
    }

    // ── Sectors ────────────────────────────────────────────
    const showExplored = filters.explored;
    const showUnknown  = filters.unknown;
    const showPorts    = filters.ports;

    sectorMap.forEach(s => {
        const isExplored = s.explored;
        if (isExplored && !showExplored) return;
        if (!isExplored && !showUnknown)  return;

        const c     = worldToCanvas(s.x, s.y);
        const isCur = s.id === MAP_DATA.current_sector;
        const isSel = s.id === selectedId;
        const isWp  = waypoints.includes(s.id);
        const isHov = s.id === hoveredId;

        let r = (s.port_type === 'special') ? 7 : 5;
        if (scale < 0.4) r = Math.max(2, r * scale * 2.5);

        const color = isExplored ? (PORT_COLORS[s.port_type] || PORT_COLORS.none) : COLOR_UNKNOWN;

        // ── Glow rings behind dot (selected / current / waypoint) ──
        if (isCur) {
            // Pulsing cyan ring
            const pulse = 0.55 + 0.45 * Math.sin(animTick * 0.07);
            ctx.save();
            ctx.beginPath();
            ctx.arc(c.x, c.y, r + 5 + 3 * pulse, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(0,238,255,' + (0.35 * pulse + 0.15) + ')';
            ctx.lineWidth = 2;
            ctx.stroke();
            ctx.restore();
        }
        if (isSel) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(c.x, c.y, r + 4, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(191,95,255,0.80)';
            ctx.lineWidth   = 2;
            ctx.stroke();
            ctx.restore();
        }
        if (isWp) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(c.x, c.y, r + 4, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(0,255,136,0.70)';
            ctx.lineWidth   = 1.5;
            ctx.stroke();
            ctx.restore();
        }
        if (isHov && !isSel && !isCur) {
            ctx.save();
            ctx.beginPath();
            ctx.arc(c.x, c.y, r + 3, 0, Math.PI * 2);
            ctx.strokeStyle = 'rgba(255,255,255,0.30)';
            ctx.lineWidth   = 1;
            ctx.stroke();
            ctx.restore();
        }

        // ── Sector dot ────────────────────────────────────
        ctx.beginPath();
        ctx.arc(c.x, c.y, r, 0, Math.PI * 2);
        ctx.fillStyle = color;
        ctx.fill();

        // ── Port accent (inner highlight if explored+port) ─
        if (showPorts && isExplored && s.port_type !== 'none' && scale > 0.6) {
            ctx.beginPath();
            ctx.arc(c.x, c.y, r * 0.45, 0, Math.PI * 2);
            ctx.fillStyle = 'rgba(255,255,255,0.22)';
            ctx.fill();
        }

        // ── Sector label (only when zoomed in enough) ─────
        if (scale > 1.4 && isExplored) {
            ctx.save();
            ctx.font = 'bold ' + Math.round(9 * Math.min(scale * 0.55, 1.2)) + 'px "Orbitron", monospace';
            ctx.fillStyle = isSel ? '#bf5fff' : (isCur ? '#00eeff' : 'rgba(200,220,240,0.75)');
            ctx.textAlign  = 'center';
            ctx.textBaseline = 'top';
            ctx.fillText(String(s.id), c.x, c.y + r + 2);
            ctx.restore();
        }
    });
}

// ── RAF loop ─────────────────────────────────────────────────
function loop() {
    animTick++;

    // Throttled hover detection
    if (hoverDirty) {
        const hit = hitTest(mouseX, mouseY);
        hoveredId  = hit ? hit.id : null;
        hoverDirty = false;
    }

    draw();
    requestAnimationFrame(loop);
}

// ── Navigation Computer ──────────────────────────────────────
let ncPending = false;

function updateNavComp(toId) {
    if (toId == null) return;
    document.getElementById('nc-to').textContent = toId;
    const fromId = MAP_DATA.current_sector;
    if (fromId === toId) {
        showPath([fromId], 0);
        return;
    }
    if (ncPending) return;
    ncPending = true;
    document.getElementById('nc-result').textContent  = 'Calculating…';
    document.getElementById('nc-result').className    = 'map-navcomp__result';
    document.getElementById('nc-path-row').style.display = 'none';

    fetch('map_path.php?from=' + fromId + '&to=' + toId)
        .then(r => r.json())
        .then(data => {
            ncPending = false;
            if (data.path) {
                showPath(data.path, data.hops);
            } else {
                navPath = null;
                document.getElementById('nc-result').textContent = 'No route found';
                document.getElementById('nc-result').className   = 'map-navcomp__result map-navcomp__result--error';
                document.getElementById('nc-path-row').style.display = 'none';
            }
        })
        .catch(() => {
            ncPending = false;
            document.getElementById('nc-result').textContent = 'Error contacting server';
            document.getElementById('nc-result').className   = 'map-navcomp__result map-navcomp__result--error';
        });
}

function showPath(path, hops) {
    navPath = path;
    const resultEl  = document.getElementById('nc-result');
    const pathRowEl = document.getElementById('nc-path-row');

    resultEl.textContent = hops + ' hop' + (hops !== 1 ? 's' : '');
    resultEl.className   = 'map-navcomp__result map-navcomp__result--ok';

    // Build hop chain: 1 › 42 › 87
    pathRowEl.innerHTML = '';
    path.forEach((id, i) => {
        const span = document.createElement('span');
        span.className   = 'nc-hop';
        span.textContent = id;
        span.dataset.id  = id;
        span.addEventListener('click', () => selectSector(id, true));
        pathRowEl.appendChild(span);
        if (i < path.length - 1) {
            const arr = document.createElement('span');
            arr.className   = 'nc-arrow';
            arr.textContent = ' › ';
            pathRowEl.appendChild(arr);
        }
    });
    pathRowEl.style.display = 'flex';
}

// ── Sector info panel ─────────────────────────────────────────
function updateSectorPanel(s) {
    const body    = document.getElementById('sector-info-body');
    const zoneName = MAP_DATA.zones[s.zone_id] || ('Zone ' + s.zone_id);
    const portColor = PORT_COLORS[s.port_type] || PORT_COLORS.none;
    const isAdj    = s.adjacent;
    const isExpl   = s.explored;
    const isWp     = waypoints.includes(s.id);

    let html = '<div class="sector-info">';
    html += '<div class="sector-info__row sector-info__id">';
    html += '<span class="sector-info__label">Sector</span>';
    html += '<span class="sector-info__val sector-info__val--bright">#' + s.id + '</span>';
    html += '</div>';

    if (s.beacon) {
        html += '<div class="sector-info__row">';
        html += '<span class="sector-info__label">Beacon</span>';
        html += '<span class="sector-info__val">' + escHtml(s.beacon) + '</span>';
        html += '</div>';
    }

    html += '<div class="sector-info__row">';
    html += '<span class="sector-info__label">Port</span>';
    html += '<span class="sector-info__val" style="color:' + portColor + '">' + cap(s.port_type) + '</span>';
    html += '</div>';

    html += '<div class="sector-info__row">';
    html += '<span class="sector-info__label">Zone</span>';
    html += '<span class="sector-info__val">' + escHtml(zoneName) + '</span>';
    html += '</div>';

    html += '<div class="sector-info__badges">';
    if (isExpl) {
        html += '<span class="sector-info__badge sector-info__badge--explored">Explored</span>';
    } else {
        html += '<span class="sector-info__badge sector-info__badge--unknown">Unknown</span>';
    }
    if (isAdj) {
        html += '<span class="sector-info__badge sector-info__badge--adj">Adjacent</span>';
    }
    html += '</div>';

    html += '<div class="sector-info__actions">';
    if (isAdj) {
        html += '<a href="move.php?sector=' + s.id + '" class="map-btn map-btn--sm map-btn--warp">Warp Here</a> ';
    }
    html += '<a href="lrscan.php?sector=' + s.id + '" class="map-btn map-btn--sm" data-scan-sector="' + s.id + '">Scan</a> ';
    html += '<button onclick="addWaypoint(' + s.id + ')" class="map-btn map-btn--sm map-btn--green">'
         +  (isWp ? 'Remove WP' : 'Add to Route')
         + '</button>';
    html += '</div>';
    html += '</div>';

    body.innerHTML = html;
}

function escHtml(str) {
    if (!str) return '';
    return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
function cap(str) {
    if (!str) return '';
    return str.charAt(0).toUpperCase() + str.slice(1);
}

// ── Sector selection ──────────────────────────────────────────
function selectSector(id, pan) {
    const s = sectorMap.get(id);
    if (!s) return;
    selectedId = id;
    if (pan) centerOnSector(id);
    updateSectorPanel(s);
    updateNavComp(id);
}

// ── Route planner ─────────────────────────────────────────────
function addWaypoint(id) {
    const idx = waypoints.indexOf(id);
    if (idx !== -1) {
        waypoints.splice(idx, 1);
    } else {
        waypoints.push(id);
    }
    renderWaypointList();
    // Refresh sector panel if open
    if (selectedId === id) {
        const s = sectorMap.get(id);
        if (s) updateSectorPanel(s);
    }
}

function renderWaypointList() {
    const container = document.getElementById('route-waypoints');
    const countEl   = document.getElementById('route-count');
    const tradeLink = document.getElementById('route-trade-link');

    countEl.textContent = waypoints.length;

    if (waypoints.length === 0) {
        container.innerHTML = '<div class="map-route__empty">Right-click sectors to add waypoints</div>';
        tradeLink.style.display = 'none';
        return;
    }

    let html = '';
    waypoints.forEach((id, i) => {
        const s = sectorMap.get(id);
        const portColor = s ? (PORT_COLORS[s.port_type] || PORT_COLORS.none) : '#4e7898';
        html += '<div class="map-waypoint">';
        html += '<span class="map-waypoint__idx">' + (i + 1) + '</span>';
        html += '<span class="map-waypoint__dot" style="background:' + portColor + '"></span>';
        html += '<span class="map-waypoint__id">' + id + '</span>';
        html += '<button class="map-waypoint__remove" onclick="removeWaypoint(' + i + ')" title="Remove">&#x2715;</button>';
        html += '</div>';
    });
    container.innerHTML = html;
    tradeLink.style.display = 'inline-block';

    // Build trade route link with src/dst
    if (waypoints.length >= 2) {
        tradeLink.href = 'traderoute.php?src=' + waypoints[0] + '&dst=' + waypoints[waypoints.length - 1];
    } else {
        tradeLink.href = 'traderoute.php';
    }
}

// Exposed to onclick handlers in dynamic HTML
window.addWaypoint    = addWaypoint;
window.removeWaypoint = function(idx) {
    waypoints.splice(idx, 1);
    renderWaypointList();
};

// ── Toolbar: Jump / Find Path ─────────────────────────────────
function jumpToSector(id) {
    if (!sectorMap.has(id)) return;
    selectSector(id, true);
}

// ── Event listeners ───────────────────────────────────────────
function attachEvents() {
    // Mouse wheel zoom
    canvas.addEventListener('wheel', e => {
        e.preventDefault();
        const rect   = canvas.getBoundingClientRect();
        const mx     = e.clientX - rect.left;
        const my     = e.clientY - rect.top;
        const factor = e.deltaY < 0 ? 1.12 : 0.89;
        const before = canvasToWorld(mx, my);
        scale = Math.max(0.08, Math.min(12, scale * factor));
        const after  = worldToCanvas(before.x, before.y);
        vpX += mx - after.x;
        vpY += my - after.y;
    }, { passive: false });

    // Pan
    canvas.addEventListener('mousedown', e => {
        if (e.button !== 0) return;
        isDragging   = true;
        dragStartX   = e.clientX;
        dragStartY   = e.clientY;
        dragVpStartX = vpX;
        dragVpStartY = vpY;
        canvas.style.cursor = 'grabbing';
    });
    window.addEventListener('mousemove', e => {
        const rect = canvas.getBoundingClientRect();
        mouseX = e.clientX - rect.left;
        mouseY = e.clientY - rect.top;
        hoverDirty = true;

        if (!isDragging) return;
        vpX = dragVpStartX + (e.clientX - dragStartX);
        vpY = dragVpStartY + (e.clientY - dragStartY);
    });
    window.addEventListener('mouseup', e => {
        if (isDragging) {
            isDragging = false;
            canvas.style.cursor = 'crosshair';
        }
    });

    // Click — select sector
    canvas.addEventListener('click', e => {
        if (Math.abs(e.clientX - dragStartX) > 4 || Math.abs(e.clientY - dragStartY) > 4) return;
        const rect = canvas.getBoundingClientRect();
        const hit  = hitTest(e.clientX - rect.left, e.clientY - rect.top);
        if (hit) {
            selectSector(hit.id, false);
        } else {
            selectedId = null;
            navPath    = null;
            document.getElementById('nc-to').textContent = '?';
            document.getElementById('nc-result').textContent = 'Select a sector to plot a route';
            document.getElementById('nc-result').className   = 'map-navcomp__result map-navcomp__result--empty';
            document.getElementById('nc-path-row').style.display = 'none';
            document.getElementById('sector-info-body').innerHTML = '<div class="sector-info__empty">Click a sector on the map</div>';
        }
    });

    // Right-click — add waypoint
    canvas.addEventListener('contextmenu', e => {
        e.preventDefault();
        const rect = canvas.getBoundingClientRect();
        const hit  = hitTest(e.clientX - rect.left, e.clientY - rect.top);
        if (hit) addWaypoint(hit.id);
    });

    // Touch — basic pan + tap
    let touchStartX = 0, touchStartY = 0;
    let lastTouchDist = 0;
    canvas.addEventListener('touchstart', e => {
        if (e.touches.length === 1) {
            touchStartX  = e.touches[0].clientX;
            touchStartY  = e.touches[0].clientY;
            dragVpStartX = vpX;
            dragVpStartY = vpY;
        } else if (e.touches.length === 2) {
            const dx = e.touches[0].clientX - e.touches[1].clientX;
            const dy = e.touches[0].clientY - e.touches[1].clientY;
            lastTouchDist = Math.sqrt(dx*dx + dy*dy);
        }
    }, { passive: true });
    canvas.addEventListener('touchmove', e => {
        e.preventDefault();
        if (e.touches.length === 1) {
            vpX = dragVpStartX + (e.touches[0].clientX - touchStartX);
            vpY = dragVpStartY + (e.touches[0].clientY - touchStartY);
        } else if (e.touches.length === 2) {
            const dx   = e.touches[0].clientX - e.touches[1].clientX;
            const dy   = e.touches[0].clientY - e.touches[1].clientY;
            const dist = Math.sqrt(dx*dx + dy*dy);
            if (lastTouchDist > 0) {
                const midX = (e.touches[0].clientX + e.touches[1].clientX) / 2;
                const midY = (e.touches[0].clientY + e.touches[1].clientY) / 2;
                const rect = canvas.getBoundingClientRect();
                const mx   = midX - rect.left;
                const my   = midY - rect.top;
                const factor = dist / lastTouchDist;
                const before = canvasToWorld(mx, my);
                scale = Math.max(0.08, Math.min(12, scale * factor));
                const after = worldToCanvas(before.x, before.y);
                vpX += mx - after.x;
                vpY += my - after.y;
            }
            lastTouchDist = dist;
        }
    }, { passive: false });
    canvas.addEventListener('touchend', e => {
        if (e.changedTouches.length === 1) {
            const dx = e.changedTouches[0].clientX - touchStartX;
            const dy = e.changedTouches[0].clientY - touchStartY;
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) {
                const rect = canvas.getBoundingClientRect();
                const hit  = hitTest(
                    e.changedTouches[0].clientX - rect.left,
                    e.changedTouches[0].clientY - rect.top
                );
                if (hit) selectSector(hit.id, false);
            }
        }
    }, { passive: true });

    // Keyboard navigation
    window.addEventListener('keydown', e => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;
        const PAN_STEP = 50;
        switch (e.key) {
            case 'ArrowLeft':  vpX += PAN_STEP; break;
            case 'ArrowRight': vpX -= PAN_STEP; break;
            case 'ArrowUp':    vpY += PAN_STEP; break;
            case 'ArrowDown':  vpY -= PAN_STEP; break;
            case '+': case '=': scale = Math.min(12, scale * 1.15); break;
            case '-': case '_': scale = Math.max(0.08, scale / 1.15); break;
            case 'Escape':
                selectedId = null; navPath = null;
                document.getElementById('nc-to').textContent       = '?';
                document.getElementById('nc-result').textContent   = 'Select a sector to plot a route';
                document.getElementById('nc-result').className     = 'map-navcomp__result map-navcomp__result--empty';
                document.getElementById('nc-path-row').style.display = 'none';
                document.getElementById('sector-info-body').innerHTML = '<div class="sector-info__empty">Click a sector on the map</div>';
                break;
            default: return;
        }
        e.preventDefault();
    });

    // Resize
    window.addEventListener('resize', () => {
        resizeCanvas();
        // Don't re-fit: user may have panned — just resize canvas
    });

    // Toolbar buttons
    document.getElementById('map-zoom-in').addEventListener('click', () => {
        scale = Math.min(12, scale * 1.2);
    });
    document.getElementById('map-zoom-out').addEventListener('click', () => {
        scale = Math.max(0.08, scale / 1.2);
    });
    document.getElementById('map-zoom-fit').addEventListener('click', fitToView);

    document.getElementById('map-jump-btn').addEventListener('click', () => {
        const v = parseInt(document.getElementById('map-jump-input').value, 10);
        if (!isNaN(v) && sectorMap.has(v)) jumpToSector(v);
    });
    document.getElementById('map-jump-input').addEventListener('keydown', e => {
        if (e.key === 'Enter') document.getElementById('map-jump-btn').click();
    });
    document.getElementById('map-path-btn').addEventListener('click', () => {
        const v = parseInt(document.getElementById('map-jump-input').value, 10);
        if (!isNaN(v) && sectorMap.has(v)) {
            selectSector(v, true);
        }
    });

    document.getElementById('route-clear-btn').addEventListener('click', () => {
        waypoints = [];
        renderWaypointList();
    });

    // Filter toggles
    document.querySelectorAll('.map-toggle').forEach(btn => {
        btn.addEventListener('click', () => {
            const f = btn.dataset.filter;
            filters[f] = !filters[f];
            btn.classList.toggle('map-toggle--active', filters[f]);
        });
    });
}

// ── Init ──────────────────────────────────────────────────────
function init() {
    wrap   = document.getElementById('map-canvas-wrap');
    canvas = document.getElementById('galaxy-canvas');
    ctx    = canvas.getContext('2d');

    resizeCanvas();
    fitToView();
    attachEvents();

    // Center on player's current sector immediately
    centerOnSector(MAP_DATA.current_sector);

    renderWaypointList();
    requestAnimationFrame(loop);

    // Handle preset destination from PHP
    if (MAP_PRESET_DEST !== null && sectorMap.has(MAP_PRESET_DEST)) {
        selectSector(MAP_PRESET_DEST, true);
    }
}

// Kick off after DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

}());
</script>

<?php
TEXT_GOTOMAIN();
include "footer.php";
?>

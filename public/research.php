<?php
// File: research.php

include "config/config.php";
updatecookie();

load_languages($db, $lang, array('common', 'global_includes'), $langvars, $db_logging);

$body_class = 'research';
$title = 'Research';

if (checklogin()) {
    die();
}

$viewerRes = $db->Execute("SELECT ship_id, character_name, credits FROM {$db->prefix}ships WHERE email=? LIMIT 1", array($username));
db_op_result($db, $viewerRes, __LINE__, __FILE__, $db_logging);
$playerinfo = $viewerRes->fields;
$shipId = (int) $playerinfo['ship_id'];

$flash = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    bnt_require_csrf();
    $researchKey = trim((string) ($_POST['research_key'] ?? ''));
    if ($researchKey !== '') {
        $reason = '';
        if (bnt_research_start($shipId, $researchKey, $reason)) {
            $definition = bnt_research_definitions()[$researchKey];
            $flash = array(
                'type' => 'success',
                'message' => 'Research started: ' . $definition['title'] . '. Completion time: ' . bnt_research_duration_label((int) $definition['duration_seconds']),
            );
        } else {
            $flash = array(
                'type' => 'error',
                'message' => $reason !== '' ? $reason : 'Unable to start research.',
            );
        }
    }
}

bnt_research_sync_ship($shipId);
$playerRes = $db->Execute("SELECT credits FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1", array($shipId));
db_op_result($db, $playerRes, __LINE__, __FILE__, $db_logging);
if ($playerRes && !$playerRes->EOF) {
    $playerinfo['credits'] = (int) $playerRes->fields['credits'];
}

$activeResearch = bnt_research_get_active($shipId);
$researchRows = bnt_research_get_all($shipId);
$trackSummary = bnt_research_track_summary($shipId);

$rowsByTrack = array();
foreach ($researchRows as $row) {
    $rowsByTrack[$row['track']][] = $row;
}

include "header.php";
?>
<style>
.rs-shell {
  width: min(1120px, calc(100% - 24px));
  margin: 16px auto 28px;
  color: #dbefff;
}
.rs-hero {
  padding: 24px 28px;
  margin-bottom: 18px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: linear-gradient(135deg, rgba(4,15,30,0.98), rgba(8,26,50,0.96));
  box-shadow: 0 10px 36px rgba(0,0,0,0.42);
}
.rs-eyebrow {
  color: #7edfff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.rs-title {
  margin: 0 0 6px;
  font-size: 32px;
  color: #f2fbff;
}
.rs-copy {
  color: rgba(220, 238, 248, 0.9);
  line-height: 1.6;
}
.rs-summary {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 18px;
}
.rs-summary__item {
  min-width: 140px;
  border: 1px solid rgba(0, 238, 255, 0.1);
  background: rgba(5, 16, 29, 0.96);
  padding: 12px 14px;
}
.rs-summary__label {
  display: block;
  margin-bottom: 5px;
  color: rgba(122, 176, 204, 0.92);
  font-size: 10px;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}
.rs-summary__value {
  display: block;
  font-size: 22px;
  color: #eefbff;
  font-family: var(--font-hud, monospace);
}
.rs-nav {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 18px;
}
.rs-nav a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 9px 12px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: rgba(8, 29, 48, 0.96);
  color: #eaf9ff;
  text-decoration: none;
}
.rs-flash {
  padding: 12px 14px;
  margin-bottom: 16px;
  border-left: 3px solid;
}
.rs-flash--success {
  border-color: #00ff88;
  color: #a8ffd2;
  background: rgba(0,255,136,0.07);
}
.rs-flash--error {
  border-color: #ff3355;
  color: #ffb2c0;
  background: rgba(255,51,85,0.08);
}
.rs-active {
  padding: 18px;
  margin-bottom: 18px;
  border: 1px solid rgba(124,58,237,0.22);
  background: linear-gradient(135deg, rgba(12,12,30,0.94), rgba(6,8,20,0.94));
}
.rs-active__eyebrow {
  color: #b59cff;
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.rs-active__title {
  color: #f4edff;
  font-size: 22px;
  margin-bottom: 6px;
}
.rs-active__meta {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  color: rgba(220, 238, 248, 0.82);
  font-size: 12px;
}
.rs-active__countdown {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 5px 10px;
  border: 1px solid rgba(181,156,255,0.24);
  background: rgba(124,58,237,0.12);
  color: #f4edff;
  font-family: var(--font-hud);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
}
.rs-track {
  margin-bottom: 18px;
}
.rs-track__header {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
  align-items: baseline;
  margin-bottom: 10px;
}
.rs-track__title {
  color: #eefbff;
  font-size: 22px;
}
.rs-track__progress {
  color: #7ab0cc;
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}
.rs-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}
.rs-card {
  border: 1px solid rgba(0, 238, 255, 0.12);
  background: rgba(4, 14, 26, 0.82);
  padding: 16px;
}
.rs-card--completed {
  border-color: rgba(0,255,136,0.2);
  background: rgba(0,255,136,0.05);
}
.rs-card--active {
  border-color: rgba(124,58,237,0.32);
}
.rs-card__eyebrow {
  color: #7ab0cc;
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.rs-card__title {
  color: #eefbff;
  font-size: 18px;
  margin-bottom: 6px;
}
.rs-card__desc {
  color: rgba(220, 238, 248, 0.82);
  line-height: 1.55;
  margin-bottom: 10px;
}
.rs-card__effect {
  color: #88ffbd;
  font-size: 12px;
  margin-bottom: 10px;
}
.rs-card__meta {
  display: flex;
  gap: 12px;
  flex-wrap: wrap;
  color: #7ab0cc;
  font-size: 11px;
}
.rs-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px 8px;
  font-family: var(--font-hud);
  font-size: 9px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  border: 1px solid rgba(255,255,255,0.1);
  margin-bottom: 10px;
}
.rs-pill--done { color: #88ffbd; border-color: rgba(0,255,136,0.2); }
.rs-pill--active { color: #d8c3ff; border-color: rgba(124,58,237,0.3); }
.rs-pill--locked { color: #7a9bbf; }
.rs-actions {
  margin-top: 14px;
}
.rs-actions button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 9px 12px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: rgba(8, 29, 48, 0.96);
  color: #eaf9ff;
  cursor: pointer;
}
.rs-actions button[disabled] {
  opacity: 0.45;
  cursor: default;
}
@media (max-width: 900px) {
  .rs-grid {
    grid-template-columns: 1fr;
  }
}
</style>

<div class="rs-shell">
  <section class="rs-hero">
    <div class="rs-eyebrow">Strategic Progression</div>
    <h1 class="rs-title">Research Console</h1>
    <div class="rs-copy">Research consumes credits and real time to unlock permanent ship-wide improvements. Only one project can run at once, so choose a track that supports your current playstyle.</div>
    <div class="rs-summary">
      <div class="rs-summary__item">
        <span class="rs-summary__label">Credits</span>
        <span class="rs-summary__value"><?php echo NUMBER((int) $playerinfo['credits']); ?></span>
      </div>
      <div class="rs-summary__item">
        <span class="rs-summary__label">Tracks</span>
        <span class="rs-summary__value"><?php echo NUMBER(count($trackSummary)); ?></span>
      </div>
      <div class="rs-summary__item">
        <span class="rs-summary__label">Completed</span>
        <span class="rs-summary__value"><?php echo NUMBER(count(bnt_research_completed_keys($shipId))); ?></span>
      </div>
    </div>
    <div class="rs-nav">
      <a href="main.php">&lt; Dashboard</a>
      <a href="missions.php">Mission Log</a>
      <a href="achievements.php">Achievements</a>
    </div>
  </section>

  <?php if ($flash !== null): ?>
    <div class="rs-flash rs-flash--<?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
      <?php echo htmlspecialchars((string) $flash['message'], ENT_QUOTES, 'UTF-8'); ?>
    </div>
  <?php endif; ?>

  <?php if ($activeResearch !== null): ?>
    <?php $activeResearchEndsAt = strtotime((string) $activeResearch['completes_at']); ?>
    <section class="rs-active">
      <div class="rs-active__eyebrow">Active Project</div>
      <div class="rs-active__title"><?php echo htmlspecialchars((string) $activeResearch['title'], ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="rs-copy"><?php echo htmlspecialchars((string) $activeResearch['description'], ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="rs-active__meta">
        <span><?php echo htmlspecialchars((string) $activeResearch['track'], ENT_QUOTES, 'UTF-8'); ?> · Tier <?php echo NUMBER((int) $activeResearch['tier']); ?></span>
        <span class="rs-active__countdown" data-research-countdown="<?php echo (int) $activeResearchEndsAt; ?>">Time Left: calculating...</span>
        <span>Completes <?php echo htmlspecialchars((string) $activeResearch['completes_at'], ENT_QUOTES, 'UTF-8'); ?> UTC</span>
        <span><?php echo htmlspecialchars((string) $activeResearch['effect'], ENT_QUOTES, 'UTF-8'); ?></span>
      </div>
    </section>
  <?php endif; ?>

  <?php foreach ($rowsByTrack as $trackName => $trackRows): ?>
    <?php $summary = $trackSummary[$trackName] ?? array('completed' => 0, 'total' => count($trackRows)); ?>
    <section class="rs-track">
      <div class="rs-track__header">
        <div class="rs-track__title"><?php echo htmlspecialchars((string) $trackName, ENT_QUOTES, 'UTF-8'); ?></div>
        <div class="rs-track__progress"><?php echo NUMBER((int) $summary['completed']); ?> / <?php echo NUMBER((int) $summary['total']); ?> completed</div>
      </div>
      <div class="rs-grid">
        <?php foreach ($trackRows as $row): ?>
          <div class="rs-card rs-card--<?php echo htmlspecialchars((string) $row['status'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="rs-card__eyebrow">Tier <?php echo NUMBER((int) $row['tier']); ?></div>
            <div class="rs-card__title"><?php echo htmlspecialchars((string) $row['title'], ENT_QUOTES, 'UTF-8'); ?></div>
            <?php if ($row['status'] === 'completed'): ?>
              <div class="rs-pill rs-pill--done">Completed</div>
            <?php elseif ($row['status'] === 'active'): ?>
              <div class="rs-pill rs-pill--active">Researching</div>
            <?php elseif ($row['status'] === 'locked'): ?>
              <div class="rs-pill rs-pill--locked">Locked</div>
            <?php endif; ?>
            <div class="rs-card__desc"><?php echo htmlspecialchars((string) $row['description'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="rs-card__effect"><?php echo htmlspecialchars((string) $row['effect'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="rs-card__meta">
              <span><?php echo NUMBER((int) $row['cost_credits']); ?> credits</span>
              <span><?php echo htmlspecialchars((string) $row['duration_label'], ENT_QUOTES, 'UTF-8'); ?></span>
              <?php if (!empty($row['prereq'])): ?>
                <span>Requires previous tier</span>
              <?php endif; ?>
            </div>
            <div class="rs-actions">
              <?php if ($row['status'] === 'available'): ?>
                <form method="post" action="research.php">
                  <?php echo bnt_csrf_input(); ?>
                  <input type="hidden" name="research_key" value="<?php echo htmlspecialchars((string) $row['research_key'], ENT_QUOTES, 'UTF-8'); ?>">
                  <button type="submit">Start Research</button>
                </form>
              <?php elseif ($row['status'] === 'queued'): ?>
                <button type="button" disabled>Another project is active</button>
              <?php elseif ($row['status'] === 'active'): ?>
                <button type="button" disabled>In progress</button>
              <?php else: ?>
                <button type="button" disabled><?php echo $row['status'] === 'completed' ? 'Completed' : 'Locked'; ?></button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>
<script>
(function () {
  var countdown = document.querySelector('[data-research-countdown]');
  if (!countdown) {
    return;
  }

  var target = parseInt(countdown.getAttribute('data-research-countdown'), 10);
  if (!target) {
    countdown.textContent = 'Time Left: unavailable';
    return;
  }

  function formatRemaining(seconds) {
    if (seconds <= 0) {
      return 'Completing...';
    }

    var days = Math.floor(seconds / 86400);
    var hours = Math.floor((seconds % 86400) / 3600);
    var minutes = Math.floor((seconds % 3600) / 60);
    var secs = seconds % 60;
    var parts = [];

    if (days > 0) {
      parts.push(days + 'd');
    }
    if (days > 0 || hours > 0) {
      parts.push(hours + 'h');
    }
    parts.push(minutes + 'm');
    parts.push(secs + 's');

    return parts.join(' ');
  }

  function tick() {
    var now = Math.floor(Date.now() / 1000);
    countdown.textContent = 'Time Left: ' + formatRemaining(target - now);
  }

  tick();
  window.setInterval(tick, 1000);
})();
</script>
<?php
include "footer.php";
?>

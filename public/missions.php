<?php
// File: missions.php — Mission Log

include "config/config.php";
updatecookie();

load_languages($db, $lang, array('common', 'global_includes'), $langvars, $db_logging);

$title = 'Mission Log';

if (checklogin()) {
    die();
}

$res = $db->Execute("SELECT ship_id, character_name, credits FROM {$db->prefix}ships WHERE email=? LIMIT 1", array($username));
db_op_result($db, $res, __LINE__, __FILE__, $db_logging);
$playerinfo = $res->fields;
$shipId = (int) $playerinfo['ship_id'];

// Handle claim action
$claimMessage = null;
$claimMissionKey = isset($_POST['claim']) ? (string) $_POST['claim'] : null;
if ($claimMissionKey !== null) {
    bnt_require_csrf();
    $definitions = bnt_missions_definitions();
    if (isset($definitions[$claimMissionKey])) {
        $claimCredits = bnt_missions_claim($shipId, $claimMissionKey);
        if ($claimCredits !== false) {
            $def = $definitions[$claimMissionKey];
            $claimMessage = array(
                'type'    => 'success',
                'title'   => $def['title'],
                'credits' => (int) $claimCredits,
            );
        }
    }
}

bnt_missions_activate_eligible($shipId);
$missions = bnt_missions_get_all($shipId);

// Group missions by status
$claimable = array();
$active    = array();
$locked    = array();
$history   = array();

foreach ($missions as $mission) {
    if ($mission['status'] === 'completed') {
        $claimable[] = $mission;
    } elseif ($mission['status'] === 'active') {
        $active[] = $mission;
    } elseif ($mission['status'] === 'locked' || $mission['status'] === 'pending') {
        $locked[] = $mission;
    } else {
        $history[] = $mission;
    }
}

include "header.php";
?>
<style>
/* ── Mission Log Page ─────────────────────────────────────────────────────── */
.ml-wrap {
  width: 98%;
  max-width: 900px;
  margin: 0 auto 24px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}
.ml-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
  padding: 16px 18px 14px;
  background: linear-gradient(135deg, rgba(7,18,30,0.98), rgba(2,8,18,0.98));
  border: 1px solid var(--border-mid);
  border-top: 2px solid var(--cyan);
}
.ml-header-eyebrow {
  font-family: var(--font-hud);
  font-size: 9px;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: var(--cyan);
  margin-bottom: 4px;
}
.ml-header h1 {
  margin: 0;
  font-size: 28px;
  color: var(--text-bright);
}
.ml-header-back {
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: var(--text-muted);
  text-decoration: none;
  border: 1px solid var(--border);
  padding: 6px 12px;
  transition: color 0.2s, border-color 0.2s;
}
.ml-header-back:hover { color: var(--cyan); border-color: var(--cyan); }

.ml-flash {
  padding: 12px 16px;
  background: rgba(0,255,136,0.08);
  border: 1px solid rgba(0,255,136,0.3);
  display: flex;
  align-items: center;
  gap: 14px;
}
.ml-flash-check {
  font-size: 22px;
  color: #88ffbd;
  flex-shrink: 0;
}
.ml-flash-body {}
.ml-flash-title {
  font-family: var(--font-hud);
  font-size: 12px;
  color: #88ffbd;
  letter-spacing: 0.08em;
  margin-bottom: 2px;
}
.ml-flash-sub {
  font-size: 12px;
  color: rgba(219,239,255,0.8);
}

.ml-section {}
.ml-section-label {
  font-family: var(--font-hud);
  font-size: 9px;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: #7ab0cc;
  margin-bottom: 8px;
  padding-left: 2px;
}

.ml-card {
  display: grid;
  grid-template-columns: 1fr auto;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
  background: rgba(4,14,26,0.82);
  border: 1px solid var(--border);
  margin-bottom: 8px;
}
.ml-card:last-child { margin-bottom: 0; }

.ml-card--claimable {
  border-color: rgba(245,158,11,0.35);
  background: rgba(20,14,4,0.9);
  box-shadow: 0 0 18px rgba(245,158,11,0.08);
}
.ml-card--claimed {
  opacity: 0.55;
}

.ml-card-title {
  font-size: 14px;
  color: var(--text-bright);
  margin-bottom: 4px;
  font-weight: 600;
}
.ml-card--claimable .ml-card-title {
  color: #fde68a;
}

.ml-card-desc {
  font-size: 12px;
  color: rgba(200,220,240,0.8);
  margin-bottom: 8px;
  line-height: 1.5;
}

.ml-card-meta {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.ml-progress {
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.1em;
  color: #7ab0cc;
}
.ml-progress-bar {
  display: inline-block;
  width: 90px;
  height: 4px;
  background: rgba(255,255,255,0.1);
  border-radius: 2px;
  vertical-align: middle;
  margin-right: 6px;
  overflow: hidden;
}
.ml-progress-fill {
  height: 100%;
  background: var(--cyan);
  border-radius: 2px;
  transition: width 0.4s ease;
}
.ml-card--claimable .ml-progress-fill {
  background: #f59e0b;
}

.ml-reward {
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.1em;
  color: #88ffbd;
}
.ml-card--claimable .ml-reward {
  color: #fbbf24;
}
.ml-card--claimed .ml-reward {
  color: #6b7280;
}

.ml-tag-claimed {
  font-family: var(--font-hud);
  font-size: 9px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #4ade80;
  border: 1px solid rgba(74,222,128,0.25);
  padding: 2px 8px;
}

.ml-tag-locked {
  font-family: var(--font-hud);
  font-size: 9px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #4b5563;
  border: 1px solid rgba(75,85,99,0.3);
  padding: 2px 8px;
}

.ml-lock-reason {
  font-size: 11px;
  color: #4b5563;
  font-style: italic;
}

.ml-claim-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 9px 18px;
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
  color: #08111a;
  background: linear-gradient(135deg, #fde68a, #f59e0b);
  border: 1px solid rgba(245,158,11,0.55);
  cursor: pointer;
  white-space: nowrap;
  transition: opacity 0.2s;
}
.ml-claim-btn:hover { opacity: 0.85; }

.ml-empty {
  padding: 12px 16px;
  font-size: 12px;
  color: #4b5563;
  border: 1px dashed rgba(255,255,255,0.07);
  text-align: center;
}
</style>

<div class="ml-wrap">

  <div class="ml-header">
    <div>
      <div class="ml-header-eyebrow">Command Center</div>
      <h1>Mission Log</h1>
    </div>
    <a class="ml-header-back" href="main.php">&larr; Return to Dashboard</a>
  </div>

<?php if ($claimMessage !== null): ?>
  <div class="ml-flash">
    <span class="ml-flash-check">&#10003;</span>
    <div class="ml-flash-body">
      <div class="ml-flash-title">Mission Claimed &mdash; <?php echo htmlspecialchars($claimMessage['title'], ENT_QUOTES, 'UTF-8'); ?></div>
      <div class="ml-flash-sub">+<?php echo NUMBER($claimMessage['credits']); ?> credits deposited to your account.</div>
    </div>
  </div>
<?php endif; ?>

<?php if (!empty($claimable)): ?>
  <div class="ml-section">
    <div class="ml-section-label">Ready to Claim</div>
    <?php foreach ($claimable as $mission): ?>
      <?php $pct = min(100, (int) round(($mission['progress'] / max(1, $mission['objective'])) * 100)); ?>
      <?php $displayCredits = bnt_research_mission_reward_credits($shipId, (int) $mission['reward_credits']); ?>
      <div class="ml-card ml-card--claimable">
        <div>
          <div class="ml-card-title"><?php echo htmlspecialchars($mission['title'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-desc"><?php echo htmlspecialchars($mission['description'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-meta">
            <span class="ml-progress">
              <span class="ml-progress-bar"><span class="ml-progress-fill" style="width:<?php echo $pct; ?>%"></span></span>
              <?php echo NUMBER($mission['progress']); ?> / <?php echo NUMBER($mission['objective']); ?>
            </span>
            <span class="ml-reward">+<?php echo NUMBER($displayCredits); ?> credits</span>
          </div>
        </div>
        <form method="post" action="missions.php">
          <?php echo bnt_csrf_input(); ?>
          <input type="hidden" name="claim" value="<?php echo htmlspecialchars($mission['mission_key'], ENT_QUOTES, 'UTF-8'); ?>">
          <button type="submit" class="ml-claim-btn">Claim Reward</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!empty($active)): ?>
  <div class="ml-section">
    <div class="ml-section-label">Active Missions</div>
    <?php foreach ($active as $mission): ?>
      <?php $pct = min(100, (int) round(($mission['progress'] / max(1, $mission['objective'])) * 100)); ?>
      <?php $displayCredits = bnt_research_mission_reward_credits($shipId, (int) $mission['reward_credits']); ?>
      <div class="ml-card">
        <div>
          <div class="ml-card-title"><?php echo htmlspecialchars($mission['title'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-desc"><?php echo htmlspecialchars($mission['description'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-meta">
            <span class="ml-progress">
              <span class="ml-progress-bar"><span class="ml-progress-fill" style="width:<?php echo $pct; ?>%"></span></span>
              <?php echo NUMBER($mission['progress']); ?> / <?php echo NUMBER($mission['objective']); ?>
            </span>
            <span class="ml-reward">+<?php echo NUMBER($displayCredits); ?> credits</span>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (empty($active) && empty($claimable) && empty($history)): ?>
  <div class="ml-empty">No missions available yet. Keep flying &mdash; missions unlock as you progress.</div>
<?php endif; ?>

<?php if (!empty($locked)): ?>
  <div class="ml-section">
    <div class="ml-section-label">Locked</div>
    <?php foreach ($locked as $mission):
        $prereqLabel = '';
        $displayCredits = bnt_research_mission_reward_credits($shipId, (int) $mission['reward_credits']);
        if ($mission['prereq'] !== null) {
            $defs = bnt_missions_definitions();
            $prereqDef = $defs[$mission['prereq']] ?? null;
            if ($prereqDef !== null) {
                $prereqLabel = 'Requires: ' . $prereqDef['title'];
            }
        }
    ?>
      <div class="ml-card">
        <div>
          <div class="ml-card-title" style="color:#4b5563"><?php echo htmlspecialchars($mission['title'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-desc" style="color:#374151"><?php echo htmlspecialchars($mission['description'], ENT_QUOTES, 'UTF-8'); ?></div>
          <?php if ($prereqLabel !== ''): ?>
            <div class="ml-lock-reason"><?php echo htmlspecialchars($prereqLabel, ENT_QUOTES, 'UTF-8'); ?></div>
          <?php endif; ?>
          <div class="ml-card-meta" style="margin-top:6px">
            <span class="ml-reward" style="color:#374151">+<?php echo NUMBER($displayCredits); ?> credits</span>
          </div>
        </div>
        <span class="ml-tag-locked">Locked</span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if (!empty($history)): ?>
  <div class="ml-section">
    <div class="ml-section-label">Completed</div>
    <?php foreach ($history as $mission): ?>
      <?php $displayCredits = bnt_research_mission_reward_credits($shipId, (int) $mission['reward_credits']); ?>
      <div class="ml-card ml-card--claimed">
        <div>
          <div class="ml-card-title"><?php echo htmlspecialchars($mission['title'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-desc"><?php echo htmlspecialchars($mission['description'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div class="ml-card-meta">
            <span class="ml-reward">+<?php echo NUMBER($displayCredits); ?> credits</span>
          </div>
        </div>
        <span class="ml-tag-claimed">&#10003; Claimed</span>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

</div>
<?php
include "footer.php";
?>

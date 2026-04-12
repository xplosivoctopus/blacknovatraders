<?php
// File: achievements.php

include "config/config.php";
updatecookie();

load_languages($db, $lang, array('common', 'global_includes'), $langvars, $db_logging);

$body_class = 'achievements';

if (checklogin()) {
    die();
}

$viewerRes = $db->Execute("SELECT ship_id, character_name FROM {$db->prefix}ships WHERE email=? LIMIT 1", array($username));
db_op_result($db, $viewerRes, __LINE__, __FILE__, $db_logging);
$viewer = $viewerRes->fields;

$shipId = (int) ($_GET['ship_id'] ?? (int) $viewer['ship_id']);
$pilotRes = $db->Execute(
    "SELECT ship_id, character_name, ship_name FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1",
    array($shipId)
);
db_op_result($db, $pilotRes, __LINE__, __FILE__, $db_logging);

if (!$pilotRes || $pilotRes->EOF) {
    $title = 'Achievements';
    include "header.php";
    echo "<div style='width:min(960px, calc(100% - 24px)); margin:16px auto 28px; color:#dbefff;'>";
    echo "<div style='border-left:3px solid #ff3355; background:rgba(255,51,85,0.08); color:#ff96a8; padding:12px 14px;'>Pilot not found.</div>";
    echo "</div>";
    TEXT_GOTOMAIN();
    include "footer.php";
    exit;
}

$pilot = $pilotRes->fields;
bnt_achievement_sync_player_state((int) $pilot['ship_id']);
$achievementRows = bnt_achievement_get_all((int) $pilot['ship_id']);
$achievementCount = bnt_achievement_count((int) $pilot['ship_id']);
$totalAchievements = count(bnt_achievement_definitions());
$title = 'Achievements';

$unlocked = array();
$locked = array();
foreach ($achievementRows as $achievement) {
    if ($achievement['unlocked']) {
        $unlocked[] = $achievement;
    } else {
        $locked[] = $achievement;
    }
}

include "header.php";
?>
<style>
.ach-shell {
  width: min(1100px, calc(100% - 24px));
  margin: 16px auto 28px;
  color: #dbefff;
}
.ach-hero {
  padding: 24px 28px;
  margin-bottom: 18px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: linear-gradient(135deg, rgba(4,15,30,0.98), rgba(8,26,50,0.96));
  box-shadow: 0 10px 36px rgba(0,0,0,0.42);
}
.ach-eyebrow {
  color: #7edfff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.ach-title {
  margin: 0 0 6px;
  font-size: 32px;
  color: #f2fbff;
}
.ach-copy {
  color: rgba(220, 238, 248, 0.9);
  line-height: 1.6;
}
.ach-summary {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 18px;
}
.ach-summary__item {
  min-width: 140px;
  border: 1px solid rgba(0, 238, 255, 0.1);
  background: rgba(5, 16, 29, 0.96);
  padding: 12px 14px;
}
.ach-summary__label {
  display: block;
  margin-bottom: 5px;
  color: rgba(122, 176, 204, 0.92);
  font-size: 10px;
  letter-spacing: 0.16em;
  text-transform: uppercase;
}
.ach-summary__value {
  display: block;
  font-size: 22px;
  color: #eefbff;
  font-family: var(--font-hud, monospace);
}
.ach-nav {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
  margin-top: 18px;
}
.ach-nav a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 9px 12px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: rgba(8, 29, 48, 0.96);
  color: #eaf9ff;
  text-decoration: none;
}
.ach-section {
  margin-bottom: 18px;
}
.ach-section__label {
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.2em;
  text-transform: uppercase;
  color: #7ab0cc;
  margin-bottom: 10px;
}
.ach-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}
.ach-card {
  border: 1px solid rgba(0, 238, 255, 0.12);
  background: rgba(4, 14, 26, 0.82);
  padding: 16px;
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 14px;
}
.ach-card--locked {
  opacity: 0.6;
}
.ach-icon {
  min-width: 62px;
  height: 62px;
  border: 1px solid rgba(0, 238, 255, 0.18);
  background: rgba(5, 16, 29, 0.96);
  color: #7edfff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-family: var(--font-hud);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  padding: 0 8px;
  text-align: center;
}
.ach-card--unlocked .ach-icon {
  color: #fde68a;
  border-color: rgba(245, 158, 11, 0.3);
  box-shadow: 0 0 16px rgba(245, 158, 11, 0.1);
}
.ach-title-row {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 5px;
}
.ach-card__title {
  font-size: 16px;
  color: #eefbff;
  font-weight: 600;
}
.ach-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 2px 8px;
  font-family: var(--font-hud);
  font-size: 9px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  border: 1px solid rgba(255,255,255,0.1);
}
.ach-pill--done {
  color: #fde68a;
  border-color: rgba(245,158,11,0.25);
}
.ach-pill--locked {
  color: #7a9bbf;
}
.ach-desc {
  color: rgba(220, 238, 248, 0.84);
  line-height: 1.55;
  margin-bottom: 8px;
}
.ach-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  color: #7ab0cc;
  font-size: 11px;
}
.ach-progress {
  margin-top: 8px;
}
.ach-progress__bar {
  height: 5px;
  background: rgba(255,255,255,0.08);
  border-radius: 999px;
  overflow: hidden;
}
.ach-progress__fill {
  height: 100%;
  background: var(--cyan);
}
.ach-progress__copy {
  margin-top: 6px;
  font-family: var(--font-hud);
  font-size: 10px;
  letter-spacing: 0.1em;
  color: #7ab0cc;
}
@media (max-width: 900px) {
  .ach-grid {
    grid-template-columns: 1fr;
  }
}
</style>

<div class="ach-shell">
  <section class="ach-hero">
    <div class="ach-eyebrow">Pilot Record</div>
    <h1 class="ach-title"><?php echo htmlspecialchars((string) $pilot['character_name'], ENT_QUOTES, 'UTF-8'); ?> Achievement Case</h1>
    <div class="ach-copy">Persistent badges unlock as a pilot explores, trades, upgrades, builds wealth, and expands into the wider galaxy.</div>
    <div class="ach-summary">
      <div class="ach-summary__item">
        <span class="ach-summary__label">Unlocked</span>
        <span class="ach-summary__value"><?php echo NUMBER($achievementCount); ?></span>
      </div>
      <div class="ach-summary__item">
        <span class="ach-summary__label">Total Badges</span>
        <span class="ach-summary__value"><?php echo NUMBER($totalAchievements); ?></span>
      </div>
      <div class="ach-summary__item">
        <span class="ach-summary__label">Completion</span>
        <span class="ach-summary__value"><?php echo NUMBER((int) floor(($achievementCount / max(1, $totalAchievements)) * 100)); ?>%</span>
      </div>
    </div>
    <div class="ach-nav">
      <a href="main.php">&lt; Dashboard</a>
      <a href="profile.php?ship_id=<?php echo (int) $pilot['ship_id']; ?>">Pilot Profile</a>
    </div>
  </section>

  <section class="ach-section">
    <div class="ach-section__label">Unlocked Badges</div>
    <div class="ach-grid">
      <?php if (!empty($unlocked)): ?>
        <?php foreach ($unlocked as $achievement): ?>
          <div class="ach-card ach-card--unlocked">
            <div class="ach-icon"><?php echo htmlspecialchars((string) $achievement['icon'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div>
              <div class="ach-title-row">
                <div class="ach-card__title"><?php echo htmlspecialchars((string) $achievement['title'], ENT_QUOTES, 'UTF-8'); ?></div>
                <span class="ach-pill ach-pill--done">Unlocked</span>
              </div>
              <div class="ach-desc"><?php echo htmlspecialchars((string) $achievement['description'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="ach-meta">
                <span><?php echo htmlspecialchars((string) $achievement['category'], ENT_QUOTES, 'UTF-8'); ?></span>
                <span><?php echo htmlspecialchars((string) $achievement['unlocked_at'], ENT_QUOTES, 'UTF-8'); ?></span>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="ach-card ach-card--locked">
          <div class="ach-icon">NONE</div>
          <div>
            <div class="ach-card__title">No achievements unlocked yet</div>
            <div class="ach-desc">Keep scanning, trading, upgrading, and exploring. The first badges unlock quickly once a pilot starts moving.</div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="ach-section">
    <div class="ach-section__label">Locked Badges</div>
    <div class="ach-grid">
      <?php foreach ($locked as $achievement): ?>
        <?php $pct = min(100, (int) round(($achievement['progress'] / max(1, $achievement['objective'])) * 100)); ?>
        <div class="ach-card ach-card--locked">
          <div class="ach-icon"><?php echo htmlspecialchars((string) $achievement['icon'], ENT_QUOTES, 'UTF-8'); ?></div>
          <div>
            <div class="ach-title-row">
              <div class="ach-card__title"><?php echo htmlspecialchars((string) $achievement['title'], ENT_QUOTES, 'UTF-8'); ?></div>
              <span class="ach-pill ach-pill--locked">Locked</span>
            </div>
            <div class="ach-desc"><?php echo htmlspecialchars((string) $achievement['description'], ENT_QUOTES, 'UTF-8'); ?></div>
            <div class="ach-meta">
              <span><?php echo htmlspecialchars((string) $achievement['category'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="ach-progress">
              <div class="ach-progress__bar"><div class="ach-progress__fill" style="width:<?php echo $pct; ?>%"></div></div>
              <div class="ach-progress__copy"><?php echo NUMBER((int) $achievement['progress']); ?> / <?php echo NUMBER((int) $achievement['objective']); ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php
include "footer.php";
?>

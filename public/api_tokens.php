<?php
// File: api_tokens.php

include "config/config.php";
updatecookie();

load_languages($db, $lang, array('common', 'global_includes', 'global_funcs', 'footer'), $langvars, $db_logging);

$body_class = 'api-tokens';
$title = 'API Tokens';
include "header.php";

if (checklogin()) {
    die();
}

$viewer = bnt_get_current_playerinfo();
if (!$viewer) {
    TEXT_GOTOLOGIN();
    include "footer.php";
    exit;
}

$shipId = (int) $viewer['ship_id'];
$flashMessage = '';
$flashTone = 'info';
$newToken = null;

if (bnt_api_request_method() === 'POST') {
    bnt_require_csrf();

    $action = strtolower(trim((string) ($_POST['action'] ?? '')));

    if ($action === 'create') {
        $password = (string) ($_POST['current_password'] ?? '');
        $label = trim((string) ($_POST['label'] ?? 'Discord Bot'));
        if ($label === '') {
            $label = 'Discord Bot';
        }

        $shipRes = $db->Execute("SELECT password FROM {$db->prefix}ships WHERE ship_id=? LIMIT 1", array($shipId));
        db_op_result($db, $shipRes, __LINE__, __FILE__, $db_logging);
        $storedPassword = ($shipRes && !$shipRes->EOF) ? (string) $shipRes->fields['password'] : '';

        if (!bnt_password_verify_legacy($password, $storedPassword)) {
            $flashMessage = 'Current account password is required to create an API token.';
            $flashTone = 'error';
        } else {
            $newToken = bnt_api_generate_token(
                $shipId,
                $label,
                array('player:read', 'notifications:read', 'alerts:read', 'planets:read')
            );
            $flashMessage = 'API token created. Copy it now. The plaintext value is only shown once.';
            $flashTone = 'success';
        }
    } elseif ($action === 'revoke') {
        $tokenId = (int) ($_POST['token_id'] ?? 0);
        if ($tokenId > 0 && bnt_api_revoke_token($shipId, $tokenId)) {
            $flashMessage = 'API token revoked.';
            $flashTone = 'success';
        } else {
            $flashMessage = 'Token not found or already revoked.';
            $flashTone = 'error';
        }
    }
}

$tokens = bnt_api_list_tokens($shipId);

echo <<<HTML
<style>
.api-shell {
  width: min(1100px, calc(100% - 24px));
  margin: 16px auto 28px;
  color: #dbefff;
}
.api-hero,
.api-panel {
  border: 1px solid rgba(0, 238, 255, 0.14);
  background: rgba(4, 14, 26, 0.84);
  box-shadow: 0 10px 34px rgba(0,0,0,0.34);
}
.api-hero {
  padding: 22px 24px;
  margin-bottom: 16px;
}
.api-eyebrow {
  color: #7edfff;
  font-size: 11px;
  letter-spacing: 0.18em;
  text-transform: uppercase;
  margin-bottom: 8px;
}
.api-title {
  margin: 0 0 8px;
  color: #f2fbff;
  font-size: 32px;
}
.api-copy {
  margin: 0;
  line-height: 1.65;
  color: rgba(220, 238, 248, 0.9);
}
.api-grid {
  display: grid;
  grid-template-columns: 0.95fr 1.25fr;
  gap: 16px;
}
.api-panel {
  padding: 18px;
}
.api-panel h2 {
  margin: 0 0 14px;
  color: #eefbff;
  font-size: 20px;
}
.api-note {
  margin: 0 0 14px;
  color: rgba(210, 231, 241, 0.88);
  line-height: 1.6;
}
.api-field {
  margin-bottom: 12px;
}
.api-field label {
  display: block;
  margin-bottom: 6px;
  color: #90d8f7;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.12em;
}
.api-field input {
  width: 100%;
  box-sizing: border-box;
  padding: 10px 12px;
  border: 1px solid rgba(0, 238, 255, 0.16);
  background: rgba(6, 17, 31, 0.95);
  color: #eefbff;
}
.api-submit,
.api-revoke {
  border: 1px solid rgba(0, 238, 255, 0.18);
  background: rgba(5, 20, 33, 0.96);
  color: #eefbff;
  padding: 10px 14px;
  cursor: pointer;
}
.api-revoke {
  padding: 7px 10px;
}
.api-flash {
  padding: 12px 14px;
  margin-bottom: 16px;
  line-height: 1.6;
}
.api-flash--success {
  border-left: 3px solid #3bf2a4;
  background: rgba(59, 242, 164, 0.08);
  color: #9effd1;
}
.api-flash--error {
  border-left: 3px solid #ff5577;
  background: rgba(255, 85, 119, 0.08);
  color: #ffb3c0;
}
.api-token-value {
  width: 100%;
  box-sizing: border-box;
  min-height: 120px;
  padding: 12px;
  border: 1px solid rgba(59, 242, 164, 0.16);
  background: rgba(2, 16, 22, 0.95);
  color: #d7fff1;
  font-family: monospace;
  resize: vertical;
}
.api-table {
  width: 100%;
  border-collapse: collapse;
}
.api-table th,
.api-table td {
  padding: 10px 8px;
  text-align: left;
  border-bottom: 1px solid rgba(0, 238, 255, 0.1);
  vertical-align: top;
}
.api-muted {
  color: rgba(184, 208, 220, 0.82);
  font-size: 12px;
}
.api-status {
  display: inline-block;
  padding: 4px 8px;
  border: 1px solid rgba(0, 238, 255, 0.14);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.12em;
}
.api-status--revoked {
  border-color: rgba(255, 85, 119, 0.24);
  color: #ffb3c0;
}
@media (max-width: 900px) {
  .api-grid {
    grid-template-columns: 1fr;
  }
}
</style>
<div class="api-shell">
  <section class="api-hero">
    <div class="api-eyebrow">Integration Access</div>
    <h1 class="api-title">API Tokens</h1>
    <p class="api-copy">Create a player-scoped token for the Discord bot or other integrations. These tokens can read your pilot data, notifications, alerts, and planets. They do not use your game password directly, and you can revoke them at any time.</p>
  </section>
HTML;

if ($flashMessage !== '') {
    echo "<div class='api-flash api-flash--" . ($flashTone === 'error' ? "error" : "success") . "'>" . htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8') . "</div>";
}

echo "<div class='api-grid'>";

echo "<section class='api-panel'>";
echo "<h2>Create Token</h2>";
echo "<p class='api-note'>Recommended for Discord: keep the default label, create the token, then paste the resulting `bnt_...` value into the bot's `/link` command.</p>";
echo "<form method='post' action='api_tokens.php'>";
echo bnt_csrf_input();
echo "<input type='hidden' name='action' value='create'>";
echo "<div class='api-field'><label for='label'>Label</label><input id='label' name='label' type='text' maxlength='100' value='Discord Bot'></div>";
echo "<div class='api-field'><label for='current_password'>Current Password</label><input id='current_password' name='current_password' type='password' maxlength='72' value=''></div>";
echo "<button class='api-submit' type='submit'>Create API Token</button>";
echo "</form>";

if ($newToken !== null) {
    echo "<div style='height:18px;'></div>";
    echo "<h2>New Token</h2>";
    echo "<p class='api-note'>Copy this token now. For security, the plaintext token is not stored and will not be shown again.</p>";
    echo "<textarea class='api-token-value' readonly>" . htmlspecialchars((string) $newToken['token'], ENT_QUOTES, 'UTF-8') . "</textarea>";
}
echo "</section>";

echo "<section class='api-panel'>";
echo "<h2>Existing Tokens</h2>";
echo "<p class='api-note'>You can keep multiple tokens with different labels. Revoked tokens stop working immediately for the Discord bot and any other API client.</p>";

if (empty($tokens)) {
    echo "<div class='api-muted'>No API tokens created yet.</div>";
} else {
    echo "<table class='api-table'>";
    echo "<tr><th>Label</th><th>Prefix</th><th>Scopes</th><th>Status</th><th>Last Used</th><th>Action</th></tr>";
    foreach ($tokens as $token) {
        $isActive = !empty($token['is_active']);
        echo "<tr>";
        echo "<td><strong>" . htmlspecialchars((string) $token['label'], ENT_QUOTES, 'UTF-8') . "</strong><div class='api-muted'>Created " . htmlspecialchars((string) ($token['created_at'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') . "</div></td>";
        echo "<td><code>" . htmlspecialchars((string) $token['token_prefix'], ENT_QUOTES, 'UTF-8') . "...</code></td>";
        echo "<td>" . htmlspecialchars(implode(', ', $token['scopes']), ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td><span class='api-status" . ($isActive ? "" : " api-status--revoked") . "'>" . ($isActive ? "Active" : "Revoked") . "</span></td>";
        echo "<td>" . htmlspecialchars((string) ($token['last_used_at'] ?? 'Never'), ENT_QUOTES, 'UTF-8') . "</td>";
        echo "<td>";
        if ($isActive) {
            echo "<form method='post' action='api_tokens.php' style='margin:0;'>";
            echo bnt_csrf_input();
            echo "<input type='hidden' name='action' value='revoke'>";
            echo "<input type='hidden' name='token_id' value='" . (int) $token['token_id'] . "'>";
            echo "<button class='api-revoke' type='submit'>Revoke</button>";
            echo "</form>";
        } else {
            echo "<span class='api-muted'>Inactive</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

echo "</section>";
echo "</div>";
echo "</div>";

TEXT_GOTOMAIN();
include "footer.php";
?>

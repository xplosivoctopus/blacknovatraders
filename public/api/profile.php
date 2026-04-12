<?php

require_once __DIR__ . '/bootstrap.php';

$shipId = bnt_api_int_param('ship_id', 0, 0);
$name = bnt_api_string_param('name', '');

$auth = bnt_api_get_token_context(bnt_api_extract_bearer_token());
if ($auth === null) {
    $auth = bnt_api_get_session_context();
}

$targetShipId = $shipId > 0 ? $shipId : null;
if ($targetShipId === null && $auth !== null && $name !== '' && strcasecmp((string) $auth['character_name'], $name) === 0) {
    $targetShipId = (int) $auth['ship_id'];
}

$profile = bnt_api_find_player_snapshot(
    $targetShipId,
    $name !== '' ? $name : null,
    $targetShipId === null || $auth === null || (int) $auth['ship_id'] !== (int) $targetShipId
);

if ($profile === null) {
    bnt_api_error('not_found', 'Pilot not found.', 404);
}

$includePrivate = ($auth !== null && (int) $auth['ship_id'] === (int) $profile['ship_id']);

bnt_api_success(
    array(
        'ship' => bnt_api_ship_payload($profile, $includePrivate),
    ),
    array('private_view' => $includePrivate)
);

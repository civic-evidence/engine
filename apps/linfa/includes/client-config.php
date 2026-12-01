<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2
// Runtime configuration exposed to the browser scripts (no secrets).
?>
<script nonce="<?= linfa_csp_nonce() ?>">window.APP_CONFIG = <?= json_encode([
    'tileUrl'          => MAP_TILE_URL,
    'tileAttribution'  => MAP_TILE_ATTRIBUTION,
    'geocoderUrl'      => GEOCODER_URL,
    'geocoderFallback' => GEOCODER_FALLBACK_URL,
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>

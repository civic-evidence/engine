<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/captcha.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!captcha_enabled()) {
    http_response_code(404);
    echo json_encode(['error' => 'Captcha disabled']);
    exit;
}
echo json_encode(captcha_challenge());

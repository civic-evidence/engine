<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

// Stand-in for the reverse geocoder in the local test environment, so that
// the tests do not depend on a public service. Every point is in Milan, the
// municipality of the synthetic authority in enti_test.sql.
header('Content-Type: application/json; charset=utf-8');
if (strpos($_SERVER['REQUEST_URI'] ?? '', '/reverse') !== 0) {
    http_response_code(404);
    echo json_encode(['error' => 'not found']);
    return;
}
echo json_encode(['address' => [
    'city' => 'Milano',
    'county' => 'Milano',
    'state' => 'Lombardia',
    'ISO3166-2-lvl6' => 'IT-MI',
    'postcode' => '20121',
    'country_code' => 'it',
]]);

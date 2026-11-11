<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Finds the municipality responsible for a report: reverse geocoding of the
 * coordinates, falling back to the second part of the address. Returns the
 * enti_pec row or null.
 */
function pp_find_comune_ente(PDO $pdo, array $report): ?array
{
    $comuneNome = '';
    if (!empty($report['lat']) && !empty($report['lng'])) {
        $url = GEOCODER_URL . '/reverse?format=json&lat=' . urlencode($report['lat'])
            . '&lon=' . urlencode($report['lng']) . '&zoom=10&addressdetails=1&accept-language=it';
        $ctx = stream_context_create(['http' => ['header' => "User-Agent: PlasticPull/1.0\r\n", 'timeout' => 5]]);
        $json = @file_get_contents($url, false, $ctx);
        $addr = $json ? (json_decode($json, true)['address'] ?? []) : [];
        $comuneNome = $addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['municipality'] ?? '';
    }
    if ($comuneNome === '' && !empty($report['indirizzo'])) {
        $parti = array_map('trim', explode(',', $report['indirizzo']));
        if (count($parti) >= 2) {
            $comuneNome = $parti[1];
        }
    }
    if ($comuneNome === '') {
        return null;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT nome_ente, pec, email_ordinaria, tipo_ente, provincia
            FROM enti_pec
            WHERE tipo_ente = 'comune' AND (nome_ente LIKE ? OR nome_ente LIKE ?)
            ORDER BY CASE WHEN nome_ente LIKE ? THEN 0 ELSE 1 END, nome_ente ASC
            LIMIT 1
        ");
        $exact = 'Comune di ' . $comuneNome;
        $stmt->execute([$exact, '%' . $comuneNome . '%', $exact]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Exception $e) {
        error_log('PP ente lookup error: ' . $e->getMessage());
        return null;
    }
}

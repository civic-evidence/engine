<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Municipality of a report and its entry in the list of authorities (enti_pec).
 *
 * The municipality is read from the coordinates with one reverse geocoding
 * request and stored with the report. The entry in enti_pec is matched on the
 * official name and, when the name is not unique, on the province. There are
 * no partial matches: when the match is uncertain the result is null and
 * nothing is sent.
 */

/**
 * Reverse geocoding of a point. Returns the place fields of a report; all
 * null when the geocoder does not answer or returns no municipality.
 */
function linfa_reverse_geocode($lat, $lng): array
{
    $luogo = ['comune' => null, 'comune_slug' => null, 'provincia' => null,
              'provincia_sigla' => null, 'regione' => null, 'cap' => null];
    try {
        $ctx = stream_context_create(['http' => [
            'timeout' => 6,
            'header'  => "User-Agent: LINFA/1.0 (" . CONTACT_EMAIL . ")\r\n",
        ]]);
        // zoom=10 returns the municipality; a higher zoom returns the hamlet
        $json = @file_get_contents(
            GEOCODER_SERVER_URL . '/reverse?format=jsonv2&zoom=10&addressdetails=1&accept-language=it'
            . '&lat=' . urlencode((string) $lat) . '&lon=' . urlencode((string) $lng),
            false,
            $ctx
        );
        $ad = $json ? (json_decode($json, true)['address'] ?? []) : [];
        // "municipality" comes last: in some areas it holds a union of
        // municipalities instead of the municipality, and is then discarded
        $comune = $ad['city'] ?? $ad['town'] ?? $ad['village'] ?? $ad['municipality'] ?? null;
        if ($comune && preg_match('/^(Unione|Comunit|Consorzio|Provincia|Citt. metropolitana)/ui', $comune)) {
            $comune = $ad['city'] ?? $ad['town'] ?? $ad['village'] ?? null;
        }
        if ($comune) {
            $slug = strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT', $comune));
            $slug = trim(preg_replace('/[^a-z0-9]+/', '-', $slug), '-');
            $sigla = strtoupper(str_replace('IT-', '', (string) ($ad['ISO3166-2-lvl6'] ?? '')));
            $luogo = [
                'comune'          => $comune,
                'comune_slug'     => $slug,
                'provincia'       => $ad['county'] ?? null,
                'provincia_sigla' => preg_match('/^[A-Z]{2}$/', $sigla) ? $sigla : null,
                'regione'         => $ad['state'] ?? null,
                // at zoom 10 the postcode can be a list separated by ";"
                'cap'             => !empty($ad['postcode']) ? substr(trim(explode(';', $ad['postcode'])[0]), 0, 10) : null,
            ];
        }
    } catch (Throwable $e) {
        // geocoder not available: the caller goes on without the municipality
    }
    return $luogo;
}

/**
 * Form of a municipality name used for comparison: lower case, no accents,
 * no punctuation, no articles or prepositions.
 */
function linfa_comune_key(string $name): string
{
    $s = mb_strtolower(trim($name), 'UTF-8');
    $s = preg_replace('/^comune\s+di\s+/u', '', $s);
    $s = strtr($s, [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ß' => 'ss',
    ]);
    $words = preg_split('/[^a-z0-9]+/', $s, -1, PREG_SPLIT_NO_EMPTY);
    $skip = ['di', 'del', 'dei', 'della', 'dello', 'delle', 'degli', 'd', 'de', 'nel', 'nell', 'nella',
             'in', 'al', 'alla', 'sul', 'sull', 'sulla', 'a', 'e', 'il', 'lo', 'la', 'le', 'l'];
    return implode(' ', array_values(array_diff($words, $skip)));
}

/**
 * Entry of a municipality in enti_pec, or null when there is none or more
 * than one candidate. $provinciaSigla (two letters) is needed only when the
 * name is not unique or does not match the official one exactly.
 */
function linfa_find_comune(PDO $pdo, ?string $comune, ?string $provinciaSigla): ?array
{
    $comune = trim((string) $comune);
    if ($comune === '') {
        return null;
    }
    $sigla = strtoupper(trim((string) $provinciaSigla));
    // Geocoders return bilingual names as "Bolzano - Bozen" or "Aosta/Aoste"
    $names = [$comune];
    foreach (preg_split('~\s+-\s+|/~u', $comune) as $part) {
        $part = trim($part);
        if ($part !== '' && !in_array($part, $names, true)) {
            $names[] = $part;
        }
    }
    $columns = 'nome_ente, tipo_ente, provincia, pec, email_ordinaria';
    try {
        // 1. Official name
        $stmt = $pdo->prepare("SELECT $columns FROM enti_pec WHERE tipo_ente = 'comune' AND nome_ente = ?");
        foreach ($names as $name) {
            $stmt->execute(['Comune di ' . $name]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($rows) === 1) {
                return $rows[0];
            }
            if (count($rows) > 1) {
                // Same name in more than one province
                $same = array_values(array_filter($rows, function ($row) use ($sigla) {
                    return $sigla !== '' && strtoupper((string) $row['provincia']) === $sigla;
                }));
                return count($same) === 1 ? $same[0] : null;
            }
        }
        // 2. Same province and same name once accents, punctuation and articles are removed
        if ($sigla === '') {
            return null;
        }
        $keys = array_map('linfa_comune_key', $names);
        $stmt = $pdo->prepare("SELECT $columns FROM enti_pec WHERE tipo_ente = 'comune' AND provincia = ?");
        $stmt->execute([$sigla]);
        $same = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (in_array(linfa_comune_key((string) $row['nome_ente']), $keys, true)) {
                $same[] = $row;
            }
        }
        return count($same) === 1 ? $same[0] : null;
    } catch (Exception $e) {
        error_log('LINFA ente lookup error: ' . $e->getMessage());
        return null;
    }
}

/**
 * Municipality and province of a stored report. Reports saved without them
 * are geocoded once and updated. $report needs token, lat, lng, comune and
 * provincia_sigla.
 */
function linfa_report_luogo(PDO $pdo, array $report): array
{
    if (!empty($report['comune'])) {
        return ['comune' => $report['comune'], 'provincia_sigla' => $report['provincia_sigla'] ?? null];
    }
    if (empty($report['lat']) || empty($report['lng']) || empty($report['token'])) {
        return ['comune' => null, 'provincia_sigla' => null];
    }
    $luogo = linfa_reverse_geocode($report['lat'], $report['lng']);
    if ($luogo['comune']) {
        try {
            $pdo->prepare('UPDATE reports SET comune = ?, comune_slug = ?, provincia = ?, provincia_sigla = ?, regione = ?, cap = ? WHERE token = ? AND comune IS NULL')
                ->execute([$luogo['comune'], $luogo['comune_slug'], $luogo['provincia'], $luogo['provincia_sigla'], $luogo['regione'], $luogo['cap'], $report['token']]);
        } catch (Exception $e) {
            error_log('LINFA report place update error: ' . $e->getMessage());
        }
    }
    return ['comune' => $luogo['comune'], 'provincia_sigla' => $luogo['provincia_sigla']];
}

/** Entry in enti_pec of the municipality of a stored report, or null. */
function linfa_find_report_comune(PDO $pdo, array $report): ?array
{
    $luogo = linfa_report_luogo($pdo, $report);
    return linfa_find_comune($pdo, $luogo['comune'], $luogo['provincia_sigla']);
}

/** Heritage office (sovrintendenza) of a province, or null. */
function linfa_find_sovrintendenza(PDO $pdo, ?string $provinciaSigla): ?array
{
    if (!$provinciaSigla) {
        return null;
    }
    try {
        $stmt = $pdo->prepare("SELECT nome_ente, tipo_ente, provincia, pec, email_ordinaria FROM enti_pec WHERE tipo_ente = 'sovrintendenza' AND provincia = ? ORDER BY nome_ente ASC LIMIT 1");
        $stmt->execute([$provinciaSigla]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    } catch (Exception $e) {
        error_log('LINFA sovrintendenza lookup error: ' . $e->getMessage());
        return null;
    }
}

<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Checks on the values received from the forms.
 */

/**
 * Italian tax code of a person: format and check character. Codes where
 * digits are replaced by letters (omocodia) are accepted.
 */
function linfa_codice_fiscale_valido(string $cf): bool
{
    if (!preg_match('/^[A-Z]{6}[0-9LMNPQRSTUV]{2}[ABCDEHLMPRST][0-9LMNPQRSTUV]{2}[A-Z][0-9LMNPQRSTUV]{3}[A-Z]$/', $cf)) {
        return false;
    }
    $odd = [
        '0' => 1, '1' => 0, '2' => 5, '3' => 7, '4' => 9, '5' => 13, '6' => 15, '7' => 17, '8' => 19, '9' => 21,
        'A' => 1, 'B' => 0, 'C' => 5, 'D' => 7, 'E' => 9, 'F' => 13, 'G' => 15, 'H' => 17, 'I' => 19, 'J' => 21,
        'K' => 2, 'L' => 4, 'M' => 18, 'N' => 20, 'O' => 11, 'P' => 3, 'Q' => 6, 'R' => 8, 'S' => 12, 'T' => 14,
        'U' => 16, 'V' => 10, 'W' => 22, 'X' => 25, 'Y' => 24, 'Z' => 23,
    ];
    $sum = 0;
    for ($i = 0; $i < 15; $i++) {
        $c = $cf[$i];
        if ($i % 2 === 0) {
            $sum += $odd[$c];
        } else {
            $sum += ctype_digit($c) ? (int) $c : ord($c) - 65;
        }
    }
    return $cf[15] === chr(65 + $sum % 26);
}

/** Latitude and longitude as numbers inside their ranges. */
function linfa_coordinate_valide($lat, $lng): bool
{
    return is_numeric($lat) && is_numeric($lng)
        && (float) $lat >= -90 && (float) $lat <= 90
        && (float) $lng >= -180 && (float) $lng <= 180;
}

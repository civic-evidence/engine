<?php
// SPDX-FileCopyrightText: 2026 Piantando S.r.l. Societa Benefit and contributors
// SPDX-License-Identifier: EUPL-1.2

/**
 * Anti-spam check with ALTCHA (proof of work, self-hosted, no third-party
 * requests, no cookies). Enabled when ALTCHA_HMAC_KEY is set.
 */

use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\ChallengeOptions;

require_once __DIR__ . '/../vendor/autoload.php';

function captcha_enabled(): bool
{
    return defined('ALTCHA_HMAC_KEY') && ALTCHA_HMAC_KEY !== '';
}

/** Widget markup; the solved payload is submitted in the field "altcha". */
function captcha_widget(): string
{
    if (!captcha_enabled()) {
        return '';
    }
    return '<script type="module" src="assets/altcha/altcha.js"></script>'
        . '<altcha-widget challengeurl="api/altcha_challenge.php" name="altcha" hidefooter'
        . ' strings=\'{"label":"Non sono un robot","verified":"Verificato","verifying":"Verifica in corso...","error":"Verifica non riuscita, riprova.","expired":"Verifica scaduta, riprova.","waitAlert":"Verifica in corso, attendi..."}\'>'
        . '</altcha-widget>';
}

function captcha_challenge(): array
{
    $altcha = new Altcha(ALTCHA_HMAC_KEY);
    $challenge = $altcha->createChallenge(new ChallengeOptions(
        maxNumber: 100000,
        expires: (new DateTimeImmutable())->add(new DateInterval('PT10M')),
    ));
    return [
        'algorithm' => $challenge->algorithm,
        'challenge' => $challenge->challenge,
        'maxnumber' => $challenge->maxNumber,
        'salt'      => $challenge->salt,
        'signature' => $challenge->signature,
    ];
}

function captcha_verify(?string $payload): bool
{
    if (!captcha_enabled()) {
        return true;
    }
    if ($payload === null || $payload === '') {
        return false;
    }
    try {
        return (new Altcha(ALTCHA_HMAC_KEY))->verifySolution($payload, true);
    } catch (Throwable $e) {
        error_log('captcha verify error: ' . $e->getMessage());
        return false;
    }
}

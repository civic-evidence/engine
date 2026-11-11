<?php
/**
 * ============================================================
 * LINFA — Telegram Bot Notification
 * ============================================================
 * Invia notifiche al canale Telegram quando arriva una nuova
 * segnalazione. Configurazione in config.php o linfa_settings.
 * ============================================================
 */

function linfa_telegram_notify($pdo, $data)
{
    // Leggi config da linfa_settings (DB)
    $botToken = linfa_get_setting($pdo, 'telegram_bot_token', '');
    $chatId   = linfa_get_setting($pdo, 'telegram_chat_id', '');

    // Se non configurato, esci silenziosamente
    if (!$botToken || !$chatId) {
        return false;
    }

    $token     = $data['token']      ?? '';
    $indirizzo = $data['indirizzo']   ?? 'N/D';
    $tipoDanno = $data['tipo_danno']  ?? '';
    $lat       = $data['lat']         ?? '';
    $lng       = $data['lng']         ?? '';
    $note      = $data['note']        ?? '';
    $publicUrl = rtrim(BASE_URL, '/') . '/' . urlencode($token);

    $tipi = [
        'taglio'        => 'Taglio abusivo',
        'capitozzatura' => 'Capitozzatura',
        'altro'         => 'Altro danno',
    ];
    $tipoLabel = $tipi[$tipoDanno] ?? $tipoDanno;

    // Componi il messaggio con emoji e Markdown
    $message  = "🌳 *Nuova segnalazione LINFA*\n\n";
    $message .= "📍 *Luogo:* " . linfa_tg_escape($indirizzo) . "\n";
    $message .= "⚠️ *Tipo:* " . linfa_tg_escape($tipoLabel) . "\n";
    $message .= "🔖 *Token:* `" . $token . "`\n";

    if ($lat && $lng) {
        $message .= "🗺 *GPS:* " . $lat . ", " . $lng . "\n";
    }

    if ($note) {
        $noteShort = mb_strlen($note) > 200 ? mb_substr($note, 0, 200) . '…' : $note;
        $message .= "📝 *Note:* " . linfa_tg_escape($noteShort) . "\n";
    }

    $message .= "\n[Vedi segnalazione](" . $publicUrl . ")";

    // Invia via Telegram Bot API
    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";

    $payload = [
        'chat_id'    => $chatId,
        'text'       => $message,
        'parse_mode' => 'Markdown',
        'disable_web_page_preview' => false,
    ];

    // Se ci sono coordinate, invia anche la posizione
    $ctx = stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => "Content-Type: application/json\r\n",
            'content' => json_encode($payload),
            'timeout' => 10,
            'ignore_errors' => true,
        ],
    ]);

    $result = @file_get_contents($url, false, $ctx);

    // Opzionale: invia anche la posizione GPS come messaggio separato
    if ($lat && $lng && $result) {
        $locPayload = [
            'chat_id'   => $chatId,
            'latitude'  => (float) $lat,
            'longitude' => (float) $lng,
        ];
        $locCtx = stream_context_create([
            'http' => [
                'method'  => 'POST',
                'header'  => "Content-Type: application/json\r\n",
                'content' => json_encode($locPayload),
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);
        @file_get_contents("https://api.telegram.org/bot{$botToken}/sendLocation", false, $locCtx);
    }

    if ($result) {
        $response = json_decode($result, true);
        return isset($response['ok']) && $response['ok'] === true;
    }

    return false;
}

/**
 * Escaping per Markdown v1 di Telegram
 */
function linfa_tg_escape($text)
{
    return str_replace(
        ['_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!'],
        ['\\_', '\\*', '\\[', '\\]', '\\(', '\\)', '\\~', '\\`', '\\>', '\\#', '\\+', '\\-', '\\=', '\\|', '\\{', '\\}', '\\.', '\\!'],
        $text
    );
}

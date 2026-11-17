<?php
/**
 * ============================================================
 * PlasticPull — Telegram Bot Notification
 * ============================================================
 */

function pp_telegram_notify($pdo, $data)
{
    $botToken = pp_get_setting($pdo, 'telegram_bot_token', '');
    $chatId   = pp_get_setting($pdo, 'telegram_chat_id', '');

    if (!$botToken || !$chatId) {
        return false;
    }

    $token     = $data['token']      ?? '';
    $indirizzo = $data['indirizzo']   ?? 'N/D';
    $tipoRifiuto = $data['tipo_rifiuto'] ?? '';
    $lat       = $data['lat']         ?? '';
    $lng       = $data['lng']         ?? '';
    $note      = $data['note']        ?? '';
    $publicUrl = rtrim(BASE_URL, '/') . '/' . urlencode($token);

    $tipi = [
        'plastica'     => 'Rifiuti in plastica',
        'ingombranti'  => 'Rifiuti ingombranti',
        'edili'        => 'Rifiuti edili/inerti',
        'organici'     => 'Rifiuti organici',
        'pericolosi'   => 'Rifiuti pericolosi',
        'misti'        => 'Rifiuti misti',
        'altro'        => 'Altro',
    ];
    $tipoLabel = $tipi[$tipoRifiuto] ?? $tipoRifiuto;

    $message  = "🗑 *Nuova segnalazione rifiuti*\n\n";
    $message .= "📍 *Luogo:* " . pp_tg_escape($indirizzo) . "\n";
    $message .= "⚠️ *Tipo:* " . pp_tg_escape($tipoLabel) . "\n";
    $message .= "🔖 *Token:* `" . $token . "`\n";

    if ($lat && $lng) {
        $message .= "🗺 *GPS:* " . $lat . ", " . $lng . "\n";
    }

    if ($note) {
        $noteShort = mb_strlen($note) > 200 ? mb_substr($note, 0, 200) . '…' : $note;
        $message .= "📝 *Note:* " . pp_tg_escape($noteShort) . "\n";
    }

    $message .= "\n[Vedi segnalazione](" . $publicUrl . ")";

    $url = "https://api.telegram.org/bot{$botToken}/sendMessage";
    $payload = [
        'chat_id'    => $chatId,
        'text'       => $message,
        'parse_mode' => 'Markdown',
        'disable_web_page_preview' => false,
    ];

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

function pp_tg_escape($text)
{
    return str_replace(
        ['_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!'],
        ['\\_', '\\*', '\\[', '\\]', '\\(', '\\)', '\\~', '\\`', '\\>', '\\#', '\\+', '\\-', '\\=', '\\|', '\\{', '\\}', '\\.', '\\!'],
        $text
    );
}

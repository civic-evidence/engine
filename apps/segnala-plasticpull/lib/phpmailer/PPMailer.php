<?php
/**
 * ============================================================
 * PlasticPull — Mailer con fallback
 * ============================================================
 * Strategia:
 * 1. Se SMTP configurato → usa PHPMailer
 * 2. Fallback → usa mail() nativo PHP (funziona su OVH)
 * ============================================================
 */

class PPMailer
{
    /**
     * Invio semplice (un destinatario)
     */
    public function send($to, $subject, $htmlBody, $attachmentPath = null, $attachmentName = null)
    {
        // Prova SMTP se configurato
        if (defined('SMTP_HOST') && SMTP_HOST !== '') {
            return $this->sendViaSMTP($to, $subject, $htmlBody, $attachmentPath, $attachmentName);
        }

        // Fallback: mail() nativo
        return $this->sendViaNative($to, $subject, $htmlBody, $attachmentPath, $attachmentName);
    }

    /**
     * Invio con CC
     */
    public function sendWithCc($to, $cc, $subject, $htmlBody, $attachmentPath = null, $attachmentName = null, $fromEmail = null, $fromName = null)
    {
        if (defined('SMTP_HOST') && SMTP_HOST !== '') {
            return $this->sendViaSMTP($to, $subject, $htmlBody, $attachmentPath, $attachmentName, $cc, $fromEmail, $fromName);
        }

        return $this->sendViaNative($to, $subject, $htmlBody, $attachmentPath, $attachmentName, $cc, $fromEmail, $fromName);
    }

    private function sendViaSMTP($to, $subject, $htmlBody, $attachmentPath = null, $attachmentName = null, $cc = null, $fromEmail = null, $fromName = null)
    {
        $phpmailerFile = __DIR__ . '/../../vendor/autoload.php';

        if (!file_exists($phpmailerFile)) {
            error_log('PPMailer: PHPMailer non trovato, fallback a mail() nativo');
            return $this->sendViaNative($to, $subject, $htmlBody, $attachmentPath, $attachmentName, $cc, $fromEmail, $fromName);
        }
        require_once $phpmailerFile;

        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = SMTP_HOST;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASS;
            $secure = defined('SMTP_SECURE') ? SMTP_SECURE : '';
            if ($secure === 'none') {
                $mail->SMTPSecure  = '';
                $mail->SMTPAutoTLS = false;
            } elseif ($secure === 'smtps' || ($secure === '' && SMTP_PORT == 465)) {
                $mail->SMTPSecure = 'ssl';
            } else {
                $mail->SMTPSecure = 'tls';
            }
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(
                $fromEmail ?: SMTP_FROM,
                $fromName  ?: SMTP_FROM_NAME
            );
            $mail->addAddress($to);
            if ($cc) $mail->addCC($cc);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

            if ($attachmentPath && file_exists($attachmentPath)) {
                $mail->addAttachment($attachmentPath, $attachmentName ?: basename($attachmentPath));
            }

            return $mail->send();
        } catch (\Exception $e) {
            error_log('PPMailer SMTP error: ' . $e->getMessage());
            return $this->sendViaNative($to, $subject, $htmlBody, $attachmentPath, $attachmentName, $cc, $fromEmail, $fromName);
        }
    }

    private function sendViaNative($to, $subject, $htmlBody, $attachmentPath = null, $attachmentName = null, $cc = null, $fromEmail = null, $fromName = null)
    {
        $from = $fromEmail ?: ((defined('SMTP_FROM') && SMTP_FROM !== '') ? SMTP_FROM : (defined('SMTP_USER') ? SMTP_USER : ''));
        $name = $fromName  ?: (defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'PlasticPull Segnalazioni');

        $boundary = md5(uniqid(time()));

        $headers  = "From: {$name} <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        if ($cc) $headers .= "CC: {$cc}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";

        if ($attachmentPath && file_exists($attachmentPath)) {
            $headers .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n";

            $body  = "--{$boundary}\r\n";
            $body .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($htmlBody)) . "\r\n";

            $fileData = file_get_contents($attachmentPath);
            $fileName = $attachmentName ?: basename($attachmentPath);
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Type: application/pdf; name=\"{$fileName}\"\r\n";
            $body .= "Content-Disposition: attachment; filename=\"{$fileName}\"\r\n";
            $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $body .= chunk_split(base64_encode($fileData)) . "\r\n";
            $body .= "--{$boundary}--";
        } else {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $body = $htmlBody;
        }

        return @mail($to, $subject, $body, $headers);
    }
}

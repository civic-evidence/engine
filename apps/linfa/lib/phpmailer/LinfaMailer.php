<?php
require_once __DIR__ . '/../../vendor/autoload.php';
/**
 * LinfaMailer v5 (21/09/2026)
 *
 * Invio email di LINFA esclusivamente tramite SMTP autenticato (Brevo) con PHPMailer.
 * Sostituisce la v4, che usava mail() di PHP: OVH blocca gli invii senza
 * autenticazione SMTP. Nessun ripiego su mail(): se l'invio SMTP fallisce il
 * metodo restituisce false e scrive il motivo nel log PHP.
 *
 * Credenziali in config.php: SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS,
 * SMTP_FROM, SMTP_FROM_NAME. Interfaccia pubblica invariata: send(), sendWithCc().
 */


use PHPMailer\PHPMailer\PHPMailer;

class LinfaMailer
{
    private $smtpHost;
    private $smtpUser;
    private $smtpPass;
    private $smtpPort;
    private $smtpFrom;
    private $smtpFromName;

    public function __construct()
    {
        $this->smtpHost     = defined('SMTP_HOST') ? SMTP_HOST : '';
        $this->smtpUser     = defined('SMTP_USER') ? SMTP_USER : '';
        $this->smtpPass     = defined('SMTP_PASS') ? SMTP_PASS : '';
        $this->smtpPort     = defined('SMTP_PORT') ? (int) SMTP_PORT : 587;
        $this->smtpFrom     = (defined('SMTP_FROM') && SMTP_FROM !== '') ? SMTP_FROM : (defined('SMTP_USER') ? SMTP_USER : '');
        $this->smtpFromName = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'LINFA';
    }

    /**
     * Invia email HTML con allegato PDF opzionale.
     */
    public function send($to, $subject, $htmlBody, $attachPath = null, $attachName = null)
    {
        error_log("LINFA MAIL v5: send to=$to | subject=$subject");
        return $this->invia($to, null, null, $subject, $htmlBody, $attachPath, $attachName, $this->smtpFromName, null);
    }

    /**
     * Invia email con CC (al Comune con copia all'utente) e BCC opzionale.
     * Il mittente resta l'indirizzo di servizio SMTP_FROM; il nome visualizzato
     * è quello dell'utente ("Nome Cognome (via LINFA)") e il Reply-To punta
     * alla sua email, così il Comune risponde a lui.
     */
    public function sendWithCc($to, $cc, $subject, $htmlBody, $attachPath = null, $attachName = null, $fromEmail = null, $fromName = null, $bcc = null)
    {
        error_log("LINFA MAIL v5: sendWithCc to=$to | cc=$cc | bcc=" . ($bcc ?: 'none') . " | subject=$subject");
        $displayName = $fromName ?: $this->smtpFromName;
        if ($fromEmail && $fromName) {
            $displayName = $fromName . ' (via LINFA)';
        }
        $replyTo = $fromEmail ?: $cc;
        return $this->invia($to, $cc, $bcc, $subject, $htmlBody, $attachPath, $attachName, $displayName, $replyTo);
    }

    private function invia($to, $cc, $bcc, $subject, $htmlBody, $attachPath, $attachName, $displayName, $replyTo)
    {
        if (!$this->smtpHost || !$this->smtpUser || !$this->smtpPass) {
            error_log('LINFA MAIL v5: SMTP non configurato in config.php, invio annullato');
            return false;
        }

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = $this->smtpHost;
            $mail->Port       = $this->smtpPort;
            $mail->SMTPAuth   = true;
            $mail->AuthType   = 'LOGIN';
            $mail->Username   = $this->smtpUser;
            $mail->Password   = $this->smtpPass;
            $secure = defined('SMTP_SECURE') ? SMTP_SECURE : '';
            if ($secure === 'none') {
                $mail->SMTPSecure  = '';
                $mail->SMTPAutoTLS = false;
            } elseif ($secure === 'smtps' || ($secure === '' && $this->smtpPort === 465)) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
            $mail->Timeout    = 20;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($this->smtpFrom, $displayName);
            $mail->addAddress($to);
            if ($cc) {
                $mail->addCC($cc);
            }
            if ($bcc) {
                $mail->addBCC($bcc);
            }
            if ($replyTo) {
                $mail->addReplyTo($replyTo);
            }

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;

            if ($attachPath && file_exists($attachPath)) {
                $mail->addAttachment($attachPath, $attachName ?: basename($attachPath), PHPMailer::ENCODING_BASE64, 'application/pdf');
            }

            $mail->send();
            error_log("LINFA MAIL v5: SMTP OK -> $to");
            return true;
        } catch (\Throwable $e) {
            error_log('LINFA MAIL v5: SMTP errore -> ' . $mail->ErrorInfo);
            return false;
        }
    }
}

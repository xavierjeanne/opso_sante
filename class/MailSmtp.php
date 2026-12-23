<?php
use PHPMailer\PHPMailer\PHPMailer;

require_once DIR_ABSO . 'vendor/phpmailer-6.12.0/Exception.php';
require_once DIR_ABSO . 'vendor/phpmailer-6.12.0/PHPMailer.php';
require_once DIR_ABSO . 'vendor/phpmailer-6.12.0/SMTP.php';

/** Envoi des e-mails de la plateforme (SMTP, connexion chiffrée). */
class MailSmtp
{
    /** $corps : HTML déjà échappé. Retourne false si le message n'est pas parti. */
    public static function envoyer(string $destinataire, string $sujet, string $corps): bool
    {
        $html = '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"></head>'
            . '<body style="margin:0;padding:40px 0;background:#f5f5f5;font-family:Arial,sans-serif;font-size:15px;color:#333">'
            . '<table align="center" width="600" cellpadding="24" cellspacing="0" style="background:#fff;border:1px solid #ddd">'
            . '<tr><td style="background:#1d1e1c;border-bottom:5px solid #24a63c;color:#fff;font-size:22px">' . Security::e($sujet) . '</td></tr>'
            . '<tr><td>' . $corps . '<p style="color:#777;font-size:12px">Message automatique, merci de ne pas y répondre.</p></td></tr>'
            . '</table></body></html>';

        if (!SEND_MAIL) {
            return ENVIR === 'dev' && self::ecrireFichier($destinataire, $html);
        }
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->CharSet    = PHPMailer::CHARSET_UTF8;
            $mail->Host       = SMTP_HOST;
            $mail->Port       = SMTP_PORT;
            $mail->SMTPAuth   = true;
            $mail->Username   = SMTP_USER;
            $mail->Password   = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_PORT === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Timeout    = 15;
            $mail->setFrom(MAIL_FROM, SOCIETE);
            $mail->addAddress($destinataire);
            $mail->isHTML(true);
            $mail->Subject = $sujet;
            $mail->Body    = $html;
            $mail->AltBody = trim(html_entity_decode(strip_tags(preg_replace('/<a href="([^"]+)">([^<]+)<\/a>/', '$2 : $1', $corps)), ENT_QUOTES, 'UTF-8'));
            $mail->send();
            return true;
        } catch (Throwable $e) {
            error_log('MailSmtp ' . $e->getMessage());
            return false;
        }
    }

    /** Développement : le message est écrit dans logs/mails/ (dossier interdit au web). */
    private static function ecrireFichier(string $destinataire, string $html): bool
    {
        $dir = DIR_ABSO . 'logs/mails';
        if (!is_dir($dir) && !@mkdir($dir, 0770, true)) {
            error_log('MailSmtp : dossier logs/ non accessible en écriture');
            return false;
        }
        $nom = date('Ymd-His') . '-' . preg_replace('/[^a-z0-9]+/i', '_', $destinataire) . '.html';
        return @file_put_contents($dir . '/' . $nom, $html) !== false;
    }
}

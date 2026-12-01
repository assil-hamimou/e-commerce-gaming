<?php
/** Sends customer order and delivery messages through private SMTP settings. */
final class OrderMailer
{
    public static function sendOrderReceived(array $order): bool
    {
        $lines = [];
        foreach ($order['items'] as $item) {
            $lines[] = $item['title'] . ' × ' . (int)$item['quantity'];
        }
        $body = '<p>Nous avons enregistré votre commande <strong>#' . (int)$order['id'] . '</strong>.</p>'
            . '<p>Articles : ' . htmlspecialchars(implode(', ', $lines), ENT_QUOTES, 'UTF-8') . '</p>'
            . '<p>Total : <strong>' . number_format((float)$order['total'], 2, ',', ' ') . ' DH</strong></p>'
            . '<p>Nous vous enverrons un second message après confirmation du paiement.</p>';
        $text = "Commande #{$order['id']} enregistrée. Total : " . number_format((float)$order['total'], 2, ',', ' ') . " DH. Le code produit sera envoyé après confirmation du paiement.";
        return self::send($order['email'], 'Commande A2SIL #' . (int)$order['id'] . ' enregistrée', $body, $text);
    }

    public static function sendProductCodes(array $order): bool
    {
        $sections = [];
        $text = "Paiement confirmé pour la commande #{$order['id']}. Voici vos codes :\n\n";
        foreach ($order['items'] as $item) {
            $codes = array_map(static fn($code) => (string)$code, $item['codes']);
            $sections[] = '<section><h3>' . htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') . '</h3><ul>'
                . implode('', array_map(static fn($code) => '<li><code>' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '</code></li>', $codes))
                . '</ul></section>';
            $text .= $item['title'] . "\n" . implode("\n", $codes) . "\n\n";
        }
        $body = '<p>Le paiement de la commande <strong>#' . (int)$order['id'] . '</strong> est confirmé.</p>'
            . implode('', $sections) . '<p>Conservez ces codes et ne les partagez pas.</p>';
        return self::send($order['email'], 'Paiement confirmé — vos codes A2SIL #' . (int)$order['id'], $body, $text);
    }

    private static function send(string $recipient, string $subject, string $html, string $text): bool
    {
        if (!MAIL_ENABLED || !MAIL_HOST || !MAIL_USERNAME || !MAIL_PASSWORD || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            error_log('A2SIL mail not sent: SMTP is disabled or incompletely configured.');
            return false;
        }

        $autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            error_log('A2SIL mail not sent: run composer install to install PHPMailer.');
            return false;
        }
        require_once $autoload;

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = MAIL_USERNAME;
            $mail->Password = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = MAIL_PORT;
            $mail->CharSet = PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
            $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
            $mail->addAddress($recipient);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = '<div style="font:16px/1.6 Arial,sans-serif;color:#182236">' . $html . '<hr><p>A2SIL — Jeux et crédits numériques</p></div>';
            $mail->AltBody = $text;
            $mail->send();
            return true;
        } catch (Throwable $error) {
            error_log('A2SIL SMTP error: ' . $error->getMessage());
            return false;
        }
    }
}

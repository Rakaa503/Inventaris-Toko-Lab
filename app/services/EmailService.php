<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

final class EmailService
{
    public function sendRegistrationOtp(
        string $recipient,
        string $code
    ): void {
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Alamat email tidak valid.');
        }

        if (!preg_match('/^\d{6}$/', $code)) {
            throw new InvalidArgumentException('Kode OTP tidak valid.');
        }

        $host = Env::get('MAIL_HOST', 'smtp.gmail.com');
        $port = filter_var(
            Env::get('MAIL_PORT', '587'),
            FILTER_VALIDATE_INT
        );
        $username = Env::get('MAIL_USERNAME');
        $password = Env::get('MAIL_PASSWORD');
        $fromAddress = Env::get('MAIL_FROM_ADDRESS');
        $fromName = Env::get('MAIL_FROM_NAME', 'LabStock');
        $encryption = strtolower(
            Env::get('MAIL_ENCRYPTION', 'tls') ?? 'tls'
        );

        if (
            !is_string($host) || $host === ''
            || $port === false || $port < 1 || $port > 65535
            || !is_string($username) || $username === ''
            || !is_string($password) || $password === ''
            || !is_string($fromAddress)
            || !filter_var($fromAddress, FILTER_VALIDATE_EMAIL)
            || !in_array($encryption, ['tls', 'ssl'], true)
        ) {
            throw new RuntimeException(
                'Konfigurasi email belum lengkap atau tidak valid.'
            );
        }

        if (!extension_loaded('openssl')) {
            throw new RuntimeException(
                'Ekstensi OpenSSL diperlukan untuk SMTP.'
            );
        }

        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = preg_replace('/\s+/', '', $password);
        $mail->SMTPSecure = $encryption === 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = $port;
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->Timeout = 15;
        $mail->SMTPDebug = 0;

        $mail->setFrom($fromAddress, $fromName);
        $mail->addAddress($recipient);

        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi Email LabStock';

        $safeName = htmlspecialchars(
            $fromName,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $mail->Body = '
            <!DOCTYPE html>
            <html lang="id">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Verifikasi Email</title>
            </head>
            <body style="font-family:Arial,sans-serif;color:#24292f;background:#f6f8fa;padding:24px">
                <div style="max-width:480px;margin:auto;background:#fff;border:1px solid #d0d7de;border-radius:8px;padding:28px">
                    <h2 style="margin-top:0">' . $safeName . '</h2>
                    <p>Gunakan kode berikut untuk memverifikasi alamat email pendaftaran Anda.</p>
                    <div style="font-size:32px;font-weight:bold;letter-spacing:8px;text-align:center;padding:20px;background:#f6f8fa;border-radius:6px">'
                        . $code .
                    '</div>
                    <p>Kode berlaku selama <strong>5 menit</strong>.</p>
                    <p>Jangan bagikan kode ini kepada siapa pun.</p>
                    <p style="font-size:12px;color:#656d76">Jika Anda tidak meminta kode ini, abaikan email ini.</p>
                </div>
            </body>
            </html>
        ';

        $mail->AltBody =
            "Kode verifikasi LabStock: {$code}\n"
            . "Kode berlaku selama 5 menit. Jangan bagikan kode ini.";

        $mail->send();
    }
}
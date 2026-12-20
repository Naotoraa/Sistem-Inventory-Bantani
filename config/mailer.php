<?php

/**
 * Membaca respons SMTP multi-baris dan memastikan kode status sesuai harapan.
 */
function app_smtp_expect($socket, array $expectedCodes, ?string &$errorMessage = null): bool
{
    $response = '';
    while (($line = fgets($socket, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }

    if ($response === '') {
        $errorMessage = 'Tidak ada respons dari server SMTP.';
        return false;
    }

    $code = (int) substr($response, 0, 3);
    if (!in_array($code, $expectedCodes, true)) {
        $errorMessage = 'SMTP error (' . $code . '): ' . trim($response);
        return false;
    }

    return true;
}

/**
 * Mengirim perintah SMTP dan memvalidasi kode responsnya.
 */
function app_smtp_command($socket, string $command, array $expectedCodes, ?string &$errorMessage = null): bool
{
    if (fwrite($socket, $command . "\r\n") === false) {
        $errorMessage = 'Gagal mengirim perintah ke server SMTP.';
        return false;
    }

    return app_smtp_expect($socket, $expectedCodes, $errorMessage);
}

/**
 * Mengirim email HTML menggunakan SMTP (jika dikonfigurasi) atau fungsi mail() bawaan PHP.
 */
function app_send_mail(string $toEmail, string $toName, string $subject, string $htmlBody, ?string &$errorMessage = null): bool
{
    $config = require __DIR__ . '/mail_config.php';
    $fromEmail = $config['from_email'] ?: 'no-reply@localhost';
    $fromName = $config['from_name'] ?: 'Inventory Bantani';

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $encodedFromName = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
    $encodedToName = $toName !== '' ? '=?UTF-8?B?' . base64_encode($toName) . '?=' : '';
    $toHeader = $encodedToName !== '' ? "{$encodedToName} <{$toEmail}>" : $toEmail;

    if (empty($config['host'])) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            "From: {$encodedFromName} <{$fromEmail}>",
            "Reply-To: {$fromEmail}",
        ];
        $sent = @mail($toEmail, $encodedSubject, $htmlBody, implode("\r\n", $headers));
        if (!$sent) {
            $errorMessage = 'Pengiriman email gagal. Konfigurasi SMTP belum diatur di config/mail_config.php atau environment variable.';
        }
        return $sent;
    }

    $host = (string) $config['host'];
    $port = (int) ($config['port'] ?: 587);
    $encryption = (string) ($config['encryption'] ?: 'tls');
    $transportHost = $encryption === 'ssl' ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";

    $socket = @stream_socket_client($transportHost, $errno, $errstr, 15);
    if (!$socket) {
        $errorMessage = "Gagal terhubung ke server SMTP ({$host}:{$port}): {$errstr} ({$errno})";
        return false;
    }

    stream_set_timeout($socket, 15);

    if (!app_smtp_expect($socket, [220], $errorMessage)) {
        fclose($socket);
        return false;
    }

    $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!app_smtp_command($socket, "EHLO {$serverName}", [250], $errorMessage)) {
        fclose($socket);
        return false;
    }

    if ($encryption === 'tls') {
        if (!app_smtp_command($socket, 'STARTTLS', [220], $errorMessage)) {
            fclose($socket);
            return false;
        }
        if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $errorMessage = 'Gagal mengaktifkan enkripsi TLS pada koneksi SMTP.';
            fclose($socket);
            return false;
        }
        if (!app_smtp_command($socket, "EHLO {$serverName}", [250], $errorMessage)) {
            fclose($socket);
            return false;
        }
    }

    if (!empty($config['username'])) {
        if (
            !app_smtp_command($socket, 'AUTH LOGIN', [334], $errorMessage)
            || !app_smtp_command($socket, base64_encode((string) $config['username']), [334], $errorMessage)
            || !app_smtp_command($socket, base64_encode((string) $config['password']), [235], $errorMessage)
        ) {
            fclose($socket);
            return false;
        }
    }

    if (
        !app_smtp_command($socket, "MAIL FROM:<{$fromEmail}>", [250], $errorMessage)
        || !app_smtp_command($socket, "RCPT TO:<{$toEmail}>", [250, 251], $errorMessage)
        || !app_smtp_command($socket, 'DATA', [354], $errorMessage)
    ) {
        fclose($socket);
        return false;
    }

    $headers = [
        'Date: ' . date('r'),
        "From: {$encodedFromName} <{$fromEmail}>",
        "To: {$toHeader}",
        "Subject: {$encodedSubject}",
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
    ];

    $bodyEncoded = chunk_split(base64_encode($htmlBody));
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $bodyEncoded . "\r\n.";

    if (!app_smtp_command($socket, $message, [250], $errorMessage)) {
        fclose($socket);
        return false;
    }

    app_smtp_command($socket, 'QUIT', [221]);
    fclose($socket);

    return true;
}

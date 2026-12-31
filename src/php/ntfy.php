<?php
/**
 * ntfy publish helper (server-side POST).
 */

/**
 * @return array{ok:bool,error?:string,http_code?:int}
 */
function feuerwehr_ntfy_publish(string $publishUrl, string $message, ?string $title, ?string $bearerToken, ?int $ttlSeconds): array {
    $parts = parse_url($publishUrl);
    if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
        return ['ok' => false, 'error' => 'Ungültige ntfy-URL'];
    }
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return ['ok' => false, 'error' => 'Nur http/https-URLs sind erlaubt'];
    }

    $headers = ['Content-Type: text/plain; charset=utf-8'];
    if ($title !== null && $title !== '') {
        $headers[] = 'Title: ' . str_replace(["\r", "\n"], '', $title);
    }
    if ($ttlSeconds !== null && $ttlSeconds > 0) {
        $headers[] = 'X-Ntfy-TTL: ' . $ttlSeconds;
    }
    if ($bearerToken !== null && $bearerToken !== '') {
        $headers[] = 'Authorization: Bearer ' . str_replace(["\r", "\n"], '', $bearerToken);
    }

    $ch = curl_init($publishUrl);
    if ($ch === false) {
        return ['ok' => false, 'error' => 'curl_init fehlgeschlagen'];
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $message,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        // Ohne diese Option macht libcurl bei 301/302 aus POST ein GET ohne Nachrichtentext;
        // eine 2xx-Antwort darauf würde fälschlich als Versand gewertet.
        CURLOPT_POSTREDIR => CURL_REDIR_POST_ALL,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
    ]);
    curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err !== '') {
        return ['ok' => false, 'error' => $err, 'http_code' => $httpCode];
    }
    if ($httpCode >= 200 && $httpCode < 300) {
        return ['ok' => true, 'http_code' => $httpCode];
    }
    return ['ok' => false, 'error' => 'ntfy HTTP ' . $httpCode, 'http_code' => $httpCode];
}

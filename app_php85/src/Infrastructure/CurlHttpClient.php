<?php

declare(strict_types=1);

namespace App\Infrastructure;

use CURLFile;

final class CurlHttpClient
{
    private static ?\CurlSharePersistentHandle $share = null;

    private static function share(): \CurlSharePersistentHandle
    {
        if (self::$share === null) {
            self::$share = curl_share_init_persistent([
                CURL_LOCK_DATA_DNS,
                CURL_LOCK_DATA_SSL_SESSION,
            ]);
        }

        return self::$share;
    }

    /**
     * @return array{ok: bool, msg: string}
     */
    public function ping(string $url): array
    {
        $ch = curl_init();
        if ($ch === false) {
            return ['ok' => false, 'msg' => 'curl není k dispozici'];
        }

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SHARE, self::share());

        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            return ['ok' => false, 'msg' => $error];
        }
        if ($code !== 200) {
            return ['ok' => false, 'msg' => 'HTTP ' . $code];
        }

        return ['ok' => true, 'msg' => trim((string) $body)];
    }

    public function uploadReport(string $url, string $file): bool
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return false;
        }

        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, ['report' => new CURLFile($file, 'text/plain', basename($file))]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_SHARE, self::share());

        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $res !== false && $code === 200;
    }
}
<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

use Exception;

class CurlFileFetcher implements FileFetcher
{
    public function fetch(string $url, string $saveTo): void
    {
        $fp = fopen($saveTo, 'w+');

        if ($fp === false) {
            throw new Exception('Could not open: ' . $saveTo);
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
        ]);

        curl_exec($ch);
        $error = curl_errno($ch) ? curl_error($ch) : null;
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if ($error !== null || $statusCode !== 200) {
            @unlink($saveTo);

            throw new Exception($error ?? 'Status Code: ' . $statusCode);
        }
    }
}

<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

class VideoIdExtractor
{
    public static function extract(string $link): ?string
    {
        $link = trim($link);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $link)) {
            return $link;
        }

        if (preg_match('~[?&]v=([A-Za-z0-9_-]{11})~', $link, $matches)) {
            return $matches[1];
        }

        if (preg_match('~(?:youtu\.be/|/(?:shorts|embed|live|v)/)([A-Za-z0-9_-]{11})~', $link, $matches)) {
            return $matches[1];
        }

        return null;
    }
}

<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

class InstanceHelper
{
    public static function height(array $stream): int
    {
        foreach (['height'] as $key) {
            if (isset($stream[$key]) && is_numeric($stream[$key])) {
                return (int) $stream[$key];
            }
        }

        foreach (['resolution', 'quality', 'qualityLabel'] as $key) {
            if (isset($stream[$key]) && preg_match('/(\d{3,4})p/', (string) $stream[$key], $matches)) {
                return (int) $matches[1];
            }
        }

        return 0;
    }
}

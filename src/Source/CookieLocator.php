<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

class CookieLocator
{
    public const DEFAULT_FILE_NAME = 'youtube-cookies.txt';

    /**
     * An explicitly configured path always wins. Otherwise, youtube-cookies.txt at the root of the project
     * using the package is used when it exists and is not empty.
     */
    public static function find(?string $configured, ?string $projectRoot): ?string
    {
        if ($configured !== null && $configured !== '') {
            return $configured;
        }

        if ($projectRoot === null || $projectRoot === '') {
            return null;
        }

        $default = rtrim($projectRoot, '/\\') . '/' . self::DEFAULT_FILE_NAME;

        return is_file($default) && filesize($default) > 0 ? $default : null;
    }
}

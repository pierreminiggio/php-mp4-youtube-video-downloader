<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;
use YouTube\Exception\VideoNotFoundException;
use YouTube\Models\StreamFormat;
use YouTube\YouTubeDownloader;

/**
 * athlon1600/youtube-downloader v4 returns a DownloadOptions object holding StreamFormat objects
 * (not arrays), so formats are read through their properties.
 */
class YoutubeDownloaderSource implements DownloadLinkSource
{
    private YouTubeDownloader $yt;

    public function __construct(?YouTubeDownloader $yt = null)
    {
        $this->yt = $yt ?? new YouTubeDownloader();
    }

    public function getName(): string
    {
        return 'youtube-downloader';
    }

    public function find(string $youtubeLink): string
    {
        try {
            $formats = $this->yt->getDownloadLinks($youtubeLink)->getCombinedFormats();
        } catch (VideoNotFoundException $e) {
            throw new Exception(
                'YouTube returned an empty page (it is probably blocking this server\'s IP with its bot detection), '
                . 'the video is not necessarily missing',
                0,
                $e
            );
        }

        $bestHeight = -1;
        $bestUrl = null;

        /** @var StreamFormat $format */
        foreach ($formats as $format) {
            if (! $format->url || strpos((string) $format->mimeType, 'video/mp4') !== 0) {
                continue;
            }

            $height = $format->height ?? $this->heightFromLabel($format->qualityLabel);

            if ($height > $bestHeight) {
                $bestHeight = $height;
                $bestUrl = $format->url;
            }
        }

        if ($bestUrl === null) {
            throw new Exception('No mp4 format with audio and a direct url');
        }

        return $bestUrl;
    }

    private function heightFromLabel(?string $label): int
    {
        return $label !== null && preg_match('/(\d{3,4})p/', $label, $matches) ? (int) $matches[1] : 0;
    }
}

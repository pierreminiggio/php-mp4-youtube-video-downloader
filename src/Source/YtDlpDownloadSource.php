<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;

/**
 * Lets yt-dlp download the best video (up to $maxHeight, h264 when possible) and audio streams and merge them
 * into an mp4. Needs ffmpeg. YouTube only gives a single file with sound up to 360p, hence this source.
 */
class YtDlpDownloadSource implements FileDownloadSource
{
    /**
     * @param string[] $extraArguments See YtDlpSource::argumentsFromOptions()
     */
    public function __construct(
        private CommandRunner $runner,
        private string $binary = 'yt-dlp',
        private array $extraArguments = [],
        private int $maxHeight = 1080
    ) {
    }

    public function getName(): string
    {
        return 'yt-dlp-merge';
    }

    public function download(string $youtubeLink, string $saveTo): void
    {
        // yt-dlp decides the extension and leaves part files around : work on a temporary mp4 then move it
        $temporary = $saveTo . '.ytdlp-' . bin2hex(random_bytes(4)) . '.mp4';

        $result = $this->runner->run(array_merge([
            $this->binary,
            '--no-playlist',
            '--no-warnings',
            '-f',
            $this->format(),
            '--merge-output-format',
            'mp4',
            '-o',
            str_replace('%', '%%', $temporary),
        ], $this->extraArguments, [
            '--',
            $youtubeLink,
        ]));

        try {
            if ($result->exitCode !== 0) {
                throw new Exception(
                    'yt-dlp exited with ' . $result->exitCode . ': ' . YtDlpSource::errorMessage($result->stderr)
                );
            }

            if (! is_file($temporary) || filesize($temporary) === 0) {
                throw new Exception('yt-dlp did not produce a file');
            }

            if (! rename($temporary, $saveTo)) {
                throw new Exception('Could not move the downloaded file to ' . $saveTo);
            }
        } finally {
            foreach (glob(str_replace(['[', ']'], ['\\[', '\\]'], $temporary) . '*') ?: [] as $leftover) {
                @unlink($leftover);
            }
        }
    }

    private function format(): string
    {
        $h = $this->maxHeight;

        return "bv*[height<={$h}][vcodec^=avc1]+ba[ext=m4a]/bv*[height<={$h}]+ba/b[height<={$h}]/b";
    }
}

<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;

class YtDlpSource implements DownloadLinkSource
{
    public function __construct(private CommandRunner $runner, private string $binary = 'yt-dlp')
    {
    }

    public function getName(): string
    {
        return 'yt-dlp';
    }

    public function find(string $youtubeLink): string
    {
        $result = $this->runner->run([
            $this->binary,
            '-g',
            '--no-playlist',
            '--no-warnings',
            '-f',
            'best[ext=mp4][height<=1080]/best[ext=mp4]/best',
            '--',
            $youtubeLink,
        ]);

        if ($result->exitCode !== 0) {
            throw new Exception('yt-dlp exited with ' . $result->exitCode . ': ' . $this->errorMessage($result->stderr));
        }

        foreach (preg_split('/\R/', $result->stdout) as $line) {
            $line = trim($line);

            if (preg_match('~^https?://~', $line)) {
                return $line;
            }
        }

        throw new Exception('yt-dlp printed no url');
    }

    /** Shows the "ERROR:" lines only : yt-dlp's stderr is often full of warnings (old Python, deprecations...) */
    private function errorMessage(string $stderr): string
    {
        $errors = [];

        foreach (preg_split('/\R/', $stderr) as $line) {
            if (strpos(trim($line), 'ERROR:') === 0) {
                $errors[] = trim($line);
            }
        }

        return $errors ? implode(' ', $errors) : trim($stderr);
    }
}

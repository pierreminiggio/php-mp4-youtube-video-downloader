<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;

class YtDlpSource implements DownloadLinkSource
{
    /**
     * @param string[] $extraArguments Added to the yt-dlp command line (cookies, proxy...), see argumentsFromOptions()
     */
    public function __construct(
        private CommandRunner $runner,
        private string $binary = 'yt-dlp',
        private array $extraArguments = []
    ) {
    }

    /**
     * @param array{cookies?: string, proxy?: string, 'js-runtimes'?: string, args?: string[]} $options
     *
     * @return string[]
     */
    public static function argumentsFromOptions(array $options): array
    {
        $arguments = [];

        if (! empty($options['cookies'])) {
            array_push($arguments, '--cookies', $options['cookies']);
        }

        if (! empty($options['proxy'])) {
            array_push($arguments, '--proxy', $options['proxy']);
        }

        if (! empty($options['js-runtimes'])) {
            array_push($arguments, '--js-runtimes', $options['js-runtimes']);
        }

        return array_merge($arguments, $options['args'] ?? []);
    }

    public function getName(): string
    {
        return 'yt-dlp';
    }

    public function find(string $youtubeLink): string
    {
        $result = $this->runner->run(array_merge([
            $this->binary,
            '-g',
            '--no-playlist',
            '--no-warnings',
            '-f',
            'best[ext=mp4][height<=1080]/best[ext=mp4]/best',
        ], $this->extraArguments, [
            '--',
            $youtubeLink,
        ]));

        if ($result->exitCode !== 0) {
            throw new Exception('yt-dlp exited with ' . $result->exitCode . ': ' . self::errorMessage($result->stderr));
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
    public static function errorMessage(string $stderr): string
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

<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Cli;

use Exception;
use InvalidArgumentException;
use PierreMiniggio\MP4YoutubeVideoDownloader\CurlFileFetcher;
use PierreMiniggio\MP4YoutubeVideoDownloader\FileFetcher;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\FileDownloadSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\SourceFactory;
use Throwable;

/**
 * Command line tool to test and debug the sources one by one.
 * Exit codes : 0 success, 1 no source worked, 2 usage error.
 */
class Application
{
    /** @var callable(Arguments): DownloadLinkSource[] */
    private $sourcesFactory;
    /** @var callable(Arguments): FileDownloadSource[] */
    private $fileSourcesFactory;
    private FileFetcher $fetcher;
    /** @var resource */
    private $out;
    /** @var resource */
    private $err;
    /** @var callable(): float */
    private $clock;

    /**
     * @param callable(Arguments): DownloadLinkSource[]|null $sourcesFactory
     * @param resource|null $out
     * @param resource|null $err
     * @param callable(): float|null $clock Seconds, injectable to test durations
     * @param callable(Arguments): FileDownloadSource[]|null $fileSourcesFactory
     */
    public function __construct(
        ?callable $sourcesFactory = null,
        ?FileFetcher $fetcher = null,
        $out = null,
        $err = null,
        ?callable $clock = null,
        ?callable $fileSourcesFactory = null
    ) {
        $this->sourcesFactory = $sourcesFactory
            ?? fn (Arguments $arguments): array => SourceFactory::makeDefault($arguments->yt1d, $arguments->sourceOptions);
        $this->fileSourcesFactory = $fileSourcesFactory
            ?? fn (Arguments $arguments): array => SourceFactory::makeFileSources($arguments->sourceOptions);
        $this->fetcher = $fetcher ?? new CurlFileFetcher();
        $this->out = $out ?? STDOUT;
        $this->err = $err ?? STDERR;
        $this->clock = $clock ?? fn (): float => microtime(true);
    }

    /**
     * @param string[] $args Command line arguments, without the script name
     * @param array<string, string> $env
     */
    public function run(array $args, array $env = []): int
    {
        try {
            $arguments = ArgumentParser::parse($args, $env);
        } catch (InvalidArgumentException $e) {
            $this->write($this->err, $e->getMessage() . "\n\n" . self::usage());

            return 2;
        }

        if ($arguments->help) {
            $this->write($this->out, self::usage());

            return 0;
        }

        $sources = ($this->sourcesFactory)($arguments);
        $fileSources = ($this->fileSourcesFactory)($arguments);

        if ($arguments->listSources) {
            foreach (array_merge($fileSources, $sources) as $source) {
                $this->write($this->out, $source->getName() . "\n");
            }

            return 0;
        }

        if ($arguments->url === null) {
            $this->write($this->err, "Missing video link.\n\n" . self::usage());

            return 2;
        }

        $isSelected = function ($source) use ($arguments): bool {
            return (! $arguments->only || in_array($source->getName(), $arguments->only, true))
                && ! in_array($source->getName(), $arguments->skip, true);
        };
        $available = array_map(fn ($source): string => $source->getName(), array_merge($fileSources, $sources));
        $selectedFiles = array_values(array_filter($fileSources, $isSelected));
        $selected = array_values(array_filter($sources, $isSelected));

        if (! $selected && ! $selectedFiles) {
            $this->write($this->err, 'No source selected. Available: ' . implode(', ', $available) . "\n");

            return 2;
        }

        return $this->trySources($arguments, $selected, $selectedFiles);
    }

    /**
     * @param DownloadLinkSource[] $sources
     * @param FileDownloadSource[] $fileSources Tried first, like the Downloader does
     */
    private function trySources(Arguments $arguments, array $sources, array $fileSources = []): int
    {
        $found = false;

        foreach ($fileSources as $fileSource) {
            $name = $fileSource->getName();

            if ($arguments->out === null) {
                $this->write($this->out, sprintf("[%s] SKIP downloads the file itself, use --out=PATH to try it\n", $name));

                continue;
            }

            $folder = dirname($arguments->out);

            if ($folder !== '' && $folder !== '.' && ! is_dir($folder)) {
                mkdir($folder, 0777, true);
            }

            $start = ($this->clock)();

            try {
                $fileSource->download($arguments->url, $arguments->out);
            } catch (Throwable $e) {
                $this->write($this->out, sprintf(
                    "[%s] FAIL (%d ms) %s: %s\n%s",
                    $name,
                    $this->elapsed($start),
                    get_class($e),
                    $e->getMessage(),
                    $arguments->verbose ? $this->trace($e) : ''
                ));

                continue;
            }

            $this->write($this->out, sprintf("[%s] OK (%d ms)\n", $name, $this->elapsed($start)));
            $this->write($this->out, sprintf("Saved to %s (%s)\n", $arguments->out, $name));

            return 0;
        }

        foreach ($sources as $source) {
            $name = $source->getName();
            $start = ($this->clock)();

            try {
                $link = $source->find($arguments->url);
            } catch (Throwable $e) {
                $this->write($this->out, sprintf(
                    "[%s] FAIL (%d ms) %s: %s\n%s",
                    $name,
                    $this->elapsed($start),
                    get_class($e),
                    $e->getMessage(),
                    $arguments->verbose ? $this->trace($e) : ''
                ));

                continue;
            }

            $this->write($this->out, sprintf("[%s] OK (%d ms) %s\n", $name, $this->elapsed($start), $link));
            $found = true;

            if ($arguments->out !== null) {
                if ($this->download($arguments, $name, $link)) {
                    return 0;
                }

                $found = false;

                continue;
            }

            if (! $arguments->all) {
                return 0;
            }
        }

        if ($found) {
            return 0;
        }

        $this->write($this->out, "No source found a link.\n");

        return 1;
    }

    private function download(Arguments $arguments, string $sourceName, string $link): bool
    {
        $folder = dirname($arguments->out);

        if ($folder !== '' && $folder !== '.' && ! is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        try {
            $this->fetcher->fetch($link, $arguments->out);
        } catch (Exception $e) {
            $this->write($this->out, sprintf("[%s] DOWNLOAD FAIL %s\n", $sourceName, $e->getMessage()));

            return false;
        }

        $this->write($this->out, sprintf("Saved to %s (%s)\n", $arguments->out, $sourceName));

        return true;
    }

    private function elapsed(float $start): int
    {
        return (int) round((($this->clock)() - $start) * 1000);
    }

    private function trace(Throwable $e): string
    {
        $lines = ['    at ' . $e->getFile() . ':' . $e->getLine()];

        foreach (explode("\n", $e->getTraceAsString()) as $line) {
            $lines[] = '    ' . $line;
        }

        return implode("\n", $lines) . "\n";
    }

    /** @param resource $stream */
    private function write($stream, string $text): void
    {
        fwrite($stream, $text);
    }

    public static function usage(): string
    {
        return <<<'TXT'
Usage:
  mp4-youtube-download <youtube-link-or-id> [options]
  mp4-youtube-download --list-sources

Tries every source one by one (the ones writing the file themselves first, they need --out) and prints the result, duration and error of each.
Stops at the first success unless --all is given.

Options:
  --out=PATH               Also download the file to PATH (next source is tried when a download fails)
  --only=a,b               Only use these sources (see --list-sources)
  --skip=a,b               Do not use these sources
  --all                    Keep going after the first success (compare all sources)
  -v, --verbose            Show the stack trace of failures
  --yt-dlp-binary=PATH     yt-dlp binary (default: yt-dlp from the PATH)
  --yt-dlp-cookies=PATH    Netscape cookies.txt passed to yt-dlp (needed when YouTube asks to "confirm you're not a bot")
  --yt-dlp-proxy=URL       Proxy used by yt-dlp (e.g. http://user:pass@host:port)
  --yt-dlp-max-height=N    Max video height of the yt-dlp-merge source (default 1080)
  --yt-dlp-js-runtimes=V   JavaScript runtime for yt-dlp, e.g. deno:/usr/local/bin/deno (needed under cron)
  --yt-dlp-arg=ARG         Extra yt-dlp argument, repeatable (e.g. --yt-dlp-arg=--sleep-requests --yt-dlp-arg=2)
  --cobalt-instance=URL    Enable the cobalt source with this instance
  --cobalt-key=KEY         cobalt API key
  --piped=URL,URL          Piped API instances
  --invidious=URL,URL      Invidious instances
  --yt1d=TOKEN:OWNER:REPO  Enable the yt1d source (GitHub token and the yt1d-api repository)
  -h, --help               Show this help

Environment (keeps secrets out of the shell history):
  MP4YT_COBALT_INSTANCE, MP4YT_COBALT_KEY, MP4YT_YT1D, MP4YT_YTDLP_COOKIES, MP4YT_YTDLP_PROXY

Exit codes: 0 success, 1 no source worked, 2 usage error.

TXT;
    }
}

<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Cli;

use InvalidArgumentException;
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;

class ArgumentParser
{
    /**
     * @param string[] $args Command line arguments, without the script name
     * @param array<string, string> $env Used for secrets, so they don't end up in the shell history / process list
     *
     * @throws InvalidArgumentException
     */
    public static function parse(array $args, array $env = []): Arguments
    {
        $arguments = new Arguments();
        $cobalt = [];
        $yt1d = $env['MP4YT_YT1D'] ?? null;
        $ytDlp = [];

        if (! empty($env['MP4YT_YTDLP_COOKIES'])) {
            $ytDlp['cookies'] = $env['MP4YT_YTDLP_COOKIES'];
        }

        if (! empty($env['MP4YT_YTDLP_PROXY'])) {
            $ytDlp['proxy'] = $env['MP4YT_YTDLP_PROXY'];
        }

        if (! empty($env['MP4YT_COBALT_INSTANCE'])) {
            $cobalt['instance'] = $env['MP4YT_COBALT_INSTANCE'];
        }

        if (! empty($env['MP4YT_COBALT_KEY'])) {
            $cobalt['apiKey'] = $env['MP4YT_COBALT_KEY'];
        }

        foreach ($args as $arg) {
            if ($arg === '-h' || $arg === '--help') {
                $arguments->help = true;
            } elseif ($arg === '-v' || $arg === '--verbose') {
                $arguments->verbose = true;
            } elseif ($arg === '--all') {
                $arguments->all = true;
            } elseif ($arg === '--list-sources') {
                $arguments->listSources = true;
            } elseif (strpos($arg, '--') === 0) {
                $parts = explode('=', substr($arg, 2), 2);
                $name = $parts[0];
                $value = $parts[1] ?? '';

                switch ($name) {
                    case 'out':
                        $arguments->out = $value;
                        break;
                    case 'only':
                        $arguments->only = self::list($value);
                        break;
                    case 'skip':
                        $arguments->skip = self::list($value);
                        break;
                    case 'yt-dlp-binary':
                        $ytDlp['binary'] = $value;
                        break;
                    case 'yt-dlp-cookies':
                        $ytDlp['cookies'] = $value;
                        break;
                    case 'yt-dlp-proxy':
                        $ytDlp['proxy'] = $value;
                        break;
                    case 'yt-dlp-max-height':
                        if (! ctype_digit($value)) {
                            throw new InvalidArgumentException('--yt-dlp-max-height expects a number');
                        }

                        $ytDlp['max-height'] = (int) $value;
                        break;
                    case 'yt-dlp-js-runtimes':
                        $ytDlp['js-runtimes'] = $value;
                        break;
                    case 'yt-dlp-arg':
                        $ytDlp['args'][] = $value;
                        break;
                    case 'cobalt-instance':
                        $cobalt['instance'] = $value;
                        break;
                    case 'cobalt-key':
                        $cobalt['apiKey'] = $value;
                        break;
                    case 'piped':
                        $arguments->sourceOptions['piped'] = ['instances' => self::list($value)];
                        break;
                    case 'invidious':
                        $arguments->sourceOptions['invidious'] = ['instances' => self::list($value)];
                        break;
                    case 'yt1d':
                        $yt1d = $value;
                        break;
                    default:
                        throw new InvalidArgumentException('Unknown option: --' . $name);
                }
            } elseif ($arguments->url === null) {
                $arguments->url = $arg;
            } else {
                throw new InvalidArgumentException('Unexpected argument: ' . $arg);
            }
        }

        if ($ytDlp) {
            $arguments->sourceOptions['yt-dlp'] = $ytDlp;
        }

        if ($cobalt) {
            $arguments->sourceOptions['cobalt'] = $cobalt;
        }

        if ($yt1d !== null && $yt1d !== '') {
            $parts = explode(':', $yt1d);

            if (count($parts) !== 3 || in_array('', $parts, true)) {
                throw new InvalidArgumentException('--yt1d expects token:owner:repo');
            }

            $arguments->yt1d = new Repository($parts[0], $parts[1], $parts[2]);
        }

        return $arguments;
    }

    /** @return string[] */
    private static function list(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value)), fn (string $item): bool => $item !== ''));
    }
}

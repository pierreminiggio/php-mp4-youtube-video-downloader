<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Cli;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Cli\ArgumentParser;

class ArgumentParserTest extends TestCase
{
    public function testParsesTheUrlAndDefaults(): void
    {
        $args = ArgumentParser::parse(['https://www.youtube.com/watch?v=KIK3azN4w34']);

        $this->assertSame('https://www.youtube.com/watch?v=KIK3azN4w34', $args->url);
        $this->assertNull($args->out);
        $this->assertSame([], $args->only);
        $this->assertSame([], $args->skip);
        $this->assertSame(false, $args->all);
        $this->assertSame(false, $args->verbose);
        $this->assertSame(false, $args->help);
        $this->assertSame(false, $args->listSources);
    }

    public function testParsesFlagsAndLists(): void
    {
        $args = ArgumentParser::parse(['KIK3azN4w34', '--out=/tmp/v.mp4', '--only=piped,yt-dlp', '--skip=cobalt', '--all', '-v']);

        $this->assertSame('/tmp/v.mp4', $args->out);
        $this->assertSame(['piped', 'yt-dlp'], $args->only);
        $this->assertSame(['cobalt'], $args->skip);
        $this->assertSame(true, $args->all);
        $this->assertSame(true, $args->verbose);
    }

    public function testHelpAndListSourcesNeedNoUrl(): void
    {
        $this->assertSame(true, ArgumentParser::parse(['--help'])->help);
        $this->assertSame(true, ArgumentParser::parse(['-h'])->help);
        $this->assertSame(true, ArgumentParser::parse(['--list-sources'])->listSources);
    }

    public function testMapsSourceOptions(): void
    {
        $args = ArgumentParser::parse([
            'KIK3azN4w34',
            '--yt-dlp-binary=/usr/bin/yt-dlp',
            '--cobalt-instance=https://c.example',
            '--cobalt-key=secret',
            '--piped=https://p1.example,https://p2.example',
            '--invidious=https://i1.example',
        ]);

        $options = $args->sourceOptions;
        ksort($options);

        $this->assertSame([
            'cobalt' => ['instance' => 'https://c.example', 'apiKey' => 'secret'],
            'invidious' => ['instances' => ['https://i1.example']],
            'piped' => ['instances' => ['https://p1.example', 'https://p2.example']],
            'yt-dlp' => ['binary' => '/usr/bin/yt-dlp'],
        ], $options);
    }

    public function testParsesYt1dRepository(): void
    {
        $args = ArgumentParser::parse(['KIK3azN4w34', '--yt1d=ghp_token:me:yt1d-api']);

        $this->assertSame('ghp_token', $args->yt1d->token);
        $this->assertSame('me', $args->yt1d->owner);
        $this->assertSame('yt1d-api', $args->yt1d->repo);
    }

    public function testEnvironmentProvidesSecretsWithoutTheCommandLine(): void
    {
        $args = ArgumentParser::parse(['KIK3azN4w34'], [
            'MP4YT_COBALT_INSTANCE' => 'https://c.example',
            'MP4YT_COBALT_KEY' => 'secret',
            'MP4YT_YT1D' => 'tok:o:r',
        ]);

        $this->assertSame(['instance' => 'https://c.example', 'apiKey' => 'secret'], $args->sourceOptions['cobalt']);
        $this->assertSame('tok', $args->yt1d->token);
    }

    public function testCommandLineBeatsEnvironment(): void
    {
        $args = ArgumentParser::parse(['KIK3azN4w34', '--cobalt-instance=https://cli.example'], ['MP4YT_COBALT_INSTANCE' => 'https://env.example']);

        $this->assertSame('https://cli.example', $args->sourceOptions['cobalt']['instance']);
    }

    public function testRejectsUnknownOptions(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('--nope');
        ArgumentParser::parse(['KIK3azN4w34', '--nope']);
    }

    public function testRejectsAMalformedYt1dValue(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ArgumentParser::parse(['KIK3azN4w34', '--yt1d=onlytoken']);
    }

    public function testRejectsASecondPositionalArgument(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ArgumentParser::parse(['KIK3azN4w34', 'another']);
    }

    public function testYtDlpOptionsAreMergedWhateverTheOrder(): void
    {
        $args = ArgumentParser::parse([
            'KIK3azN4w34',
            '--yt-dlp-cookies=/etc/cookies.txt',
            '--yt-dlp-binary=/usr/local/bin/yt-dlp',
            '--yt-dlp-proxy=http://p.example:8080',
            '--yt-dlp-arg=--sleep-requests',
            '--yt-dlp-arg=2',
        ]);

        $options = $args->sourceOptions['yt-dlp'];
        ksort($options);

        $this->assertSame([
            'args' => ['--sleep-requests', '2'],
            'binary' => '/usr/local/bin/yt-dlp',
            'cookies' => '/etc/cookies.txt',
            'proxy' => 'http://p.example:8080',
        ], $options);
    }

    public function testYtDlpCookiesAndProxyCanComeFromTheEnvironment(): void
    {
        $args = ArgumentParser::parse(['KIK3azN4w34'], [
            'MP4YT_YTDLP_COOKIES' => '/etc/cookies.txt',
            'MP4YT_YTDLP_PROXY' => 'http://u:p@p.example:8080',
        ]);

        $this->assertSame('/etc/cookies.txt', $args->sourceOptions['yt-dlp']['cookies']);
        $this->assertSame('http://u:p@p.example:8080', $args->sourceOptions['yt-dlp']['proxy']);
    }

    public function testYtDlpMaxHeightAndJsRuntimes(): void
    {
        $args = ArgumentParser::parse(['KIK3azN4w34', '--yt-dlp-max-height=720', '--yt-dlp-js-runtimes=deno:/usr/local/bin/deno']);

        $this->assertSame(720, $args->sourceOptions['yt-dlp']['max-height']);
        $this->assertSame('deno:/usr/local/bin/deno', $args->sourceOptions['yt-dlp']['js-runtimes']);
    }

    public function testRejectsANonNumericMaxHeight(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ArgumentParser::parse(['KIK3azN4w34', '--yt-dlp-max-height=big']);
    }
}

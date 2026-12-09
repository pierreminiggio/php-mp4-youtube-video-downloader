<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CommandResult;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YtDlpSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeCommandRunner;

class YtDlpSourceTest extends TestCase
{
    public function testReturnsTheFirstUrlPrintedByYtDlp(): void
    {
        $runner = new FakeCommandRunner(new CommandResult(0, "https://rr1.googlevideo.com/a.mp4\nhttps://rr1.googlevideo.com/b.m4a\n", ''));
        $source = new YtDlpSource($runner);

        $this->assertSame('https://rr1.googlevideo.com/a.mp4', $source->find('https://www.youtube.com/watch?v=KIK3azN4w34'));
    }

    public function testPassesTheLinkAfterTheOptionTerminatorWithoutAShell(): void
    {
        $runner = new FakeCommandRunner(new CommandResult(0, "https://x\n", ''));
        (new YtDlpSource($runner, '/opt/yt-dlp'))->find('https://www.youtube.com/watch?v=KIK3azN4w34');

        $command = $runner->commands[0];
        $this->assertSame('/opt/yt-dlp', $command[0]);
        $this->assertContains('-g', $command);
        $this->assertContains('--no-playlist', $command);
        $this->assertSame('--', $command[count($command) - 2]);
        $this->assertSame('https://www.youtube.com/watch?v=KIK3azN4w34', $command[count($command) - 1]);
    }

    public function testThrowsWithStderrOnFailure(): void
    {
        $runner = new FakeCommandRunner(new CommandResult(1, '', 'ERROR: Sign in to confirm you are not a bot'));

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Sign in to confirm');
        (new YtDlpSource($runner))->find('KIK3azN4w34');
    }

    public function testThrowsWhenOutputIsNotAUrl(): void
    {
        $runner = new FakeCommandRunner(new CommandResult(0, "WARNING: something\n", ''));

        $this->expectException(Exception::class);
        (new YtDlpSource($runner))->find('KIK3azN4w34');
    }

    public function testErrorMessageShowsTheErrorLineInsteadOfPythonWarnings(): void
    {
        $stderr = "DeprecationWarning: Support for Python version 3.6 has been deprecated.\n"
            . "                    You will no longer receive updates on this version!\n"
            . "ERROR: [youtube] ulkKwY6j2Qk: This video is unavailable\n";
        $runner = new FakeCommandRunner(new CommandResult(1, '', $stderr));

        try {
            (new YtDlpSource($runner))->find('ulkKwY6j2Qk');
            $this->fail('An exception was expected');
        } catch (Exception $e) {
            $this->assertStringContainsString('This video is unavailable', $e->getMessage());
            $this->assertSame(false, strpos($e->getMessage(), 'DeprecationWarning') !== false);
        }
    }

    public function testExtraArgumentsAreInsertedBeforeTheOptionTerminator(): void
    {
        $runner = new FakeCommandRunner(new CommandResult(0, "https://x\n", ''));
        (new YtDlpSource($runner, 'yt-dlp', ['--cookies', '/c.txt', '--proxy', 'http://p:1']))->find('KIK3azN4w34');

        $command = $runner->commands[0];
        $cookies = array_search('--cookies', $command, true);

        $this->assertSame('/c.txt', $command[$cookies + 1]);
        $this->assertSame(true, $cookies < array_search('--', $command, true));
        $this->assertSame('KIK3azN4w34', $command[count($command) - 1]);
    }

    public function testArgumentsFromOptions(): void
    {
        $this->assertSame(
            ['--cookies', '/c.txt', '--proxy', 'http://p:1', '--extractor-args', 'youtube:player_client=web'],
            YtDlpSource::argumentsFromOptions([
                'binary' => '/ignored',
                'cookies' => '/c.txt',
                'proxy' => 'http://p:1',
                'args' => ['--extractor-args', 'youtube:player_client=web'],
            ])
        );
        $this->assertSame([], YtDlpSource::argumentsFromOptions([]));
        $this->assertSame(
            ['--js-runtimes', 'deno:/usr/local/bin/deno'],
            YtDlpSource::argumentsFromOptions(['js-runtimes' => 'deno:/usr/local/bin/deno'])
        );
    }
}

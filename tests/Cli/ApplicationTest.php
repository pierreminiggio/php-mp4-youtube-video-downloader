<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Cli;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Cli\Application;
use PierreMiniggio\MP4YoutubeVideoDownloader\Cli\Arguments;
use PierreMiniggio\MP4YoutubeVideoDownloader\FileFetcher;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\FileDownloadSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeFileSource;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeSource;

class ApplicationTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mp4cli_' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->dir)) {
            foreach (glob($this->dir . '/*') as $file) {
                unlink($file);
            }
            rmdir($this->dir);
        }
    }

    /** @return array{0: int, 1: string, 2: string} exit code, stdout, stderr */
    /** @param FileDownloadSource[] $fileSources */
    private function runCli(array $args, array $sources, ?FileFetcher $fetcher = null, array $fileSources = []): array
    {
        $out = fopen('php://memory', 'w+');
        $err = fopen('php://memory', 'w+');
        $tick = 0.0;
        $app = new Application(
            fn (Arguments $arguments): array => $sources,
            $fetcher,
            $out,
            $err,
            function () use (&$tick): float {
                $tick += 0.05;

                return $tick;
            },
            fn (Arguments $arguments): array => $fileSources
        );

        $code = $app->run($args);
        rewind($out);
        rewind($err);

        return [$code, stream_get_contents($out), stream_get_contents($err)];
    }

    private function fetcher(array $failing = []): FileFetcher
    {
        return new class($failing) implements FileFetcher {
            public array $fetched = [];

            public function __construct(private array $failing)
            {
            }

            public function fetch(string $url, string $saveTo): void
            {
                $this->fetched[] = $url;

                if (in_array($url, $this->failing, true)) {
                    throw new Exception('Status Code: 403');
                }

                file_put_contents($saveTo, 'data');
            }
        };
    }

    public function testPrintsEachSourceResultAndStopsAtTheFirstSuccess(): void
    {
        $unused = new FakeSource('c', 'https://c');
        [$code, $out] = $this->runCli(
            ['KIK3azN4w34'],
            [new FakeSource('a', null, 'boom'), new FakeSource('b', 'https://b/link'), $unused]
        );

        $this->assertSame(0, $code);
        $this->assertStringContainsString('[a] FAIL', $out);
        $this->assertStringContainsString('Exception: boom', $out);
        $this->assertStringContainsString('[b] OK', $out);
        $this->assertStringContainsString('https://b/link', $out);
        $this->assertSame(0, $unused->calls);
    }

    public function testShowsTheDurationOfEachSource(): void
    {
        [, $out] = $this->runCli(['KIK3azN4w34'], [new FakeSource('a', 'https://a')]);

        $this->assertStringContainsString('(50 ms)', $out);
    }

    public function testAllFlagRunsEverySource(): void
    {
        $second = new FakeSource('b', 'https://b');
        [$code, $out] = $this->runCli(['KIK3azN4w34', '--all'], [new FakeSource('a', 'https://a'), $second]);

        $this->assertSame(0, $code);
        $this->assertSame(1, $second->calls);
        $this->assertStringContainsString('[b] OK', $out);
    }

    public function testExitsWithOneWhenEverySourceFails(): void
    {
        [$code, $out] = $this->runCli(['KIK3azN4w34'], [new FakeSource('a', null, 'boom'), new FakeSource('b', null, 'bang')]);

        $this->assertSame(1, $code);
        $this->assertStringContainsString('[a] FAIL', $out);
        $this->assertStringContainsString('[b] FAIL', $out);
        $this->assertStringContainsString('No source found a link', $out);
    }

    public function testOnlyAndSkipFilterTheSources(): void
    {
        $a = new FakeSource('a', 'https://a');
        $b = new FakeSource('b', 'https://b');
        $c = new FakeSource('c', 'https://c');

        $this->runCli(['KIK3azN4w34', '--only=b,c', '--skip=c'], [$a, $b, $c]);

        $this->assertSame(0, $a->calls);
        $this->assertSame(1, $b->calls);
        $this->assertSame(0, $c->calls);
    }

    public function testSelectingNothingIsAUsageError(): void
    {
        [$code, , $err] = $this->runCli(['KIK3azN4w34', '--only=nope'], [new FakeSource('a', 'https://a')]);

        $this->assertSame(2, $code);
        $this->assertStringContainsString('No source selected', $err);
        $this->assertStringContainsString('a', $err);
    }

    public function testVerboseAddsAStackTraceToFailures(): void
    {
        [, $out] = $this->runCli(['KIK3azN4w34', '-v'], [new FakeSource('a', null, 'boom')]);

        $this->assertStringContainsString('FakeSource.php', $out);
    }

    public function testNonVerboseHidesStackTraces(): void
    {
        [, $out] = $this->runCli(['KIK3azN4w34'], [new FakeSource('a', null, 'boom')]);

        $this->assertSame(false, strpos($out, 'FakeSource.php') !== false);
    }

    public function testListSourcesPrintsTheNames(): void
    {
        [$code, $out] = $this->runCli(['--list-sources'], [new FakeSource('a', null), new FakeSource('b', null)]);

        $this->assertSame(0, $code);
        $this->assertSame("a\nb\n", $out);
    }

    public function testHelpPrintsTheUsage(): void
    {
        [$code, $out] = $this->runCli(['--help'], []);

        $this->assertSame(0, $code);
        $this->assertStringContainsString('Usage:', $out);
        $this->assertStringContainsString('--only', $out);
    }

    public function testMissingUrlIsAUsageError(): void
    {
        [$code, , $err] = $this->runCli([], [new FakeSource('a', 'https://a')]);

        $this->assertSame(2, $code);
        $this->assertStringContainsString('Usage:', $err);
    }

    public function testUnknownOptionIsAUsageError(): void
    {
        [$code, , $err] = $this->runCli(['KIK3azN4w34', '--nope'], []);

        $this->assertSame(2, $code);
        $this->assertStringContainsString('--nope', $err);
    }

    public function testOutDownloadsFromTheFirstLinkThatWorks(): void
    {
        $fetcher = $this->fetcher(['https://a']);
        $target = $this->dir . DIRECTORY_SEPARATOR . 'sub' . DIRECTORY_SEPARATOR . 'v.mp4';
        // parent folder is created by the app
        [$code, $out] = $this->runCli(
            ['KIK3azN4w34', '--out=' . $target],
            [new FakeSource('a', 'https://a'), new FakeSource('b', 'https://b')],
            $fetcher
        );

        $this->assertSame(0, $code);
        $this->assertSame(['https://a', 'https://b'], $fetcher->fetched);
        $this->assertStringContainsString('[a] DOWNLOAD FAIL', $out);
        $this->assertStringContainsString('Status Code: 403', $out);
        $this->assertStringContainsString('Saved to ' . $target . ' (b)', $out);
        $this->assertFileExists($target);

        unlink($target);
        rmdir(dirname($target));
    }

    public function testOutFailsWithOneWhenNothingCanBeDownloaded(): void
    {
        $target = $this->dir . DIRECTORY_SEPARATOR . 'v.mp4';
        [$code] = $this->runCli(['KIK3azN4w34', '--out=' . $target], [new FakeSource('a', 'https://a')], $this->fetcher(['https://a']));

        $this->assertSame(1, $code);
        $this->assertSame(false, file_exists($target));
    }

    public function testFileSourcesAreSkippedWithoutOut(): void
    {
        $file = new FakeFileSource('merge');
        [$code, $out] = $this->runCli(['KIK3azN4w34'], [new FakeSource('a', 'https://a')], null, [$file]);

        $this->assertSame(0, $code);
        $this->assertSame(0, $file->calls);
        $this->assertStringContainsString('[merge] SKIP', $out);
        $this->assertStringContainsString('--out', $out);
        $this->assertStringContainsString('[a] OK', $out);
    }

    public function testFileSourcesRunFirstAndSaveWithOut(): void
    {
        $link = new FakeSource('a', 'https://a');
        $target = $this->dir . DIRECTORY_SEPARATOR . 'v.mp4';
        [$code, $out] = $this->runCli(['KIK3azN4w34', '--out=' . $target], [$link], $this->fetcher(), [new FakeFileSource('merge')]);

        $this->assertSame(0, $code);
        $this->assertSame(0, $link->calls);
        $this->assertStringContainsString('[merge] OK', $out);
        $this->assertStringContainsString('Saved to ' . $target . ' (merge)', $out);
        $this->assertSame('merged by merge', file_get_contents($target));
    }

    public function testFallsBackToLinkSourcesWhenTheFileSourceFails(): void
    {
        $target = $this->dir . DIRECTORY_SEPARATOR . 'v.mp4';
        [$code, $out] = $this->runCli(
            ['KIK3azN4w34', '--out=' . $target],
            [new FakeSource('a', 'https://a')],
            $this->fetcher(),
            [new FakeFileSource('merge', 'ffmpeg not found')]
        );

        $this->assertSame(0, $code);
        $this->assertStringContainsString('[merge] FAIL', $out);
        $this->assertStringContainsString('ffmpeg not found', $out);
        $this->assertStringContainsString('Saved to ' . $target . ' (a)', $out);
    }

    public function testOnlyAndSkipApplyToFileSourcesToo(): void
    {
        $file = new FakeFileSource('merge');
        $target = $this->dir . DIRECTORY_SEPARATOR . 'v.mp4';

        $this->runCli(['KIK3azN4w34', '--out=' . $target, '--skip=merge'], [new FakeSource('a', 'https://a')], $this->fetcher(), [$file]);

        $this->assertSame(0, $file->calls);
    }

    public function testListSourcesIncludesFileSourcesFirst(): void
    {
        [, $out] = $this->runCli(['--list-sources'], [new FakeSource('a', null)], null, [new FakeFileSource('merge')]);

        $this->assertSame("merge\na\n", $out);
    }
}

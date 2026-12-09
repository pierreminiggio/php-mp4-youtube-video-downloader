<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CommandResult;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CommandRunner;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\YtDlpDownloadSource;

class YtDlpDownloadSourceTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ytdlpdl_' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->dir);
    }

    /**
     * Behaves like yt-dlp : writes the file named by the -o option when $writeFile is true.
     */
    private function runner(int $exitCode = 0, string $stderr = '', bool $writeFile = true): CommandRunner
    {
        return new class($exitCode, $stderr, $writeFile) implements CommandRunner {
            public array $commands = [];

            public function __construct(private int $exitCode, private string $stderr, private bool $writeFile)
            {
            }

            public function run(array $command): CommandResult
            {
                $this->commands[] = $command;

                if ($this->writeFile) {
                    $output = $command[array_search('-o', $command, true) + 1];
                    file_put_contents(str_replace('%%', '%', $output), 'video');
                    // yt-dlp leaves nothing else behind after a successful merge
                }

                return new CommandResult($this->exitCode, '', $this->stderr);
            }
        };
    }

    public function testDownloadsAndMergesIntoTheTargetFile(): void
    {
        $runner = $this->runner();
        $target = $this->dir . DIRECTORY_SEPARATOR . 'video.mp4';

        (new YtDlpDownloadSource($runner))->download('https://www.youtube.com/watch?v=KIK3azN4w34', $target);

        $this->assertSame('video', file_get_contents($target));
        $this->assertSame(['video.mp4'], array_map('basename', glob($this->dir . '/*')));
    }

    public function testWorksWithAnyTargetExtension(): void
    {
        $target = $this->dir . DIRECTORY_SEPARATOR . 'video.mov';

        (new YtDlpDownloadSource($this->runner()))->download('KIK3azN4w34', $target);

        $this->assertFileExists($target);
        $this->assertSame(['video.mov'], array_map('basename', glob($this->dir . '/*')));
    }

    public function testCommandRequestsMergedMp4UpToTheMaxHeight(): void
    {
        $runner = $this->runner();
        (new YtDlpDownloadSource($runner, 'yt-dlp', [], 720))->download('KIK3azN4w34', $this->dir . '/v.mp4');

        $command = $runner->commands[0];
        $format = $command[array_search('-f', $command, true) + 1];

        $this->assertSame('yt-dlp', $command[0]);
        $this->assertStringContainsString('height<=720', $format);
        $this->assertStringContainsString('+ba', $format);
        $this->assertSame('mp4', $command[array_search('--merge-output-format', $command, true) + 1]);
        $this->assertContains('--no-playlist', $command);
    }

    public function testDefaultMaxHeightIs1080(): void
    {
        $runner = $this->runner();
        (new YtDlpDownloadSource($runner))->download('KIK3azN4w34', $this->dir . '/v.mp4');

        $command = $runner->commands[0];

        $this->assertStringContainsString('height<=1080', $command[array_search('-f', $command, true) + 1]);
    }

    public function testExtraArgumentsComeBeforeTheOptionTerminatorAndTheLinkIsLast(): void
    {
        $runner = $this->runner();
        (new YtDlpDownloadSource($runner, 'yt-dlp', ['--cookies', '/c.txt']))->download('KIK3azN4w34', $this->dir . '/v.mp4');

        $command = $runner->commands[0];

        $this->assertSame('/c.txt', $command[array_search('--cookies', $command, true) + 1]);
        $this->assertSame(true, array_search('--cookies', $command, true) < array_search('--', $command, true));
        $this->assertSame('KIK3azN4w34', $command[count($command) - 1]);
    }

    public function testPercentSignsInThePathAreEscapedForTheOutputTemplate(): void
    {
        $runner = $this->runner();
        (new YtDlpDownloadSource($runner))->download('KIK3azN4w34', $this->dir . '/100%.mp4');

        $command = $runner->commands[0];

        $this->assertStringContainsString('100%%', $command[array_search('-o', $command, true) + 1]);
        $this->assertFileExists($this->dir . '/100%.mp4');
    }

    public function testThrowsWithTheErrorLineAndLeavesNothingBehind(): void
    {
        $runner = $this->runner(1, "WARNING: x\nERROR: ffmpeg not found\n", true);

        try {
            (new YtDlpDownloadSource($runner))->download('KIK3azN4w34', $this->dir . '/v.mp4');
            $this->fail('An exception was expected');
        } catch (Exception $e) {
            $this->assertStringContainsString('ffmpeg not found', $e->getMessage());
            $this->assertSame([], glob($this->dir . '/*'));
        }
    }

    public function testThrowsWhenYtDlpSucceedsWithoutProducingTheFile(): void
    {
        $this->expectException(Exception::class);
        (new YtDlpDownloadSource($this->runner(0, '', false)))->download('KIK3azN4w34', $this->dir . '/v.mp4');
    }

    public function testNameIsStable(): void
    {
        $this->assertSame('yt-dlp-merge', (new YtDlpDownloadSource($this->runner()))->getName());
    }
}

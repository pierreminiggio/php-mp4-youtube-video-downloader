<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\ProcCommandRunner;

/**
 * Thin adapter around proc_open : tested for real, using the PHP binary running the tests as the program.
 */
class ProcCommandRunnerTest extends TestCase
{
    public function testReturnsZeroAndStdoutOnSuccess(): void
    {
        $result = (new ProcCommandRunner())->run([PHP_BINARY, '-r', 'echo "hello";']);

        $this->assertSame(0, $result->exitCode);
        $this->assertSame('hello', $result->stdout);
    }

    public function testReturnsTheRealExitCodeAndStderr(): void
    {
        $result = (new ProcCommandRunner())->run([PHP_BINARY, '-r', 'fwrite(STDERR, "bad"); exit(3);']);

        $this->assertSame(3, $result->exitCode);
        $this->assertSame('bad', $result->stderr);
    }

    public function testReturnsEverythingPrintedBeforeTheProcessEnds(): void
    {
        $result = (new ProcCommandRunner())->run([PHP_BINARY, '-r', 'echo str_repeat("a", 200000);']);

        $this->assertSame(200000, strlen($result->stdout));
    }

    public function testAMissingProgramIsAFailure(): void
    {
        $result = (new ProcCommandRunner())->run(['/nonexistent/program-xyz']);

        $this->assertSame(true, $result->exitCode !== 0);
    }
}

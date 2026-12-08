<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\GithubActionRunStarterAndArtifactDownloader\GithubActionRunStarterAndArtifactDownloader;
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\Yt1dGithubActionSource;

class Yt1dGithubActionSourceTest extends TestCase
{
    private function runnerReturning(array $artifacts): GithubActionRunStarterAndArtifactDownloader
    {
        return new class($artifacts) extends GithubActionRunStarterAndArtifactDownloader {
            public array $calls = [];

            public function __construct(private array $artifacts)
            {
            }

            public function runActionAndGetArtifacts(
                string $token,
                string $owner,
                string $repo,
                string $workflowIdOrWorkflowFileName,
                int $refreshTime = 30,
                int $retries = 0,
                array $inputs = [],
                string $ref = 'main'
            ): array {
                $this->calls[] = compact('token', 'owner', 'repo', 'workflowIdOrWorkflowFileName', 'inputs');

                return $this->artifacts;
            }
        };
    }

    public function testReadsTheLinkFromTheArtifactAndDeletesIt(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'yt1d');
        file_put_contents($file, "https://rr1.googlevideo.com/x\n");
        $runner = $this->runnerReturning([$file]);

        $source = new Yt1dGithubActionSource($runner, new Repository('tok', 'me', 'yt1d-api'));

        $this->assertSame('https://rr1.googlevideo.com/x', $source->find('https://www.youtube.com/watch?v=KIK3azN4w34'));
        $this->assertFileDoesNotExist($file);
        $this->assertSame('get-link.yml', $runner->calls[0]['workflowIdOrWorkflowFileName']);
        $this->assertSame(['link' => 'https://www.youtube.com/watch?v=KIK3azN4w34'], $runner->calls[0]['inputs']);
    }

    public function testThrowsWithoutArtifact(): void
    {
        $source = new Yt1dGithubActionSource($this->runnerReturning([]), new Repository('t', 'o', 'r'));

        $this->expectException(Exception::class);
        $source->find('KIK3azN4w34');
    }

    public function testThrowsOnEmptyArtifact(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'yt1d');
        file_put_contents($file, "  \n");
        $source = new Yt1dGithubActionSource($this->runnerReturning([$file]), new Repository('t', 'o', 'r'));

        try {
            $source->find('KIK3azN4w34');
            $this->fail('An exception was expected');
        } catch (Exception $e) {
            $this->assertFileDoesNotExist($file);
        }
    }
}

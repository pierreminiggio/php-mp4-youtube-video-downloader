<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\FileDownloadSource;

class FakeFileSource implements FileDownloadSource
{
    public int $calls = 0;

    public function __construct(private string $name, private ?string $error = null)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function download(string $youtubeLink, string $saveTo): void
    {
        $this->calls++;

        if ($this->error !== null) {
            throw new Exception($this->error);
        }

        file_put_contents($saveTo, 'merged by ' . $this->name);
    }
}

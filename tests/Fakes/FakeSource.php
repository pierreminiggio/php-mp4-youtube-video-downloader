<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;

class FakeSource implements DownloadLinkSource
{
    public int $calls = 0;

    public function __construct(private string $name, private ?string $link, private ?string $error = null)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function find(string $youtubeLink): string
    {
        $this->calls++;

        if ($this->error !== null) {
            throw new Exception($this->error);
        }

        return (string) $this->link;
    }
}

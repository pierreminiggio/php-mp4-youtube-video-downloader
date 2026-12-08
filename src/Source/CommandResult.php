<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

class CommandResult
{
    public function __construct(public int $exitCode, public string $stdout, public string $stderr)
    {
    }
}

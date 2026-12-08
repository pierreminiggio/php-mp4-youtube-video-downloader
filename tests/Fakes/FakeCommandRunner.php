<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes;

use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CommandResult;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CommandRunner;

class FakeCommandRunner implements CommandRunner
{
    /** @var array<int, string[]> */
    public array $commands = [];

    public function __construct(private CommandResult $result)
    {
    }

    public function run(array $command): CommandResult
    {
        $this->commands[] = $command;

        return $this->result;
    }
}

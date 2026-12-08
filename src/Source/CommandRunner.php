<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

interface CommandRunner
{
    /**
     * @param string[] $command Program followed by its arguments (no shell involved)
     */
    public function run(array $command): CommandResult;
}

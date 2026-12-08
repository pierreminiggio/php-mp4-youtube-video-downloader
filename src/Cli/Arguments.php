<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Cli;

use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;

class Arguments
{
    public ?string $url = null;
    public ?string $out = null;
    /** @var string[] */
    public array $only = [];
    /** @var string[] */
    public array $skip = [];
    public bool $all = false;
    public bool $verbose = false;
    public bool $help = false;
    public bool $listSources = false;
    /** Options for SourceFactory::makeDefault() */
    public array $sourceOptions = [];
    public ?Repository $yt1d = null;
}

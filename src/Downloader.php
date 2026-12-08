<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

use Exception;

class Downloader
{
    private LinkFinder $finder;
    private FileFetcher $fetcher;

    /**
     * @param array $sourceOptions See SourceFactory::makeDefault() (ignored when a finder is given)
     */
    public function __construct(
        ?Repository $yt1dApiGithubRepository = null,
        ?LinkFinder $finder = null,
        ?FileFetcher $fetcher = null,
        array $sourceOptions = []
    ) {
        $this->finder = $finder ?? new BestDownloadLinkFinder(
            SourceFactory::makeDefault($yt1dApiGithubRepository, $sourceOptions)
        );
        $this->fetcher = $fetcher ?? new CurlFileFetcher();
    }

    /**
     * Tries every link every source can provide until one of them is downloaded completely.
     *
     * @throws Exception
     */
    public function download(string $youtubeLink, string $fileName): void
    {
        $this->createFoldersIfNeeded($fileName);

        $downloadErrors = [];

        foreach ($this->finder->findAll($youtubeLink) as $fileUrl) {
            try {
                $this->fetcher->fetch($fileUrl, $fileName);

                return;
            } catch (Exception $e) {
                $downloadErrors[] = 'download ' . $fileUrl . ': ' . $e->getMessage();
            }
        }

        throw new Exception('Download failed. ' . implode(' | ', array_merge($this->finder->getErrors(), $downloadErrors)));
    }

    public function createFoldersIfNeeded(string $saveTo): void
    {
        $folder = dirname($saveTo);

        if ($folder !== '' && $folder !== '.' && ! is_dir($folder)) {
            mkdir($folder, 0777, true);
        }
    }
}

<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\DownloadLinkSource;
use Throwable;

class BestDownloadLinkFinder implements LinkFinder
{
    /** @var DownloadLinkSource[] */
    private array $sources;

    /** @var string[] */
    private array $errors = [];

    /**
     * @param DownloadLinkSource[]|Repository|null $sourcesOrYt1dRepository Sources to try in order, or (backward
     *        compatible) the yt1d API repository to build the default sources with
     */
    public function __construct(array|Repository|null $sourcesOrYt1dRepository = null)
    {
        $this->sources = is_array($sourcesOrYt1dRepository)
            ? $sourcesOrYt1dRepository
            : SourceFactory::makeDefault($sourcesOrYt1dRepository);
    }

    public function findAll(string $youtubeLink): iterable
    {
        $this->errors = [];

        foreach ($this->sources as $source) {
            try {
                $link = $source->find($youtubeLink);
            } catch (Throwable $e) {
                $this->errors[] = $source->getName() . ': ' . $e->getMessage();

                continue;
            }

            yield $link;
        }
    }

    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * @throws Exception
     */
    public function find(string $youtubeLink): string
    {
        foreach ($this->findAll($youtubeLink) as $link) {
            return $link;
        }

        throw new Exception('No source found a link. ' . implode(' | ', $this->errors));
    }
}

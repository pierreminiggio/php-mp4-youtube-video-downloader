<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;
use PierreMiniggio\GithubActionRunStarterAndArtifactDownloader\GithubActionRunStarterAndArtifactDownloader;
use PierreMiniggio\MP4YoutubeVideoDownloader\Repository;

class Yt1dGithubActionSource implements DownloadLinkSource
{
    public function __construct(
        private GithubActionRunStarterAndArtifactDownloader $runner,
        private Repository $repository
    ) {
    }

    public function getName(): string
    {
        return 'yt1d';
    }

    public function find(string $youtubeLink): string
    {
        $artifacts = $this->runner->runActionAndGetArtifacts(
            token: $this->repository->token,
            owner: $this->repository->owner,
            repo: $this->repository->repo,
            workflowIdOrWorkflowFileName: 'get-link.yml',
            refreshTime: 60,
            inputs: ['link' => $youtubeLink]
        );

        if (! $artifacts) {
            throw new Exception('No artifact');
        }

        $artifact = $artifacts[0];

        if (! file_exists($artifact)) {
            throw new Exception('Artifact missing');
        }

        $downloadLink = trim((string) file_get_contents($artifact));
        unlink($artifact);

        if ($downloadLink === '') {
            throw new Exception('Empty artifact');
        }

        return $downloadLink;
    }
}

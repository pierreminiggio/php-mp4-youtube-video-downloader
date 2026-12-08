<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\VideoIdExtractor;

class PipedSource implements DownloadLinkSource
{
    /**
     * @param string[] $instances Piped API base urls (e.g. https://pipedapi.example.com)
     */
    public function __construct(private HttpClient $http, private array $instances)
    {
    }

    public function getName(): string
    {
        return 'piped';
    }

    public function find(string $youtubeLink): string
    {
        $id = VideoIdExtractor::extract($youtubeLink);

        if ($id === null) {
            throw new Exception('Invalid YouTube link');
        }

        $errors = [];

        foreach ($this->instances as $instance) {
            $instance = rtrim($instance, '/');

            try {
                $response = $this->http->request('GET', $instance . '/streams/' . $id, ['Accept: application/json']);

                if ($response->status !== 200) {
                    throw new Exception('HTTP ' . $response->status);
                }

                $data = json_decode($response->body, true);
                $best = null;
                $bestHeight = -1;

                foreach (($data['videoStreams'] ?? []) as $stream) {
                    if (
                        ! empty($stream['videoOnly'])
                        || empty($stream['url'])
                        || strpos((string) ($stream['mimeType'] ?? ''), 'video/mp4') !== 0
                    ) {
                        continue;
                    }

                    $height = InstanceHelper::height($stream);

                    if ($height > $bestHeight) {
                        $bestHeight = $height;
                        $best = $stream['url'];
                    }
                }

                if ($best === null) {
                    throw new Exception('No combined mp4 stream');
                }

                return $best;
            } catch (Exception $e) {
                $errors[] = $instance . ' (' . $e->getMessage() . ')';
            }
        }

        throw new Exception('Piped failed: ' . implode('; ', $errors));
    }
}

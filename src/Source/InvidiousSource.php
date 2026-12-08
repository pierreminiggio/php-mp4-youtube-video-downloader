<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpClient;
use PierreMiniggio\MP4YoutubeVideoDownloader\VideoIdExtractor;

class InvidiousSource implements DownloadLinkSource
{
    /**
     * @param string[] $instances Invidious base urls
     */
    public function __construct(private HttpClient $http, private array $instances)
    {
    }

    public function getName(): string
    {
        return 'invidious';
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
                $response = $this->http->request(
                    'GET',
                    $instance . '/api/v1/videos/' . $id . '?local=true',
                    ['Accept: application/json']
                );

                if ($response->status !== 200) {
                    throw new Exception('HTTP ' . $response->status);
                }

                $data = json_decode($response->body, true);
                $best = null;
                $bestHeight = -1;

                foreach (($data['formatStreams'] ?? []) as $stream) {
                    if (
                        empty($stream['url'])
                        || ($stream['container'] ?? '') !== 'mp4'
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
                    throw new Exception('No mp4 stream');
                }

                return $best[0] === '/' ? $instance . $best : $best;
            } catch (Exception $e) {
                $errors[] = $instance . ' (' . $e->getMessage() . ')';
            }
        }

        throw new Exception('Invidious failed: ' . implode('; ', $errors));
    }
}

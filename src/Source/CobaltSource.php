<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Source;

use Exception;
use PierreMiniggio\MP4YoutubeVideoDownloader\Http\HttpClient;

/**
 * Needs a cobalt instance you host or are allowed to use (api.cobalt.tools is not open to third party projects).
 */
class CobaltSource implements DownloadLinkSource
{
    public function __construct(private HttpClient $http, private string $instance, private ?string $apiKey = null)
    {
    }

    public function getName(): string
    {
        return 'cobalt';
    }

    public function find(string $youtubeLink): string
    {
        $headers = ['Accept: application/json', 'Content-Type: application/json'];

        if ($this->apiKey) {
            $headers[] = 'Authorization: Api-Key ' . $this->apiKey;
        }

        $response = $this->http->request('POST', rtrim($this->instance, '/') . '/', $headers, json_encode([
            'url' => $youtubeLink,
            'videoQuality' => '1080',
            'youtubeVideoCodec' => 'h264',
            'downloadMode' => 'auto',
            'filenameStyle' => 'basic',
        ]));

        $data = json_decode($response->body, true);

        if (! is_array($data) || ! isset($data['status'])) {
            throw new Exception('Unexpected cobalt response (HTTP ' . $response->status . ')');
        }

        switch ($data['status']) {
            case 'tunnel':
            case 'redirect':
                if (empty($data['url'])) {
                    throw new Exception('Cobalt returned no url');
                }

                return $data['url'];
            case 'picker':
                foreach ($data['picker'] ?? [] as $item) {
                    if (($item['type'] ?? '') === 'video' && ! empty($item['url'])) {
                        return $item['url'];
                    }
                }

                throw new Exception('Cobalt picker has no video');
            case 'error':
                throw new Exception('Cobalt error: ' . ($data['error']['code'] ?? 'unknown'));
            default:
                throw new Exception('Unsupported cobalt status: ' . $data['status']);
        }
    }
}

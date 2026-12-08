<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests;

use PHPUnit\Framework\TestCase;
use YouTube\Browser;

/**
 * athlon1600/youtube-downloader v4.0.0 breaks (fatal error at class load) with the versions of
 * athlon1600/php-curl-client that declare setUserAgent($user_agent). The pin in composer.json prevents it.
 */
class DependenciesCompatibilityTest extends TestCase
{
    public function testYoutubeBrowserCanBeLoadedWithTheInstalledCurlClient(): void
    {
        $this->assertTrue(class_exists(Browser::class));
    }

    public function testCurlClientIsPinnedToTheLastCompatibleVersion(): void
    {
        $composer = json_decode(file_get_contents(__DIR__ . '/../composer.json'), true);

        $this->assertSame('1.2.0', $composer['require']['athlon1600/php-curl-client'] ?? null);
    }
}

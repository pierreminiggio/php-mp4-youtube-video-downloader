<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\VideoIdExtractor;

class VideoIdExtractorTest extends TestCase
{
    public function testExtractsFromWatchUrl(): void
    {
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://www.youtube.com/watch?v=KIK3azN4w34'));
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://www.youtube.com/watch?feature=share&v=KIK3azN4w34&t=3'));
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://m.youtube.com/watch?v=KIK3azN4w34'));
    }

    public function testExtractsFromShortAndPathUrls(): void
    {
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://youtu.be/KIK3azN4w34?si=abc'));
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://www.youtube.com/shorts/KIK3azN4w34'));
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://www.youtube.com/embed/KIK3azN4w34'));
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('https://www.youtube.com/live/KIK3azN4w34'));
    }

    public function testAcceptsABareId(): void
    {
        $this->assertSame('KIK3azN4w34', VideoIdExtractor::extract('KIK3azN4w34'));
    }

    public function testReturnsNullWhenNoIdIsFound(): void
    {
        $this->assertNull(VideoIdExtractor::extract('https://example.com/'));
        $this->assertNull(VideoIdExtractor::extract(''));
    }
}

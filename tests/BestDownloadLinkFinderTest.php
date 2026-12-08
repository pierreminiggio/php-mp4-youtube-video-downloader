<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\BestDownloadLinkFinder;
use PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Fakes\FakeSource;

class BestDownloadLinkFinderTest extends TestCase
{
    public function testFindReturnsTheFirstWorkingSourceAndSkipsFailingOnes(): void
    {
        $failing = new FakeSource('a', null, 'boom');
        $working = new FakeSource('b', 'https://b/link');
        $unused = new FakeSource('c', 'https://c/link');
        $finder = new BestDownloadLinkFinder([$failing, $working, $unused]);

        $this->assertSame('https://b/link', $finder->find('KIK3azN4w34'));
        $this->assertSame(0, $unused->calls);
    }

    public function testAThrowingSourceDoesNotStopTheChain(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', null, 'boom'), new FakeSource('b', 'https://b')]);

        $this->assertSame(['https://b'], iterator_to_array($finder->findAll('KIK3azN4w34'), false));
        $this->assertSame(['a: boom'], $finder->getErrors());
    }

    public function testFindAllIsLazy(): void
    {
        $second = new FakeSource('b', 'https://b');
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a'), $second]);

        foreach ($finder->findAll('KIK3azN4w34') as $link) {
            $this->assertSame('https://a', $link);
            break;
        }

        $this->assertSame(0, $second->calls);
    }

    public function testFindAllYieldsEverySuccessfulSourceInOrder(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', 'https://a'), new FakeSource('b', 'https://b')]);

        $this->assertSame(['https://a', 'https://b'], iterator_to_array($finder->findAll('KIK3azN4w34'), false));
    }

    public function testFindThrowsWithEveryErrorWhenAllSourcesFail(): void
    {
        $finder = new BestDownloadLinkFinder([new FakeSource('a', null, 'boom'), new FakeSource('b', null, 'bang')]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('a: boom');
        $finder->find('KIK3azN4w34');
    }

    public function testFindThrowsWhenThereIsNoSource(): void
    {
        $this->expectException(Exception::class);
        (new BestDownloadLinkFinder([]))->find('KIK3azN4w34');
    }
}

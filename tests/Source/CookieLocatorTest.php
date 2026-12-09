<?php

namespace PierreMiniggio\MP4YoutubeVideoDownloader\Tests\Source;

use PHPUnit\Framework\TestCase;
use PierreMiniggio\MP4YoutubeVideoDownloader\Source\CookieLocator;

class CookieLocatorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cookies_' . bin2hex(random_bytes(4));
        mkdir($this->root);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->root . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->root);
    }

    public function testAConfiguredPathAlwaysWins(): void
    {
        file_put_contents($this->root . '/youtube-cookies.txt', 'x');

        $this->assertSame('/etc/my-cookies.txt', CookieLocator::find('/etc/my-cookies.txt', $this->root));
    }

    public function testFindsTheDefaultFileInTheProjectRoot(): void
    {
        file_put_contents($this->root . '/youtube-cookies.txt', 'x');

        $this->assertSame($this->root . '/youtube-cookies.txt', CookieLocator::find(null, $this->root));
        $this->assertSame($this->root . '/youtube-cookies.txt', CookieLocator::find('', $this->root));
    }

    public function testReturnsNullWhenThereIsNoFile(): void
    {
        $this->assertNull(CookieLocator::find(null, $this->root));
    }

    public function testReturnsNullWithoutProjectRoot(): void
    {
        $this->assertNull(CookieLocator::find(null, null));
    }

    public function testIgnoresAnEmptyDefaultFile(): void
    {
        file_put_contents($this->root . '/youtube-cookies.txt', '');

        $this->assertNull(CookieLocator::find(null, $this->root));
    }
}

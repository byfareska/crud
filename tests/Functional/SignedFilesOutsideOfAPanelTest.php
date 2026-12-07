<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Files\FileReference;
use Byfareska\Crud\Files\FileUrls;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\UriSigner;

/**
 * A worker, a command, an e-mail: no request, yet a file of a storage with signed addresses has one - of the panel of
 * byfareska_crud.files.signed_scope, absolute by framework.router.default_uri.
 */
final class SignedFilesOutsideOfAPanelTest extends PanelTestCase
{
    private const array FILES = [
        'enabled' => true,
        'library' => 'storage',
        'usages' => 'none',
        'storages' => ['private' => ['service' => 'app.files', 'url' => 'signed']],
    ];

    public function testTheChosenPanelGivesTheAddress(): void
    {
        $container = $this->boot('en', ['files' => ['signed_scope' => 'panel'] + self::FILES]);
        $requests = $container->get(RequestStack::class);
        self::assertInstanceOf(RequestStack::class, $requests);
        self::assertNull($requests->getMainRequest(), 'As in a worker.');

        $urls = $container->get(FileUrls::class);
        self::assertInstanceOf(FileUrls::class, $urls);
        $url = (string) $urls->url(FileReference::parse('private://ab/cd/invoice.pdf'));

        self::assertStringStartsWith('https://shop.example.com/_files/download?', $url);
        $signer = $container->get('uri_signer');
        self::assertInstanceOf(UriSigner::class, $signer);
        self::assertTrue($signer->check($url));
    }

    public function testNoneWithoutIt(): void
    {
        $urls = $this->boot('en', ['files' => self::FILES])->get(FileUrls::class);
        self::assertInstanceOf(FileUrls::class, $urls);

        self::assertNull($urls->url(FileReference::parse('private://ab/cd/invoice.pdf')));
    }
}

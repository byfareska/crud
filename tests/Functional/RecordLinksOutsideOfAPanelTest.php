<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Panel\Scopes;
use Byfareska\Crud\Routing\RecordUrls;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;

/**
 * A notification, an e-mail made by a worker: no request, yet a link to a record - absolute by
 * framework.router.default_uri, of the panel of its resource.
 */
final class RecordLinksOutsideOfAPanelTest extends PanelTestCase
{
    public function testALinkToARecordInAWorker(): void
    {
        $container = $this->boot('en');
        $requests = $container->get(RequestStack::class);
        self::assertInstanceOf(RequestStack::class, $requests);
        self::assertNull($requests->getMainRequest(), 'As in a worker.');

        $urls = $container->get(RecordUrls::class);
        self::assertInstanceOf(RecordUrls::class, $urls);
        self::assertSame('https://shop.example.com/contracts/7', $urls->url('contract', 7));

        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        self::assertSame(
            'https://shop.example.com/contracts/7/edit',
            $twig->createTemplate("{{ crud_record_url('contract', 7, 'edit') }}")->render(),
            'In the template of an e-mail.',
        );
    }

    public function testThePanelOfWhatIsMadeOutsideOfAPanel(): void
    {
        $scopes = $this->boot('en')->get(Scopes::class);
        self::assertInstanceOf(Scopes::class, $scopes);
        self::assertSame('panel', $scopes->current()->name, 'The first of "scopes".');

        $scopes = $this->boot('en', ['default_scope' => 'partner'])->get(Scopes::class);
        self::assertInstanceOf(Scopes::class, $scopes);
        self::assertSame('partner', $scopes->current()->name);
    }
}

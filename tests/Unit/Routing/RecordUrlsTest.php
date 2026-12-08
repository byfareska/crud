<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Routing;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Driver\Doctrine\DoctrineSource;
use Byfareska\Crud\Panel\Scope;
use Byfareska\Crud\Resource\CrudRegistry;
use Byfareska\Crud\Resource\CrudResourceProvider;
use Byfareska\Crud\Resource\DefaultIdMapper;
use Byfareska\Crud\Routing\ConfiguredRecordScopeResolver;
use Byfareska\Crud\Routing\CrudRoutes;
use Byfareska\Crud\Routing\PageParameters;
use Byfareska\Crud\Routing\RecordScopeResolver;
use Byfareska\Crud\Routing\RecordUrls;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Exception\MissingMandatoryParametersException;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;

/**
 * A link to a record where no page of a panel is asked for - a notification, an e-mail, a worker: of the panel of its
 * resource, absolute by the router's context (framework.router.default_uri).
 */
final class RecordUrlsTest extends TestCase
{
    private CrudRegistry $registry;

    private PageParameters $pageParameters;

    protected function setUp(): void
    {
        $resources = [
            // The orders in the panel of the staff, and in the portal of every shop (/{shop}/portal) - its customers'.
            new AsCrud('order', '/orders', 'cart', source: new DoctrineSource(stdClass::class), scope: 'admin'),
            new AsCrud('my_order', '/orders', 'cart', source: new DoctrineSource(stdClass::class), scope: 'portal'),
            new AsCrud(
                'profile',
                '/profile',
                'person',
                source: new DoctrineSource(stdClass::class),
                scope: 'portal',
                own: true,
            ),
        ];
        $this->registry = new CrudRegistry(providers: [new readonly class ($resources) implements CrudResourceProvider {
            /**
             * @param list<AsCrud> $resources
             */
            public function __construct(private array $resources)
            {
            }

            public function resources(): iterable
            {
                yield from $this->resources;
            }
        }]);
        $this->pageParameters = new PageParameters();
    }

    public function testOutsideOfARequestTheAddressOfTheRecordIsAbsolute(): void
    {
        $urls = $this->urls(new RequestStack());

        self::assertSame('https://shop.example.com/admin/orders/7', $urls->url('order', 7));
        self::assertSame('https://shop.example.com/admin/orders/7/edit', $urls->url('order', '7', 'edit'));
        self::assertSame('https://shop.example.com/admin/orders', $urls->url('order', page: 'list'));
        self::assertSame('/admin/orders/7', $urls->url('order', 7, absolute: false));
        $id = new class implements Stringable {
            public function __toString(): string
            {
                return '0193a5f0-7c1e-7000-8000-000000000001';
            }
        };
        self::assertSame(
            'https://shop.example.com/admin/orders/0193a5f0-7c1e-7000-8000-000000000001',
            $urls->url('order', $id),
            'An id as an IdMapper writes it.',
        );
    }

    public function testThePrefixOfThePanelTakesTheParametersOfTheJob(): void
    {
        $urls = $this->urls(new RequestStack());

        self::assertSame(
            'https://shop.example.com/acme/portal/orders/7',
            $this->pageParameters->within(['shop' => 'acme'], static fn (): string => $urls->url('my_order', 7)),
        );
        self::assertSame(
            'https://shop.example.com/globex/portal/profile',
            $urls->url('profile', 7, parameters: ['shop' => 'globex']),
            'One\'s own record: no id in the address.',
        );

        $this->expectException(MissingMandatoryParametersException::class);
        $urls->url('my_order', 7);
    }

    public function testARecordOfSeveralPanelsIsLinkedInTheOneChosen(): void
    {
        $nowhere = $this->urls(new RequestStack());
        self::assertSame(
            'https://shop.example.com/admin/orders/7',
            $nowhere->url(['order', 'my_order'], 7),
            'None chosen: the first.',
        );

        $portal = $this->urls(new RequestStack(), new ConfiguredRecordScopeResolver('portal'));
        self::assertSame(
            'https://shop.example.com/acme/portal/orders/7',
            $portal->url(['order', 'my_order'], 7, parameters: ['shop' => 'acme']),
        );

        $byTheRecipient = $this->urls(new RequestStack(), new class implements RecordScopeResolver {
            public function scopeOf(array $resources): string
            {
                return 'admin';
            }
        });
        self::assertSame('admin', $byTheRecipient->resourceOf(['my_order', 'order'])->scope);
    }

    public function testOnAPageOfAPanelItsOwnResource(): void
    {
        $requests = new RequestStack();
        $requests->push(new Request(attributes: [Scope::ATTRIBUTE => 'portal']));

        $urls = $this->urls($requests, new ConfiguredRecordScopeResolver('admin'));

        self::assertSame('my_order', $urls->resourceOf(['order', 'my_order'])->name);
    }

    public function testNoSuchResourceNorPage(): void
    {
        $urls = $this->urls(new RequestStack());

        try {
            $urls->url('invoice', 7);
            self::fail('No resource "invoice".');
        } catch (InvalidArgumentException $exception) {
            self::assertStringContainsString('"invoice"', $exception->getMessage());
        }

        $this->expectException(RouteNotFoundException::class);
        $urls->url('order', 7, 'history');
    }

    private function urls(RequestStack $requests, ?RecordScopeResolver $scopes = null): RecordUrls
    {
        $routes = new CrudRoutes($this->registry);
        $admin = $routes->of('admin');
        $admin->addPrefix('/admin');
        $portal = $routes->of('portal');
        $portal->addPrefix('/{shop}/portal');
        $admin->addCollection($portal);

        return new RecordUrls(
            $this->registry,
            new UrlGenerator($admin, RequestContext::fromUri('https://shop.example.com/')),
            $requests,
            $scopes ?? new ConfiguredRecordScopeResolver(),
            new DefaultIdMapper(),
            $this->pageParameters,
        );
    }
}

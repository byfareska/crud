<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Resource;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Driver\Doctrine\DoctrineSource;
use Byfareska\Crud\Resource\AfterSave;
use Byfareska\Crud\Resource\CrudOperation;
use Byfareska\Crud\Resource\CrudListedIn;
use Byfareska\Crud\Resource\CrudRegistry;
use Byfareska\Crud\Resource\CrudResourceProvider;
use Byfareska\Crud\Resource\DefaultCrudReturn;
use Byfareska\Crud\Resource\ListState;
use Byfareska\Crud\Tests\Unit\Fixtures\ShowThingDto;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

final class DefaultCrudReturnTest extends TestCase
{
    public function testTheWayBackIsTheList(): void
    {
        self::assertSame('/gadgets', $this->return()->afterSave($this->gadget(), '7', false));
        self::assertSame('/gadgets', $this->return()->afterSaveTo($this->gadget(), '7', true, AfterSave::Return));
    }

    public function testEditLeadsToTheEditFormOfTheRecordSavedAddedOrNot(): void
    {
        self::assertSame('/gadgets/7/edit', $this->return()->afterSaveTo($this->gadget(), '7', false, AfterSave::Edit));
        self::assertSame('/gadgets/8/edit', $this->return()->afterSaveTo($this->gadget(), '8', true, AfterSave::Edit));
    }

    public function testANewRecordWhoseIdIsNotKnownGoesBack(): void
    {
        self::assertSame('/gadgets', $this->return()->afterSaveTo($this->gadget(), null, true, AfterSave::Edit));
        self::assertSame('/gadgets', $this->return()->afterSaveTo($this->gadget(), null, true, AfterSave::Show));
    }

    public function testShowLeadsToTheDetailsOfTheRecord(): void
    {
        self::assertSame('/gadgets/7', $this->return()->afterSaveTo($this->gadget(), '7', true, AfterSave::Show));
    }

    public function testWhatTheResourceDoesNotDoGoesBack(): void
    {
        $return = $this->return();
        $gadget = $this->gadget()->refusing(CrudOperation::Read, CrudOperation::Update, CrudOperation::Create);

        self::assertSame('/gadgets', $return->afterSaveTo($gadget, '7', false, AfterSave::Show));
        self::assertSame('/gadgets', $return->afterSaveTo($gadget, '7', false, AfterSave::Edit));
        self::assertSame('/gadgets', $return->afterSaveTo($gadget, '7', false, AfterSave::New));
    }

    public function testNewLeadsToTheAddForm(): void
    {
        self::assertSame('/gadgets/new', $this->return()->afterSaveTo($this->gadget(), '7', true, AfterSave::New));
    }

    public function testOnesOwnRecordHasAnAddressWithoutAnId(): void
    {
        $profile = new AsCrud('profile', '/profile', 'person', read: ShowThingDto::class, own: true);

        self::assertSame('/profile', $this->return()->afterSaveTo($profile, null, false, AfterSave::Show));
    }

    public function testTheWayBackIsTheListAsItWasLeft(): void
    {
        $list = new ListState(2, 50, '-name', ['query' => 'jan']);
        $expected = '/gadgets/page/2?filters%5Bquery%5D=jan&size=50&sort=-name';

        self::assertSame($expected, $this->return()->url($this->gadget(), '7', $list));
        self::assertSame($expected, $this->return()->afterSave($this->gadget(), '7', false, $list));
        self::assertSame(
            $expected,
            $this->return()->afterSaveTo($this->gadget(), '7', false, AfterSave::Return, $list),
        );
        self::assertSame($expected, $this->return()->afterDelete($this->gadget(), '7', $list));
        // Without one: the list from its start, as before.
        self::assertSame('/gadgets', $this->return()->url($this->gadget(), '7'));
    }

    public function testThePagesASaveLeadsToCarryTheListOn(): void
    {
        $list = new ListState(2, filters: ['query' => 'jan']);
        $carried = '?return=filters%255Bquery%255D%3Djan%26page%3D2';

        self::assertSame(
            '/gadgets/7/edit' . $carried,
            $this->return()->afterSaveTo($this->gadget(), '7', false, AfterSave::Edit, $list),
        );
        self::assertSame(
            '/gadgets/7' . $carried,
            $this->return()->afterSaveTo($this->gadget(), '7', false, AfterSave::Show, $list),
        );
        self::assertSame(
            '/gadgets/new' . $carried,
            $this->return()->afterSaveTo($this->gadget(), '7', true, AfterSave::New, $list),
        );
        // The list from its start is no list to carry.
        self::assertSame(
            '/gadgets/7/edit',
            $this->return()->afterSaveTo($this->gadget(), '7', false, AfterSave::Edit, new ListState()),
        );
    }

    public function testOnesOwnRecordHasNoListToGoBackTo(): void
    {
        $profile = new AsCrud('profile', '/profile', 'person', read: ShowThingDto::class, own: true);
        $list = new ListState(2);

        self::assertSame('/profile', $this->return()->url($profile, null, $list));
        self::assertSame('/profile', $this->return()->afterSaveTo($profile, null, false, AfterSave::Show, $list));
    }

    public function testARecordListedInAnotherListIsTheFilterOfThatList(): void
    {
        $return = $this->return();

        self::assertSame('/gadgets?filters%5Bbox%5D=7', $return->url($this->box(), '7'));
        // A new one not saved, and one deleted: the list without the filter.
        self::assertSame('/gadgets', $return->url($this->box()));
        self::assertSame('/gadgets', $return->afterDelete($this->box(), '7'));
    }

    public function testARecordListedInAnotherListGoesBackToThatListAsItWasLeftFilteredByIt(): void
    {
        $return = $this->return();
        // Opened from the list in another box, searched: in this box, searched, from its first page.
        $elsewhere = new ListState(3, 50, null, ['box' => '5', 'query' => 'jan']);
        self::assertSame(
            '/gadgets?filters%5Bbox%5D=7&filters%5Bquery%5D=jan&size=50',
            $return->url($this->box(), '7', $elsewhere),
        );
        // Opened from the list in this very box: the same page.
        $here = new ListState(3, null, null, ['box' => '7']);
        self::assertSame('/gadgets/page/3?filters%5Bbox%5D=7', $return->url($this->box(), '7', $here));
        // Deleted: the list as it was left, not in the box that is gone.
        self::assertSame(
            '/gadgets/page/3?filters%5Bbox%5D=5&filters%5Bquery%5D=jan&size=50',
            $return->afterDelete($this->box(), '7', $elsewhere),
        );
        self::assertSame('/gadgets', $return->afterDelete($this->box(), '7', $here));
        // The filter in its parts, as the list writes a relation.
        $inParts = new ListState(3, null, null, ['box' => ['comparison' => 'eq', 'value' => '7']]);
        self::assertSame('/gadgets', $return->afterDelete($this->box(), '7', $inParts));
    }

    private function box(): AsCrud
    {
        return new AsCrud(
            'box',
            '/boxes',
            'box',
            source: new DoctrineSource(stdClass::class),
            listedIn: new CrudListedIn('gadget', 'box'),
        );
    }

    private function gadget(): AsCrud
    {
        return new AsCrud('gadget', '/gadgets', 'box', source: new DoctrineSource(stdClass::class));
    }

    private function return(): DefaultCrudReturn
    {
        $routes = new RouteCollection();
        // As CrudRoutes makes it: the page in the path, left out for the first.
        $routes->add('crud_gadget_list', new Route(
            '/gadgets/{_pages}/{page}',
            ['_pages' => 'page', 'page' => 1],
            ['_pages' => 'page', 'page' => '[1-9]\d*'],
        ));
        $routes->add('crud_gadget_new', new Route('/gadgets/new'));
        $routes->add('crud_gadget_show', new Route('/gadgets/{id}'));
        $routes->add('crud_gadget_edit', new Route('/gadgets/{id}/edit'));
        $routes->add('crud_profile_show', new Route('/profile'));
        $routes->add('crud_profile_edit', new Route('/profile/edit'));

        $gadget = $this->gadget();
        $resources = new readonly class ($gadget) implements CrudResourceProvider {
            public function __construct(private AsCrud $gadget)
            {
            }

            public function resources(): iterable
            {
                yield $this->gadget;
            }
        };

        return new DefaultCrudReturn(
            new CrudRegistry(providers: [$resources]),
            new UrlGenerator($routes, new RequestContext()),
        );
    }
}

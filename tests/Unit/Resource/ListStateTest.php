<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Resource;

use Byfareska\Crud\Resource\ListState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ListStateTest extends TestCase
{
    public function testAQueryOfAListIsTakenAndGivenBackTheSame(): void
    {
        $state = ListState::fromQuery('filters%5Bquery%5D=jan&filters%5Bprice%5D%5Bcomparison%5D=gt'
            . '&filters%5Bprice%5D%5Bvalue%5D=10&page=3&size=50&sort=-name%2Cemail');

        self::assertInstanceOf(ListState::class, $state);
        self::assertSame(3, $state->page);
        self::assertSame(50, $state->size);
        self::assertSame('-name,email', $state->sort);
        self::assertSame(['query' => 'jan', 'price' => ['comparison' => 'gt', 'value' => '10']], $state->filters);
        self::assertEquals($state, ListState::fromQuery($state->query()));
    }

    public function testTheParametersOfTheRouteLeaveOutWhatTheListStartsWith(): void
    {
        self::assertSame([], new ListState()->parameters());
        self::assertTrue(new ListState()->isEmpty());
        self::assertSame('', new ListState()->query());
        self::assertSame(
            ['filters' => ['query' => 'jan'], 'page' => 2, 'sort' => 'name'],
            new ListState(2, null, 'name', ['query' => 'jan'])->parameters(),
        );
        self::assertSame(['page' => 2], ListState::fromQuery('page=2')?->parameters());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function notAList(): iterable
    {
        yield 'nothing' => [null];
        yield 'empty' => [''];
        yield 'an array' => [['page' => '2']];
        yield 'an address' => ['https://evil.example/'];
        yield 'an address of no scheme' => ['//evil.example/users'];
        yield 'a path' => ['/admin/users/page/2?filters[query]=jan'];
        yield 'a backslash' => ['/\\evil.example'];
        yield 'another parameter' => ['page=2&preview=7'];
        yield 'an address beside' => ['page=2&url=https%3A%2F%2Fevil.example'];
        yield 'page zero' => ['page=0'];
        yield 'a page of no number' => ['page=two'];
        yield 'a negative page' => ['page=-1'];
        yield 'a page too big' => ['page=12345678901'];
        yield 'a page of many' => ['page[]=2'];
        yield 'a size of no number' => ['size=1e3'];
        yield 'a sort with a line break' => ['sort=name%0Aemail'];
        yield 'a sort of many' => ['sort[]=name'];
        yield 'filters of no name' => ['filters=jan'];
        yield 'filters too deep' => ['filters[a][b][c][d]=1'];
        yield 'a filter named with a control character' => ['filters[a%00b]=1'];
        yield 'too long' => ['filters[query]=' . str_repeat('a', ListState::MAX_LENGTH)];
    }

    #[DataProvider('notAList')]
    public function testWhatIsNotTheQueryOfAListIsNotTaken(mixed $query): void
    {
        self::assertNull(ListState::fromQuery($query));
    }

    public function testTooManyFiltersAreNotTaken(): void
    {
        $filters = http_build_query(['filters' => array_fill(0, 101, 'x')]);

        self::assertNull(ListState::fromQuery($filters));
        self::assertNotNull(ListState::fromQuery(http_build_query(['filters' => array_fill(0, 100, 'x')])));
    }

    public function testAnotherValueOfAFilterIsAnotherListFromItsFirstPage(): void
    {
        $state = new ListState(3, 50, 'name', ['folder' => '7', 'query' => 'x']);

        self::assertSame(3, $state->withFilter('folder', '7')->page);
        $other = $state->withFilter('folder', '8');
        self::assertSame(1, $other->page);
        self::assertSame(['folder' => '8', 'query' => 'x'], $other->filters);
        self::assertSame(50, $other->size);
        self::assertSame(['query' => 'x'], $state->withFilter('folder', null)->filters);
        // As the list has it: a number, or in parts.
        self::assertSame(3, new ListState(3, filters: ['folder' => 7])->withFilter('folder', '7')->page);
        $parts = new ListState(3, filters: ['folder' => ['comparison' => 'eq', 'value' => '7']]);
        self::assertSame('7', $parts->filter('folder'));
        self::assertSame(3, $parts->withFilter('folder', '7')->page);
        self::assertNull($parts->filter('query'));
    }
}

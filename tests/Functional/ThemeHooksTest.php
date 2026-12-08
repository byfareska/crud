<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\KernelInterface;
use Twig\Environment;

/**
 * What a theme of the application or its stylesheet finds the parts of the panel by, the same in every theme: the
 * classes crud-list, crud-form, crud-show, crud-details, crud-detail..., data-field on the cells, headings and values
 * of a field, data-crud-loading while something loads - and the classes of a theme by token (crud_class()), which a
 * theme of the application changes in its configuration ("branded" of the TestKernel).
 */
final class ThemeHooksTest extends PanelTestCase
{
    private string $theme = Themes::DAISYUI;

    /**
     * @return iterable<string, array{string}>
     */
    public static function themes(): iterable
    {
        yield 'daisyui' => [Themes::DAISYUI];
        yield 'bootstrap5' => [Themes::BOOTSTRAP5];
        yield 'tailwind' => [Themes::TAILWIND];
    }

    #[DataProvider('themes')]
    public function testTheListMarksItsPartsAndTheFieldsOfItsCells(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $list = $this->page('/customers?preview=1');

        self::assertCount(1, $this->elements($list, '.crud-list'));
        self::assertSame(['Ewa Lisowska'], self::texts($list, 'tbody td[data-field="name"]'));
        self::assertCount(1, $this->elements($list, 'thead th[data-field="tariff"]'));
        self::assertCount(2, $this->elements($list, '[data-crud-part="actions"]'));
        $rows = $this->elements($list, '[data-loading*="delay|action(sortBy)"]')[0] ?? null;
        self::assertInstanceOf(Element::class, $rows);
        self::assertStringContainsString(
            'delay|action(sortBy)|addClass(opacity-50) delay|action(sortBy)|addAttribute(data-crud-loading)',
            (string) $rows->getAttribute('data-loading'),
        );
        $preview = $this->elements($list, '.crud-preview')[0] ?? null;
        self::assertInstanceOf(Element::class, $preview);
        self::assertSame(
            'action(preview)|addClass(opacity-50) action(preview)|addAttribute(data-crud-loading)',
            $preview->getAttribute('data-loading'),
        );
        self::assertSame(['Ewa Lisowska'], self::texts($list, '.crud-preview .crud-detail[data-field="name"] dd'));
    }

    #[DataProvider('themes')]
    public function testTheDetailsAndTheFormAreMarked(string $theme): void
    {
        $this->theme = $theme;
        $this->boot();
        $this->seed();

        $details = $this->page('/customers/1');
        self::assertSame(
            ['Ewa Lisowska'],
            self::texts($details, '.crud-show .crud-details dl.crud-detail[data-field="name"] dd'),
        );
        self::assertCount(1, $this->elements($details, '.crud-page-head'));

        $form = $this->page('/customers/new');
        self::assertCount(1, $this->elements($form, '.crud-form form'));
    }

    public function testAThemeOfTheApplicationChangesClassesOfItsParent(): void
    {
        $this->theme = 'branded';
        $this->boot();
        $this->seed();

        $form = $this->page('/customers/new');
        self::assertCount(1, $this->elements($form, '.crud-form > section.panel.glass form'));
        self::assertCount(1, $this->elements($form, 'button[type="submit"][class="btn btn-accent"]'));
        // What it does not change is its parent's.
        self::assertCount(1, $this->elements($form, '.crud-page-head a.btn.btn-sm.btn-outline-secondary'));

        $list = $this->page('/customers');
        self::assertCount(1, $this->elements($list, '.crud-list > section.panel.glass.overflow-hidden'));
        // No class while the rows load, only the attribute; the preview fades as its parent's does.
        self::assertCount(0, $this->elements($list, '[data-loading*="action(bulk)"][data-loading*="addClass"]'));
        self::assertCount(1, $this->elements($list, '[data-loading*="action(bulk)|addAttribute(data-crud-loading)"]'));
        self::assertCount(1, $this->elements($list, '.crud-preview[data-loading*="addClass(opacity-50)"]'));
    }

    public function testThePanelOfAListAndItsPreviewTakeTheAttributesOfTheirOwn(): void
    {
        $this->boot();
        $this->seed();
        $twig = $this->container()->get('twig');
        self::assertInstanceOf(Environment::class, $twig);

        $list = $twig->createTemplate(
            "{{ component('Crud:List', {resource: 'customer', inUrl: false, 'card:class': 'my-card', "
            . "'card:data-zone': 'list', 'preview:data-resize': 'preview'}) }}",
        )->render();

        $card = $this->elements($list, '.crud-list > section')[0] ?? null;
        self::assertInstanceOf(Element::class, $card);
        self::assertSame('card card-border bg-base-100 shadow-xs my-card', $card->getAttribute('class'));
        self::assertSame('list', $card->getAttribute('data-zone'));
        // Its own controller stays.
        self::assertSame('filters-panel', $card->getAttribute('data-controller'));
        self::assertCount(1, $this->elements($list, '.crud-preview[data-resize="preview"]'));
        // Not on the root.
        self::assertCount(0, $this->elements($list, '.crud-list.my-card, .crud-list[data-zone]'));

        $form = $twig->createTemplate(
            "{{ component('Crud:Form', {resource: 'customer', 'card:class': 'my-card'}) }}",
        )->render();
        self::assertCount(1, $this->elements($form, '.crud-form > section.card.my-card form'));
    }

    /** A page drawn with the theme of the test (chosen after the kernel reset its services). */
    private function page(string $uri): string
    {
        $kernel = $this->container()->get('kernel');
        self::assertInstanceOf(KernelInterface::class, $kernel);
        $kernel->boot();
        $themes = $this->container()->get(Themes::class);
        self::assertInstanceOf(Themes::class, $themes);
        $themes->use($this->theme);

        return $this->request($uri);
    }

    /**
     * The elements of a page a CSS selector finds.
     *
     * @return list<Element>
     */
    private function elements(string $html, string $selector): array
    {
        return array_values(iterator_to_array(
            HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll($selector),
        ));
    }
}

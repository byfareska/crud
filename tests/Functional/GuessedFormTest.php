<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Tests\Functional\App\Entity\ContactChannel;
use Byfareska\Crud\Tests\Functional\App\Entity\Customer;
use Byfareska\Crud\Theme\Themes;
use Dom\Element;
use Dom\HTMLDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Request;

/**
 * The guessed form of a Doctrine resource in the panel of an application: a list of enums (a simple_array column with
 * an enumType) is a choice of its cases, which the live form carries and saves - not the collection of text fields
 * Doctrine guesses, whose enums the edit page could not render.
 */
final class GuessedFormTest extends PanelTestCase
{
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
    public function testAListOfEnumsIsAChoiceOfItsCases(string $theme): void
    {
        $this->boot();
        $this->seed();
        $this->theme($theme);

        $html = $this->request('/customers/1/edit');

        $select = $this->elements($html, 'select[name="customer[channels][]"]');
        self::assertCount(1, $select);
        self::assertTrue($select[0]->hasAttribute('multiple'));
        // Nullable: none of them is a choice too.
        self::assertFalse($select[0]->hasAttribute('required'));
        // Every case, labelled by its trans(); the record's chosen.
        self::assertSame(['telefon', 'list'], self::texts($html, 'select[name="customer[channels][]"] option'));
        self::assertSame(
            ['phone', 'letter'],
            array_map(
                static fn (Element $option): string => (string) $option->getAttribute('value'),
                $this->elements($html, 'select[name="customer[channels][]"] option[selected]'),
            ),
        );
        // The live form carries the values of the enums (its values under the name of the form).
        $values = $this->props($html)['customer'];
        self::assertIsArray($values);
        self::assertSame(['phone', 'letter'], $values['channels']);
    }

    public function testAListOfEnumsIsSavedAsItsCases(): void
    {
        $this->boot();
        $this->seed();
        $page = '/customers/1/edit';

        // As LiveComponent's script sends the field changed.
        $request = Request::create('/_crud/Crud:Form/save', 'POST', ['data' => json_encode([
            'props' => $this->props($this->request($page)),
            'updated' => ['customer.channels' => ['letter']],
            'args' => [],
        ], JSON_THROW_ON_ERROR)]);
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->headers->set('Accept', 'application/vnd.live-component+html');
        $request->headers->set('X-Live-Url', $page);
        $response = $this->handle($request);
        self::assertContains($response->getStatusCode(), [204, 302, 303], (string) $response->getContent());

        $this->entities()->clear();
        $customer = $this->entities()->find(Customer::class, 1);
        self::assertInstanceOf(Customer::class, $customer);
        self::assertSame([ContactChannel::Letter], $customer->channels);
    }

    private function theme(string $theme): void
    {
        $themes = $this->container()->get(Themes::class);
        self::assertInstanceOf(Themes::class, $themes);
        $themes->use($theme);
    }

    /**
     * The props of the live form of a page.
     *
     * @return array<mixed>
     */
    private function props(string $html): array
    {
        $form = $this->elements($html, '[data-live-name-value="Crud:Form"]')[0] ?? null;
        self::assertInstanceOf(Element::class, $form);
        $props = json_decode((string) $form->getAttribute('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($props);

        return $props;
    }

    /**
     * @return list<Element>
     */
    private function elements(string $html, string $selector): array
    {
        return array_values(iterator_to_array(
            HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelectorAll($selector),
        ));
    }
}

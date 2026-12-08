<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Resource\CrudRegistry;
use Byfareska\Crud\Resource\CrudToast;
use Byfareska\Crud\Translation\CrudText;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The bundle's texts are in its own domain and lose to every other file of it: one of the application - of ICU or
 * not - and one of a bundle registered before CrudBundle (tests/Functional/Module). The texts of the resources stay in
 * "messages", and fall back to the bundle's.
 */
final class BundleTextsTest extends PanelTestCase
{
    public function testAFileOfTheApplicationOverridesATextOfTheBundle(): void
    {
        self::assertSame('Idź do strony', $this->text('ui.pagination.jump'));
    }

    public function testAFileOfNoIcuOverridesATextOfTheBundle(): void
    {
        self::assertSame('Następna strona (PageDown)', $this->text('ui.pagination.next_tip'));
    }

    public function testABundleRegisteredBeforeCrudBundleOverridesATextOfIt(): void
    {
        self::assertSame('Poprzednia strona (PageUp)', $this->text('ui.pagination.previous_tip'));
    }

    public function testWhatNobodyOverrodeIsTheBundles(): void
    {
        self::assertSame('Wpisz numer strony', $this->text('ui.pagination.jump_hint'));
        self::assertSame('Next page', $this->text('ui.pagination.next_tip', 'en'));
    }

    public function testTheBundlesTextsAreNotInMessages(): void
    {
        $translator = $this->translator();

        self::assertSame('ui.pagination.jump_hint', $translator->trans('ui.pagination.jump_hint', locale: 'pl'));
    }

    public function testAPageShowsTheTextsOfTheApplication(): void
    {
        $this->boot();
        $this->seed();

        $html = $this->request('/contracts');

        self::assertStringContainsString('Na liście: <strong>1</strong> z 1', $html);
        self::assertStringContainsString('title="Poprzednia strona (PageUp)"', $html);
        self::assertStringContainsString('title="Następna strona (PageDown)"', $html);
        // Given to the form of the filters as translatables: its placeholder, the comparisons.
        self::assertContains('Wszystkie', self::texts($html, 'select option'));
        self::assertContains('równa się', self::texts($html, 'select option'));
        // A section of the menu of the bundle's, and one of the application's ("messages").
        $sections = self::texts($html, 'nav[data-panel-nav] .menu-title');
        self::assertContains('Start', $sections);
        self::assertContains('Rozliczenia', $sections);
    }

    public function testAToastOfAResourceFallsBackToTheBundles(): void
    {
        $translator = $this->translator();
        $registry = $this->container()->get(CrudRegistry::class);
        self::assertInstanceOf(CrudRegistry::class, $registry);

        self::assertSame(
            'Umowa 7 usunięta',
            CrudToast::text($translator, $registry->get('contract'), 'deleted', ['id' => '7']),
        );
        self::assertSame('Usunięto', CrudToast::text($translator, $registry->get('customer'), 'deleted'));
    }

    public function testAKeyOfEitherIsTranslatedWhereItIs(): void
    {
        $translator = $this->translator();

        self::assertSame('Główne', CrudText::translate($translator, 'panel.nav.section.main', locale: 'pl'));
        self::assertSame('Rozliczenia', CrudText::translate($translator, 'panel.section.billing', locale: 'pl'));
        self::assertSame('app.unknown', CrudText::translate($translator, 'app.unknown', locale: 'pl'));
    }

    private function text(string $key, string $locale = 'pl'): string
    {
        return $this->translator()->trans($key, [], CrudText::DOMAIN, $locale);
    }

    private function translator(): TranslatorInterface
    {
        $translator = $this->boot()->get('translator');
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        return $translator;
    }
}

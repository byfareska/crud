<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Translation;

use Byfareska\Crud\Translation\CrudText;
use Byfareska\Crud\Twig\CrudTextExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A key the bundle or the application may give is translated where it is: in the bundle's domain when that has it -
 * also in a language it falls back to - else in "messages".
 */
final class CrudTextTest extends TestCase
{
    public function testAKeyOfTheBundleInItsDomain(): void
    {
        self::assertSame('Main', CrudText::translate($this->translator(), 'panel.nav.section.main'));
        self::assertSame(CrudText::DOMAIN, CrudText::domainOf($this->translator(), 'panel.nav.section.main'));
    }

    public function testAKeyOfTheApplicationInMessages(): void
    {
        self::assertSame('Billing', CrudText::translate($this->translator(), 'app.nav.billing'));
        self::assertSame('messages', CrudText::domainOf($this->translator(), 'app.nav.billing'));
        self::assertSame('app.unknown', CrudText::translate($this->translator(), 'app.unknown'));
    }

    public function testTheBundlesDomainOfTheLanguageFallenBackTo(): void
    {
        $translator = $this->translator();

        self::assertSame('Main', CrudText::translate($translator, 'panel.nav.section.main', locale: 'pl'));
    }

    public function testAKeyOfTheBundleWrittenInMessagesIsNoOverride(): void
    {
        $translator = $this->translator();
        $translator->addResource('array', ['panel.nav.section.main' => 'Principal'], 'en', 'messages');

        self::assertSame('Main', CrudText::translate($translator, 'panel.nav.section.main'));
    }

    public function testAsATranslatable(): void
    {
        $text = new CrudText('panel.widget.removed', ['title' => 'Clock']);

        self::assertSame('Clock removed', $text->trans($this->translator()));
        self::assertSame('panel.widget.removed', (string) $text);
    }

    public function testATranslatorWithoutCatalogues(): void
    {
        $translator = new class implements TranslatorInterface {
            /** @param array<string, mixed> $parameters */
            public function trans(
                string $id,
                array $parameters = [],
                ?string $domain = null,
                ?string $locale = null,
            ): string {
                $texts = $domain === CrudText::DOMAIN ? ['panel.nav.section.main' => 'Main'] : [];

                return new IdentityTranslator()->trans($texts[$id] ?? $id, $parameters);
            }

            public function getLocale(): string
            {
                return 'en';
            }
        };

        self::assertSame(CrudText::DOMAIN, CrudText::domainOf($translator, 'panel.nav.section.main'));
        self::assertSame('messages', CrudText::domainOf($translator, 'app.nav.billing'));
    }

    public function testTheFilterOfTwig(): void
    {
        $filter = new CrudTextExtension($this->translator());

        self::assertSame('Main', $filter->trans('panel.nav.section.main'));
        self::assertSame('Billing', $filter->trans('app.nav.billing'));
        self::assertSame('Clock removed', $filter->trans('panel.widget.removed', ['title' => 'Clock']));
        self::assertSame('Billing', $filter->trans(new TranslatableMessage('app.nav.billing')));
        self::assertSame('', $filter->trans(null));
        self::assertSame('', $filter->trans(''));
    }

    /** English, the language others fall back to: a text of the bundle and one of the application. */
    private function translator(): Translator
    {
        $translator = new Translator('en');
        $translator->setFallbackLocales(['en']);
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', [
            'panel.nav.section.main' => 'Main',
            'panel.widget.removed' => '{title} removed',
        ], 'en', CrudText::DOMAIN . '+intl-icu');
        $translator->addResource('array', ['app.nav.billing' => 'Billing'], 'en', 'messages+intl-icu');

        return $translator;
    }
}

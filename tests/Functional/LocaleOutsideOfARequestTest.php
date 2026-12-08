<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional;

use Byfareska\Crud\Translation\CrudText;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\LocaleSwitcher;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A worker, a command, an e-mail: no request, so the texts of the bundle are in the default locale of the translator -
 * and in the language of the one they are for within LocaleSwitcher::runWithLocale(), with no service of the bundle's
 * to set.
 */
final class LocaleOutsideOfARequestTest extends PanelTestCase
{
    public function testTheTextsOfAWorkerAreInTheLanguageItRunsWithin(): void
    {
        $container = $this->boot('en');
        $requests = $container->get(RequestStack::class);
        self::assertInstanceOf(RequestStack::class, $requests);
        self::assertNull($requests->getMainRequest(), 'As in a worker.');
        $translator = $container->get('translator');
        self::assertInstanceOf(TranslatorInterface::class, $translator);
        $switcher = $container->get('translation.locale_switcher');
        self::assertInstanceOf(LocaleSwitcher::class, $switcher);
        $added = static fn (): string => $translator->trans('crud.toast.created', [], CrudText::DOMAIN);

        self::assertSame('Added', $added(), 'framework.default_locale.');
        self::assertSame('Dodano', $switcher->runWithLocale('pl', $added));
        self::assertSame('Added', $added(), 'And back.');
    }
}

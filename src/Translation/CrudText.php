<?php

declare(strict_types=1);

namespace Byfareska\Crud\Translation;

use Stringable;
use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The bundle's own texts are in a domain of their own, "byfareska_crud" - the application overrides one in a file of
 * that domain (translations/byfareska_crud+intl-icu.en.yaml); what the application writes of its resources
 * ("crud.product.title") is in "messages".
 *
 * A key either may give - the label of an action, of a widget or of a setting, a section of the menu, a refusal - is
 * translated by translate(): in the bundle's domain when it has the key (in the language or in one it falls back to),
 * else in "messages". `{{ widget.title|crud_trans }}` in a template; `new CrudText($key)` where a translatable is
 * taken (the label of a choice).
 */
final readonly class CrudText implements TranslatableInterface, Stringable
{
    public const string DOMAIN = 'byfareska_crud';

    /**
     * @param array<string, mixed> $parameters
     */
    public function __construct(
        public string $key,
        public array $parameters = [],
    ) {
    }

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return self::translate($translator, $this->key, $this->parameters, $locale);
    }

    public function __toString(): string
    {
        return $this->key;
    }

    /** The domain a key of the bundle or of the application is in: the bundle's when it has the key, else "messages". */
    public static function domainOf(TranslatorInterface $translator, string $key, ?string $locale = null): string
    {
        $bundle = $translator instanceof TranslatorBagInterface
            ? $translator->getCatalogue($locale)->has($key, self::DOMAIN)
            : $translator->trans($key, [], self::DOMAIN, $locale) !== $key;

        return $bundle ? self::DOMAIN : 'messages';
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public static function translate(
        TranslatorInterface $translator,
        string $key,
        array $parameters = [],
        ?string $locale = null,
    ): string {
        return $translator->trans($key, $parameters, self::domainOf($translator, $key, $locale), $locale);
    }
}

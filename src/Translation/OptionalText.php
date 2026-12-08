<?php

declare(strict_types=1);

namespace Byfareska\Crud\Translation;

use Symfony\Component\Translation\TranslatorBagInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A text that does not have to be translated: its translation when the application has the key, else null - and the
 * caller's own text then (the bundle's toast, a name made of a name).
 *
 * Whether it has the key is asked of the catalogue of the language, and of those it falls back to, not read from the
 * text: a missing key comes back with its parameters replaced, no longer the key, when the name of one is a part of it
 * ("crud.knowledge_file.toast.updated" with {file}: "crud.knowledge_.toast.updated"). A translator without catalogues
 * (no TranslatorBagInterface) is asked for the key without parameters, which it returns as it is when it has none.
 */
final readonly class OptionalText
{
    /**
     * @param array<string, mixed> $parameters
     */
    public static function trans(
        TranslatorInterface $translator,
        string $key,
        array $parameters = [],
        ?string $domain = null,
        ?string $locale = null,
    ): ?string {
        $translated = $translator instanceof TranslatorBagInterface
            ? $translator->getCatalogue($locale)->has($key, $domain ?? 'messages')
            : $translator->trans($key, [], $domain, $locale) !== $key;

        return $translated ? $translator->trans($key, $parameters, $domain, $locale) : null;
    }
}

<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Translation\CrudText;
use Stringable;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFilter;

/**
 * `{{ widget.title|crud_trans }}`: a key the bundle or the application may give, translated in the bundle's domain
 * when it has the key, else in "messages" (CrudText). A key the bundle writes itself has its domain:
 * `{{ 'ui.action.save'|trans({}, 'byfareska_crud') }}`; one of a resource is in "messages": `crud.key('title')|trans`.
 */
final readonly class CrudTextExtension
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param array<string, mixed> $parameters
     */
    #[AsTwigFilter('crud_trans')]
    public function trans(
        string|Stringable|TranslatableInterface|null $key,
        array $parameters = [],
        ?string $locale = null,
    ): string {
        if ($key instanceof TranslatableInterface) {
            return $key->trans($this->translator, $locale);
        }
        $key = (string) $key;

        return $key === '' ? '' : CrudText::translate($this->translator, $key, $parameters, $locale);
    }
}

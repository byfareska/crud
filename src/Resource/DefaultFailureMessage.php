<?php

declare(strict_types=1);

namespace Byfareska\Crud\Resource;

use Byfareska\Crud\Translation\CrudText;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What to tell the person an operation was refused for: the translation named by the failure, in the language of
 * the request - in the bundle's domain when it is one of the bundle's ("crud.error.taken"), else in "messages". A
 * failure without one is a programming detail and keeps its own, English, text.
 */
final readonly class DefaultFailureMessage implements FailureMessage
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    public function of(CrudFailure $failure): string
    {
        return $failure->translationKey === null
            ? $failure->getMessage()
            : CrudText::translate($this->translator, $failure->translationKey, $failure->parameters);
    }
}

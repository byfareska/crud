<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Resource;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Driver\Doctrine\DoctrineSource;
use Byfareska\Crud\Resource\CrudToast;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\Loader\ArrayLoader;
use Symfony\Component\Translation\Translator;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The text of a toast: the resource's own when the application has it, else the bundle's - decided by the catalogue,
 * not by the text, which a parameter named like a part of the key changes.
 */
final class CrudToastTest extends TestCase
{
    public function testTheBundlesTextWhenAFieldIsNamedLikeAPartOfTheKey(): void
    {
        $crud = $this->crud('knowledge_file');

        self::assertSame(
            'Saved 7',
            CrudToast::text($this->translator(), $crud, 'updated', ['id' => '7', 'file' => 'a.pdf']),
        );
    }

    public function testTheResourcesOwnText(): void
    {
        $crud = $this->crud('knowledge_file');
        $translator = $this->translator(['crud.knowledge_file.toast.updated' => 'File {file} saved']);

        self::assertSame('File a.pdf saved', CrudToast::text($translator, $crud, 'updated', ['file' => 'a.pdf']));
    }

    public function testTheResourcesOwnTextOfTheLanguageFallenBackTo(): void
    {
        $crud = $this->crud('invoice');
        $translator = $this->translator(['crud.invoice.toast.created' => 'Invoice {number} issued'], 'pl');

        self::assertSame(
            'Invoice FV/1 issued',
            CrudToast::text($translator, $crud, 'created', ['number' => 'FV/1']),
        );
    }

    public function testATranslatorWithoutCatalogues(): void
    {
        $crud = $this->crud('knowledge_file');
        $translator = new class implements TranslatorInterface {
            /** @param array<string, mixed> $parameters */
            public function trans(
                string $id,
                array $parameters = [],
                ?string $domain = null,
                ?string $locale = null,
            ): string {
                return new IdentityTranslator()->trans(
                    ['crud.toast.updated' => 'Saved {id}', 'crud.invoice.toast.updated' => 'Invoice saved'][$id] ?? $id,
                    $parameters,
                );
            }

            public function getLocale(): string
            {
                return 'en';
            }
        };

        self::assertSame('Saved 7', CrudToast::text($translator, $crud, 'updated', ['{id}' => '7', 'file' => 'a']));
        self::assertSame(
            'Invoice saved',
            CrudToast::text($translator, $this->crud('invoice'), 'updated'),
        );
    }

    private function crud(string $name): AsCrud
    {
        return new AsCrud($name, '/' . $name, 'file-earmark', source: new DoctrineSource(stdClass::class));
    }

    /**
     * English texts, ICU messages as the bundle's: its toast, and the application's own; the language of the request
     * falls back to them.
     *
     * @param array<string, string> $own
     */
    private function translator(array $own = [], string $locale = 'en'): Translator
    {
        $translator = new Translator($locale);
        $translator->setFallbackLocales(['en']);
        $translator->addLoader('array', new ArrayLoader());
        $translator->addResource('array', ['crud.toast.updated' => 'Saved {id}'] + $own, 'en', 'messages+intl-icu');

        return $translator;
    }
}

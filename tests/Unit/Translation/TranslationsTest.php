<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Translation;

use Byfareska\Crud\Translation\CrudText;
use MessageFormatter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Yaml\Yaml;

/**
 * Every language of the bundle says what English says - no text missing, none left over - in messages ICU reads, in
 * files of the bundle's own domain (CrudText::DOMAIN).
 */
final class TranslationsTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function languages(): iterable
    {
        foreach (glob(dirname(__DIR__, 3) . '/translations/byfareska_crud+intl-icu.*.yaml') ?: [] as $file) {
            $locale = explode('.', basename($file))[1];
            if ($locale !== 'en') {
                yield $locale => [$locale];
            }
        }
    }

    #[DataProvider('languages')]
    public function testTheTextsOfEnglish(string $locale): void
    {
        $english = array_keys($this->messages('en'));
        $own = array_keys($this->messages($locale));

        self::assertSame([], array_values(array_diff($english, $own)), 'Missing.');
        self::assertSame([], array_values(array_diff($own, $english)), 'Not in English.');
    }

    #[DataProvider('languages')]
    #[RequiresPhpExtension('intl')]
    public function testMessagesOfIcu(string $locale): void
    {
        foreach ($this->messages($locale) as $key => $message) {
            self::assertInstanceOf(
                MessageFormatter::class,
                MessageFormatter::create(str_replace('_', '-', $locale), $message),
                $key,
            );
        }
    }

    public function testEveryFileIsOfTheBundlesDomain(): void
    {
        $files = array_map(basename(...), glob(dirname(__DIR__, 3) . '/translations/*') ?: []);

        self::assertNotSame([], $files);
        foreach ($files as $file) {
            self::assertStringStartsWith(CrudText::DOMAIN . '+intl-icu.', $file);
        }
    }

    /**
     * A key of the bundle written in a template is translated in the bundle's domain - and is one of its texts.
     */
    public function testTheTemplatesTranslateTheBundlesKeysInItsDomain(): void
    {
        $english = $this->messages('en');
        $templates = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
            dirname(__DIR__, 3) . '/templates',
            RecursiveDirectoryIterator::SKIP_DOTS,
        ));
        $checked = 0;
        foreach ($templates as $template) {
            assert($template instanceof SplFileInfo);
            $source = (string) file_get_contents($template->getPathname());
            preg_match_all(
                "/'((?:ui|panel|file|crud)\.[a-z0-9_.]+)'\|trans(\((?:[^()]|\([^()]*\))*\))?/",
                $source,
                $found,
                PREG_SET_ORDER,
            );
            foreach ($found as [$call, $key]) {
                $where = $template->getFilename() . ': ' . $call;
                self::assertArrayHasKey($key, $english, $where);
                self::assertStringEndsWith(", '" . CrudText::DOMAIN . "')", $call, $where);
                ++$checked;
            }
        }

        self::assertGreaterThan(100, $checked);
    }

    /**
     * @return array<string, string> by the whole key: "file.field.upload"
     */
    private function messages(string $locale): array
    {
        $tree = Yaml::parseFile(dirname(__DIR__, 3) . '/translations/byfareska_crud+intl-icu.' . $locale . '.yaml');

        return self::flatten(is_array($tree) ? $tree : []);
    }

    /**
     * @param array<mixed> $tree
     * @return array<string, string>
     */
    private static function flatten(array $tree, string $prefix = ''): array
    {
        $messages = [];
        foreach ($tree as $key => $value) {
            if (is_array($value)) {
                $messages += self::flatten($value, $prefix . $key . '.');
            } elseif (is_scalar($value)) {
                $messages[$prefix . $key] = (string) $value;
            }
        }

        return $messages;
    }
}

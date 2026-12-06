<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Twig;

use Byfareska\Crud\Page\CurrentCrud;
use Byfareska\Crud\Panel\Scopes;
use Byfareska\Crud\Security\Actor;
use Byfareska\Crud\Tests\Unit\Theme\SettableThemeSelector;
use Byfareska\Crud\Theme\Themes;
use Byfareska\Crud\Twig\PanelExtension;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * crud_class(): the classes of a token of the theme in use, and more of the template's; crud_loading(): the
 * data-loading of what is about to change, the theme's class of it and data-crud-loading.
 */
final class PanelClassesTest extends TestCase
{
    public function testTheClassesOfTheThemeInUseThenThoseGiven(): void
    {
        $panel = $this->extension('app');

        self::assertSame('btn btn-accent', $panel->classes('button.primary'));
        self::assertSame('btn btn-sm btn-outline-secondary ms-auto', $panel->classes('button.secondary', 'ms-auto'));
        self::assertSame('ms-auto', $panel->classes('loading', 'ms-auto'));
    }

    public function testATokenNoThemeHasIsAnError(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The panel theme "app" has no classes "buton"; it has "button.primary"');

        $this->extension('app')->classes('buton');
    }

    public function testLoadingAddsTheClassOfTheThemeAndTheAttribute(): void
    {
        $panel = $this->extension('base');

        self::assertSame('addClass(opacity-50) addAttribute(data-crud-loading)', $panel->loading());
        self::assertSame(
            'action(preview)|addClass(opacity-50 blur-sm) action(preview)|addAttribute(data-crud-loading)',
            $panel->loading('action(preview)', 'loading.preview'),
        );
        self::assertSame(
            'delay|model(page)|addClass(opacity-50) delay|model(page)|addAttribute(data-crud-loading) '
            . 'delay|action(bulk)|addClass(opacity-50) delay|action(bulk)|addAttribute(data-crud-loading)',
            $panel->loading(['delay|model(page)', 'delay|action(bulk)']),
        );
    }

    public function testATokenWithoutClassesLoadsWithTheAttributeOnly(): void
    {
        // addClass() of nothing would throw in the browser (classList.add('')).
        self::assertSame(
            'delay|addAttribute(data-crud-loading)',
            $this->extension('app')->loading('delay'),
        );
    }

    private function extension(string $theme): PanelExtension
    {
        $requests = new RequestStack();
        $current = new CurrentCrud($requests);
        $actor = new readonly class implements Actor {
            public function id(): ?string
            {
                return null;
            }

            public function isGranted(string $attribute, mixed $subject = null): bool
            {
                return true;
            }
        };
        $scopes = new Scopes([], 'layout.html.twig', $theme, [], $requests, $actor, $current);
        $themes = new Themes([
            'base' => ['path' => '/base', 'parent' => null, 'classes' => [
                'button.primary' => 'btn btn-sm btn-primary',
                'button.secondary' => 'btn btn-sm btn-outline-secondary',
                'loading' => 'opacity-50',
                'loading.preview' => 'opacity-50 blur-sm',
            ]],
            'app' => ['path' => '/app', 'parent' => 'base', 'classes' => [
                'button.primary' => 'btn btn-accent',
                'loading' => '',
            ]],
        ], new SettableThemeSelector($theme));

        return new PanelExtension('Panel', $scopes, $themes, $current);
    }
}

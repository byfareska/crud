<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Twig;

use Byfareska\Crud\Security\PanelAccount;
use Byfareska\Crud\Twig\PanelExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Symfony\UX\TwigComponent\Twig\ComponentLexer;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\TwigFunction;

/**
 * The user menu of every theme signs out with the CSRF token of the firewall in the body of the POST, not in its
 * address: a double-submit CSRF script (csrf_protection_controller.js) turns only a field into its token. Its picture
 * is the one PanelAccount::avatarUrl() gives, else the initials.
 */
final class UserMenuTemplatesTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function themes(): iterable
    {
        foreach (['daisyui', 'tailwind', 'bootstrap5'] as $theme) {
            yield $theme => [$theme];
        }
    }

    #[DataProvider('themes')]
    public function testTheLogoutPostsItsQueryAsFields(string $theme): void
    {
        $html = $this->render($theme, '/admin/logout?_csrf_token=csrf-token&next=%2Fa%26b');

        self::assertStringContainsString('action="/admin/logout"', $html);
        self::assertStringContainsString('<input type="hidden" name="_csrf_token" value="csrf-token">', $html);
        self::assertStringContainsString('<input type="hidden" name="next" value="/a&amp;b">', $html);
        self::assertStringNotContainsString('?_csrf_token', $html);
    }

    #[DataProvider('themes')]
    public function testNoLogoutWithoutItsAddress(string $theme): void
    {
        self::assertStringNotContainsString('method="post"', $this->render($theme, null));
    }

    #[DataProvider('themes')]
    public function testThePictureOfTheAccount(string $theme): void
    {
        $html = $this->render($theme, null, '/media/_variants/thumbnail/ann.png');

        self::assertStringContainsString('<Ui:Avatar name="Ann" src="/media/_variants/thumbnail/ann.png">', $html);
    }

    #[DataProvider('themes')]
    public function testTheInitialsWithoutAPicture(string $theme): void
    {
        self::assertStringContainsString('<Ui:Avatar name="Ann" src="">', $this->render($theme, null));
    }

    private function render(string $theme, ?string $logoutUrl, ?string $avatarUrl = null): string
    {
        $templates = dirname(__DIR__, 3) . '/templates/' . $theme;
        $twig = new Environment(new FilesystemLoader([$templates]), ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension(new IdentityTranslator()));
        $account = new readonly class ($logoutUrl, $avatarUrl) implements PanelAccount {
            public function __construct(private ?string $logoutUrl, private ?string $avatarUrl)
            {
            }

            public function user(): object
            {
                return new class {
                };
            }

            public function avatarUrl(): ?string
            {
                return $this->avatarUrl;
            }

            public function name(): string
            {
                return 'Ann';
            }

            public function identifier(): string
            {
                return 'ann@example.com';
            }

            public function logoutUrl(): ?string
            {
                return $this->logoutUrl;
            }

            public function impersonationExitUrl(): ?string
            {
                return null;
            }
        };
        $twig->addFunction(new TwigFunction('panel_account', static fn (): PanelAccount => $account));
        $twig->addFunction(new TwigFunction('crud_form_target', PanelExtension::formTarget(...)));
        // <twig:Ui:Avatar ...>: the component and what it is given.
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFunction(new TwigFunction(
            'component',
            static fn (string $name, array $props = []): string => sprintf(
                '<%s name="%s" src="%s">',
                $name,
                htmlspecialchars(is_string($props['name'] ?? null) ? $props['name'] : ''),
                htmlspecialchars(is_string($props['src'] ?? null) ? $props['src'] : ''),
            ),
            ['is_safe' => ['html']],
        ));
        $twig->addFunction(new TwigFunction(
            'crud_icon',
            static fn (string $name): string => '<i class="bi bi-' . $name . '"></i>',
            ['is_safe' => ['html']],
        ));

        return $twig->render(
            'components/Panel/UserMenu.html.twig',
            ['attributes' => new ComponentAttributes([], new EscaperRuntime())],
        );
    }
}

<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Dashboard;

use Byfareska\Crud\Attribute\AsDashboardWidget;
use Byfareska\Crud\Component\Widget\ClockWidget;
use Byfareska\Crud\Dashboard\DashboardWidget;
use Byfareska\Crud\Dashboard\TimezoneChoices;
use Byfareska\Crud\Dashboard\WidgetSetting;
use Byfareska\Crud\Twig\CrudTextExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\UX\TwigComponent\ComponentAttributes;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Runtime\EscaperRuntime;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * The dialog of the settings of a widget in every theme: the zone of the clock, one of hundreds, is a field to search
 * in (symfony/ux-autocomplete); a short choice is a plain list.
 */
final class WidgetSettingsTemplatesTest extends TestCase
{
    private const string AUTOCOMPLETE = 'data-controller="symfony--ux-autocomplete--autocomplete"';

    /** @return iterable<string, array{string}> */
    public static function themes(): iterable
    {
        foreach (['daisyui', 'tailwind', 'bootstrap5'] as $theme) {
            yield $theme => [$theme];
        }
    }

    public function testTheZoneOfTheClockIsSearchable(): void
    {
        $settings = $this->clock()->settings;

        self::assertTrue($this->setting($settings, 'zone')->searchable);
        self::assertFalse($this->setting($settings, 'style')->searchable);
    }

    #[DataProvider('themes')]
    public function testTheZoneOfTheClockIsAFieldToSearchIn(string $theme): void
    {
        $clock = $this->clock();
        $zones = new TimezoneChoices(new IdentityTranslator())->choices();
        $settings = array_map(
            static fn (WidgetSetting $setting): WidgetSetting => $setting->choicesFrom === TimezoneChoices::NAME
                ? $setting->withChoices($zones)
                : $setting,
            $clock->settings,
        );

        $html = $this->render($theme, $clock->withSettings($settings), ['zone' => 'Europe/Warsaw']);

        self::assertSame(1, substr_count($html, self::AUTOCOMPLETE), 'The zone, not the style.');
        self::assertMatchesRegularExpression(
            '~<select[^>]*id="widget-setting-zone-p1"[^>]*' . preg_quote(self::AUTOCOMPLETE, '~') . '~',
            $html,
        );
        self::assertStringContainsString('<option value="Europe/Warsaw" selected>', $html);
        self::assertStringContainsString('id="widget-setting-style"', $html);
    }

    private function clock(): DashboardWidget
    {
        $attribute = new ReflectionClass(ClockWidget::class)->getAttributes(AsDashboardWidget::class)[0]->newInstance();

        return $attribute->widget('Panel:ClockWidget');
    }

    /**
     * @param list<WidgetSetting> $settings
     */
    private function setting(array $settings, string $name): WidgetSetting
    {
        foreach ($settings as $setting) {
            if ($setting->name === $name) {
                return $setting;
            }
        }

        self::fail(sprintf('No setting "%s".', $name));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function render(string $theme, DashboardWidget $widget, array $values): string
    {
        $templates = dirname(__DIR__, 3) . '/templates/' . $theme;
        $twig = new Environment(new FilesystemLoader([$templates]), ['strict_variables' => true]);
        $twig->addExtension(new TranslationExtension(new IdentityTranslator()));
        $twig->addFilter(new TwigFilter('crud_trans', new CrudTextExtension(new IdentityTranslator())->trans(...)));
        $twig->addFunction(new TwigFunction(
            'crud_icon',
            static fn (string $name): string => '<i class="bi bi-' . $name . '"></i>',
            ['is_safe' => ['html']],
        ));
        $component = new readonly class ($widget, $values) {
            /**
             * @param array<string, mixed> $values
             */
            public function __construct(
                public DashboardWidget $widget,
                public array $values,
                public string $placement = 'p1',
                /** @var array<string, string> */
                public array $refused = [],
            ) {
            }
        };

        return $twig->render('components/Panel/WidgetSettings.html.twig', [
            'this' => $component,
            'attributes' => new ComponentAttributes([], new EscaperRuntime()),
        ]);
    }
}

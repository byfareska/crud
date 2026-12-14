<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Byfareska\Crud\Page\CurrentCrud;
use Byfareska\Crud\Panel\Scope;
use Byfareska\Crud\Panel\Scopes;
use Byfareska\Crud\Security\NoPanelAccount;
use Byfareska\Crud\Security\PanelAccount;
use Byfareska\Crud\Theme\Themes;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;

/**
 * What the templates of the panel know of it: its name (panel_name), the panel of the page (panel_scope()) and its
 * Vite entries (panel_entries()), the resource and record the page is of (crud_context(): a CrudContext or null), the
 * theme in use (crud_theme()) and its classes (crud_class(), crud_loading()), the panels whose width is dragged
 * (crud_resizable()), crud_attrs() for attributes given as an array, crud_form_target() for a form POSTing to an
 * address with a query, and whether a component is a live one (is crud_live_component).
 */
final class PanelExtension extends AbstractExtension implements GlobalsInterface
{
    /** The languages written from the right to the left, by their code. */
    private const array RIGHT_TO_LEFT = ['ar', 'arc', 'ckb', 'dv', 'fa', 'he', 'ku', 'ps', 'sd', 'ug', 'ur', 'yi'];

    /** What crud_loading() puts on what is about to change while a request is under way, whatever the theme. */
    public const string LOADING_ATTRIBUTE = 'data-crud-loading';

    /**
     * What the name of a panel whose width is dragged is (byfareska_crud.resizable): it is a part of the custom
     * property the width is written to (--crud-width-<name>) and the key it is remembered under.
     */
    public const string RESIZABLE_NAME = '/^[a-z][a-z0-9_-]*$/';

    /** The icon template of the theme in use: Bootstrap Icons by name. */
    public const string DEFAULT_ICON_TEMPLATE = '@CrudTheme/crud/icon.html.twig';

    public function __construct(
        #[Autowire(param: 'byfareska_crud.name')]
        private readonly string $name,
        private readonly Scopes $scopes,
        private readonly Themes $themes,
        private readonly CurrentCrud $currentCrud,
        private readonly PanelAccount $account = new NoPanelAccount(),
        #[Autowire(param: 'byfareska_crud.files.enabled')]
        private readonly bool $files = false,
        #[Autowire(param: 'byfareska_crud.icon_template')]
        private readonly string $iconTemplate = self::DEFAULT_ICON_TEMPLATE,
        /** @var list<string> */
        #[Autowire(param: 'byfareska_crud.resizable')]
        private readonly array $resizable = [],
    ) {
    }

    /**
     * @return array{panel_name: string, crud_files_enabled: bool}
     */
    public function getGlobals(): array
    {
        // Whether byfareska_crud.files is enabled: the layout has the window of the library then.
        return ['panel_name' => $this->name, 'crud_files_enabled' => $this->files];
    }

    public function getFilters(): array
    {
        return [
            // A moment as the clock of the panel shows it, for a translation that formats it (WallClockRuntime).
            new TwigFilter('crud_wall_clock', [WallClockRuntime::class, 'of']),
        ];
    }

    public function getTests(): array
    {
        return [
            // A live component is given a "key" where several are rendered from one line (LiveComponentRuntime).
            new TwigTest('crud_live_component', [LiveComponentRuntime::class, 'isLive']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('panel_scope', $this->scopes->current(...)),
            // The direction of the text of a language: "rtl" for Arabic, Persian, Urdu, Hebrew...
            new TwigFunction('panel_dir', self::directionOf(...)),
            // The name the pages of the panel go by: its "brand", else byfareska_crud.name.
            new TwigFunction('panel_brand', fn (): string => $this->scopes->current()->brand ?? $this->name),
            // A function, not a global: the panel and the theme are known only once the request is.
            new TwigFunction('panel_entries', $this->entries(...)),
            new TwigFunction('crud_context', $this->currentCrud->get(...)),
            // The name of the theme in use: "daisyui", "bootstrap5", "tailwind" or one of the application's.
            new TwigFunction('crud_theme', $this->themes->current(...)),
            // The classes of a token of the theme in use ("button.primary"), and more of the template's own.
            new TwigFunction('crud_class', $this->classes(...)),
            // The data-loading of what is about to change: the theme's class of it and data-crud-loading.
            new TwigFunction('crud_loading', $this->loading(...)),
            // The panels whose width is dragged by their edge (byfareska_crud.resizable): "sidebar", "preview"...
            new TwigFunction('crud_resizable', fn (): array => $this->resizable),
            new TwigFunction('crud_attrs', $this->attributes(...), ['is_safe' => ['html']]),
            // The one signed in, as the menu shows them (PanelAccount) - also without Symfony Security.
            new TwigFunction('panel_account', fn (): PanelAccount => $this->account),
            // A form POSTing to an address: its action without the query, and the fields of the query (the logout).
            new TwigFunction('crud_form_target', self::formTarget(...)),
            // An icon, as the theme draws it: @CrudTheme/crud/icon.html.twig (Bootstrap Icons by default).
            new TwigFunction('crud_icon', $this->icon(...), ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * The Vite entries of the page: those of its panel, "{theme}" being the theme it is drawn with.
     *
     * @return list<string>
     */
    public function entries(): array
    {
        $theme = $this->themes->current();
        $entries = array_map(
            static fn (string $entry): string => str_replace(Scope::THEME, $theme, $entry),
            $this->scopes->current()->entries,
        );

        return array_values(array_unique($entries));
    }

    /**
     * The classes of a token of the theme in use (byfareska_crud.themes.<name>.classes over those of its parents, the
     * bundle's in templates/<theme>/classes.php), then those given: crud_class('button.secondary', 'ms-auto').
     *
     * @throws InvalidArgumentException when neither the theme nor its parents have the token
     */
    public function classes(string $token, ?string $more = null): string
    {
        $classes = $this->themes->classes();
        if (!array_key_exists($token, $classes)) {
            throw new InvalidArgumentException(sprintf(
                'The panel theme "%s" has no classes "%s"; it has "%s".',
                $this->themes->current(),
                $token,
                implode('", "', array_keys($classes)),
            ));
        }

        return trim($classes[$token] . ' ' . $more);
    }

    /**
     * A data-loading of LiveComponent: while a request is under way, the element gets the classes of the token (none
     * when the theme has none) and the attribute data-crud-loading, which a stylesheet styles whatever the theme.
     * Each of "when" is what it waits for, modifiers of a directive ("delay|action(save)"); none = any request.
     *
     * @param string|list<string> $when
     */
    public function loading(string|array $when = [], string $token = 'loading'): string
    {
        $classes = $this->classes($token);
        $directives = [];
        foreach ((array) $when ?: [''] as $modifiers) {
            $prefix = $modifiers === '' ? '' : $modifiers . '|';
            if ($classes !== '') {
                $directives[] = $prefix . 'addClass(' . $classes . ')';
            }
            $directives[] = $prefix . 'addAttribute(' . self::LOADING_ATTRIBUTE . ')';
        }

        return implode(' ', $directives);
    }

    /**
     * "rtl" for a language written from the right (by its code, "ar" or "fa_IR"), else "ltr".
     */
    public static function directionOf(string $locale): string
    {
        $language = strtolower(strtok($locale, '_-') ?: $locale);

        return in_array($language, self::RIGHT_TO_LEFT, true) ? 'rtl' : 'ltr';
    }

    /**
     * A form POSTing to an address with a query (the logout of a firewall, "/logout?_csrf_token=..."): its action is
     * the address without the query, every parameter of the query a hidden field of its own - a CSRF token is so sent
     * in the body, where a double-submit script (csrf_protection_controller.js) finds it and the firewall reads it,
     * whatever its "csrf_parameter". The names stay as written ("a[b]"), so PHP reads the fields as it read the query.
     *
     * @return array{action: string, fields: list<array{name: string, value: string}>}
     */
    public static function formTarget(string $url): array
    {
        $fragment = '';
        $hash = strpos($url, '#');
        if ($hash !== false) {
            $fragment = substr($url, $hash);
            $url = substr($url, 0, $hash);
        }

        [$action, $query] = array_pad(explode('?', $url, 2), 2, '');
        $fields = [];
        foreach (explode('&', $query) as $parameter) {
            [$name, $value] = array_pad(explode('=', $parameter, 2), 2, '');
            $name = urldecode($name);
            if ($name !== '') {
                $fields[] = ['name' => $name, 'value' => urldecode($value)];
            }
        }

        return ['action' => $action . $fragment, 'fields' => $fields];
    }

    /**
     * An icon, drawn by the template of the theme: a theme of another set of icons (an SVG sprite, Material) changes
     * that one file.
     *
     * @param string $name the name of the icon, as the bundle names them (Bootstrap Icons: "plus-lg", "trash")
     * @param string $class more classes (a margin, a size)
     * @param array<string, string|int|bool|null> $attributes more attributes (a style)
     */
    public function icon(Environment $twig, string $name, string $class = '', array $attributes = []): string
    {
        // Inline, as the tag it stands for: no white space of the template around it.
        return trim($twig->render(
            $this->iconTemplate,
            ['name' => $name, 'class' => $class, 'attributes' => $attributes],
        ));
    }

    /**
     * HTML attributes from an array, escaped: true = the attribute alone, false and null = left out.
     *
     * A name that is no name of an attribute - with white space, a quote, "=", "/" or ">" in it, which would end it
     * and start another one (`'x onmouseover' => 'alert(1)'`) - is left out too: the names of the attributes of a
     * row (RecordRow) or of a button may be made of data of the record, and escaping does not keep those in place.
     *
     * @param array<string, string|int|bool|null> $attributes
     */
    public function attributes(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false || !$this->isAttributeName((string) $name)) {
                continue;
            }
            $name = htmlspecialchars((string) $name, ENT_QUOTES | ENT_SUBSTITUTE);
            $html .= $value === true ? ' ' . $name : sprintf(
                ' %s="%s"',
                $name,
                htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE),
            );
        }

        return $html;
    }

    /**
     * Whether a text is a name of an attribute as HTML reads one: no control character, white space, quote, "<",
     * ">", "/" or "=" (data-*, aria-*, Alpine's "x-on:click" and "@click" are).
     */
    private function isAttributeName(string $name): bool
    {
        return preg_match('~^[^\s"\'<>/=\x00-\x1F\x7F]+$~u', $name) === 1;
    }
}

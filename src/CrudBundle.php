<?php

declare(strict_types=1);

namespace Byfareska\Crud;

use Byfareska\Crud\DependencyInjection\CrudTranslationsPass;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Byfareska\Crud\Twig\PanelExtension;
use Byfareska\Crud\Action\BulkActionHandler;
use Byfareska\Crud\Action\RecordActionHandler;
use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Attribute\AsCrudDetailsSection;
use Byfareska\Crud\Attribute\AsCrudFormSection;
use Byfareska\Crud\Attribute\AsCrudPage;
use Byfareska\Crud\Attribute\AsDashboardWidget;
use Byfareska\Crud\Attribute\AsTopbarWidget;
use Byfareska\Crud\Autocomplete\AutocompleteRelationFilterField;
use Byfareska\Crud\Autocomplete\AutocompletedFormFields;
use Byfareska\Crud\Autocomplete\RelationAutocompleter;
use Byfareska\Crud\Autocomplete\RelationChoiceLabels;
use Byfareska\Crud\Chart\DayBucket;
use Byfareska\Crud\Chart\NamedDayBucket;
use Byfareska\Crud\Chart\Sql\DoctrineDayBucket;
use Byfareska\Crud\Chart\Sql\PlatformDayBucket;
use Byfareska\Crud\CommandPalette\BalancedPaletteRanker;
use Byfareska\Crud\CommandPalette\PaletteRanker;
use Byfareska\Crud\CommandPalette\PaletteSearch;
use Byfareska\Crud\CommandPalette\TextPaletteSearch;
use Byfareska\Crud\Dashboard\DashboardKey;
use Byfareska\Crud\Dashboard\DashboardLayouts;
use Byfareska\Crud\Dashboard\DashboardPolicy;
use Byfareska\Crud\Dashboard\AttributeDashboardWidgets;
use Byfareska\Crud\Dashboard\DashboardWidgets;
use Byfareska\Crud\Dashboard\ParametersDashboardKey;
use Byfareska\Crud\Dashboard\RoleDashboardPolicy;
use Byfareska\Crud\Dashboard\Storage\CacheDashboardLayouts;
use Byfareska\Crud\Dashboard\Storage\DoctrineDashboardLayouts;
use Byfareska\Crud\DependencyInjection\CollectCrudDeclarationsPass;
use Byfareska\Crud\DependencyInjection\CrudDefaultTextsPass;
use Byfareska\Crud\DependencyInjection\ImportMapPanelPass;
use Byfareska\Crud\DependencyInjection\CollectWidgetsPass;
use Byfareska\Crud\DependencyInjection\ScopeNamesPass;
use Byfareska\Crud\DependencyInjection\ComponentCollisionPass;
use Byfareska\Crud\DependencyInjection\PanelLiveUrlsPass;
use Byfareska\Crud\Driver\Doctrine\ChoiceRelationFilterField;
use Byfareska\Crud\Driver\Doctrine\ConstructorEntityFactory;
use Byfareska\Crud\Driver\Doctrine\DefaultDoctrineExceptionMapper;
use Byfareska\Crud\Driver\Doctrine\DoctrineDriver;
use Byfareska\Crud\Driver\Doctrine\DoctrineEntityFactory;
use Byfareska\Crud\Driver\Doctrine\DoctrineEntityNormalizer;
use Byfareska\Crud\Driver\Doctrine\DoctrineRecordLabels;
use Byfareska\Crud\Driver\Doctrine\DoctrineFieldNames;
use Byfareska\Crud\Driver\Doctrine\ChoiceRelationFormField;
use Byfareska\Crud\Driver\Doctrine\RelationFormField;
use Byfareska\Crud\Autocomplete\AutocompleteRelationFormField;
use Byfareska\Crud\Driver\Doctrine\DoctrineExceptionMapper;
use Byfareska\Crud\Driver\Doctrine\DoctrineFilterGuesser;
use Byfareska\Crud\Driver\Doctrine\DoctrineFilterHandler;
use Byfareska\Crud\Driver\Doctrine\DoctrineListExtension;
use Byfareska\Crud\Driver\Doctrine\DoctrinePersister;
use Byfareska\Crud\Driver\Doctrine\DefaultDoctrineIdCodec;
use Byfareska\Crud\UseCase\AttributeUseCaseResolver;
use Byfareska\Crud\UseCase\UseCaseResolver;
use Byfareska\Crud\Driver\Doctrine\DoctrineIdCodec;
use Byfareska\Crud\Driver\Doctrine\DoctrineTextMatch;
use Byfareska\Crud\Driver\Doctrine\LowerTextMatch;
use Byfareska\Crud\Driver\Doctrine\DoctrineRecordTransaction;
use Byfareska\Crud\Driver\Doctrine\DoctrineRelations;
use Byfareska\Crud\Driver\Doctrine\DoctrineScope;
use Byfareska\Crud\Driver\Doctrine\DoctrineScopes;
use Byfareska\Crud\Driver\Doctrine\DoctrineSearch;
use Byfareska\Crud\Driver\Doctrine\DoctrineSearches;
use Byfareska\Crud\Driver\Doctrine\DoctrineSortHandler;
use Byfareska\Crud\Driver\Doctrine\FieldFilterHandler;
use Byfareska\Crud\Driver\Doctrine\FieldSortHandler;
use Byfareska\Crud\Driver\Doctrine\FlushingPersister;
use Byfareska\Crud\Driver\Doctrine\MappingFilterGuesser;
use Byfareska\Crud\Driver\Doctrine\RelationFilterField;
use Byfareska\Crud\Driver\Doctrine\WordsSearch;
use Byfareska\Crud\Driver\Dto\ConstructorDtoFactory;
use Byfareska\Crud\Driver\Dto\DtoFactory;
use Byfareska\Crud\Controller\FilesController;
use Byfareska\Crud\Files\BrowserFiles;
use Byfareska\Crud\Files\Command\ClearImageVariantsCommand;
use Byfareska\Crud\Files\Command\GenerateImageVariantsCommand;
use Byfareska\Crud\Files\Command\PruneFilesCommand;
use Byfareska\Crud\Files\Image\ImageResizer;
use Byfareska\Crud\Files\Image\ImageVariant;
use Byfareska\Crud\Files\Image\ImageVariants;
use Byfareska\Crud\Files\Image\ImageVariantsListener;
use Byfareska\Crud\Files\Image\VariantFit;
use Byfareska\Crud\Files\Image\VariantStrategy;
use Byfareska\Crud\Files\Intervention\InterventionImageResizer;
use Byfareska\Crud\Files\ConstructorFileRecordFactory;
use Byfareska\Crud\Files\Doctrine\DoctrineFileLibrary;
use Byfareska\Crud\Files\Doctrine\DoctrineFileRecordMapper;
use Byfareska\Crud\Files\Doctrine\DoctrineFileUsages;
use Byfareska\Crud\Files\Doctrine\Record\CrudFileRecord;
use Byfareska\Crud\Files\Doctrine\RecordFields;
use Byfareska\Crud\Files\FileRecordFactory;
use Byfareska\Crud\Files\FileRecordMapper;
use Byfareska\Crud\Files\FileRecordMappers;
use Byfareska\Crud\Files\FileRemover;
use Byfareska\Crud\Files\FileUsageListener;
use Byfareska\Crud\Files\FileUsages;
use Byfareska\Crud\Files\NoFileUsages;
use Byfareska\Crud\Files\SubmittedFiles;
use Byfareska\Crud\Event\FileUploaded;
use Byfareska\Crud\Event\RecordDeleted;
use Byfareska\Crud\Event\RecordSaved;
use Byfareska\Crud\Files\FileDownload;
use Byfareska\Crud\Files\Command\ReindexFilesCommand;
use Byfareska\Crud\Files\Form\CrudFileType;
use Byfareska\Crud\Files\Form\FileTypeGuesser;
use Byfareska\Crud\Files\FileValueNormalizer;
use Byfareska\Crud\Files\Twig\FilesExtension;
use Byfareska\Crud\Files\Component\FileLibrary;
use Byfareska\Crud\Files\FileLibraries;
use Byfareska\Crud\Files\FileReference;
use Byfareska\Crud\Files\FileReferenceSigner;
use Byfareska\Crud\Files\FileStorage;
use Byfareska\Crud\Files\FileStorages;
use Byfareska\Crud\Files\FileUploader;
use Byfareska\Crud\Files\FileUrls;
use Byfareska\Crud\Files\Flysystem\FlysystemFileStorage;
use Byfareska\Crud\Files\NoFileLibrary;
use Byfareska\Crud\Files\PathGenerator;
use Byfareska\Crud\Files\RichTextFiles;
use Byfareska\Crud\Files\ShardedPathGenerator;
use Byfareska\Crud\Files\StorageFileLibrary;
use Byfareska\Crud\Files\StorageFileUrls;
use Byfareska\Crud\Files\ConfiguredSignedScopeResolver;
use Byfareska\Crud\Files\SignedScopeResolver;
use Byfareska\Crud\Files\OffloadHeader;
use Byfareska\Crud\Files\UrlMode;
use Intervention\Image\ImageManager;
use League\Flysystem\FilesystemOperator;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\Mime\MimeTypes;
use Byfareska\Crud\Page\CrudPages;
use Byfareska\Crud\Page\DefaultCrudPages;
use Byfareska\Crud\Resource\AfterSave;
use Byfareska\Crud\Resource\CrudAccess;
use Byfareska\Crud\Resource\CrudRecords;
use Byfareska\Crud\Resource\CrudReturn;
use Byfareska\Crud\Resource\CrudSaveButton;
use Byfareska\Crud\Resource\DefaultCrudAccess;
use Byfareska\Crud\Resource\DefaultCrudRecords;
use Byfareska\Crud\Resource\DefaultCrudReturn;
use Byfareska\Crud\Resource\DefaultFailureMessage;
use Byfareska\Crud\Resource\DefaultIdMapper;
use Byfareska\Crud\Resource\DefaultPageSizes;
use Byfareska\Crud\Resource\DefaultRecordDeletion;
use Byfareska\Crud\Resource\FailureMessage;
use Byfareska\Crud\Resource\IdMapper;
use Byfareska\Crud\Resource\NoRecordTransaction;
use Byfareska\Crud\Resource\PageSizes;
use Byfareska\Crud\Resource\RecordDeletion;
use Byfareska\Crud\Resource\RecordGuard;
use Byfareska\Crud\Resource\RecordRow;
use Byfareska\Crud\Resource\RecordTransaction;
use Byfareska\Crud\Security\Actor;
use Byfareska\Crud\Security\DefaultUserIdMapper;
use Byfareska\Crud\Security\NoPanelAccount;
use Byfareska\Crud\Security\PanelAccount;
use Byfareska\Crud\Security\SecurityActor;
use Byfareska\Crud\Security\SecurityPanelAccount;
use Byfareska\Crud\Security\UserIdMapper;
use Byfareska\Crud\Theme\ScopeThemeSelector;
use Byfareska\Crud\Theme\ThemeSelector;
use Byfareska\Crud\Theme\Themes;
use Byfareska\Crud\UseCase\Command;
use Byfareska\Crud\UseCase\Query;
use Byfareska\Crud\UseCase\UseCaseExecutor;
use Byfareska\Crud\Value\ValueFormatter;
use Byfareska\Crud\Value\ValueNormalizer;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ServicesConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\UX\Autocomplete\OptionsAwareAutocompleterInterface;
use Byfareska\Crud\Routing\PanelFrameOptions;
use Byfareska\Crud\Routing\PanelLiveUrls;
use Symfony\Component\DependencyInjection\Reference;
use Byfareska\Crud\Chart\ChartTimezone;
use Byfareska\Crud\Chart\ConfiguredChartTimezone;
use Byfareska\Crud\Routing\ConfiguredRecordScopeResolver;
use Byfareska\Crud\Routing\RecordScopeResolver;
use Byfareska\Crud\Translation\ShiftedWallClock;
use Byfareska\Crud\Translation\WallClock;
use Byfareska\Crud\Translation\ZoneAwareWallClock;
use Byfareska\Crud\Panel\ScopeExtension;
use Byfareska\Crud\Panel\KeyShortcut;
use Byfareska\Crud\Autocomplete\RelationChoiceLabel;
use Byfareska\Crud\Driver\CrudDriver;
use Byfareska\Crud\Translation\ResourceFieldNames;
use Byfareska\Crud\Driver\Doctrine\DoctrineCount;
use Byfareska\Crud\Driver\Doctrine\DoctrineItems;
use Byfareska\Crud\Layout\LayoutCondition;
use Byfareska\Crud\Chart\ChartExtension;
use Byfareska\Crud\Navigation\NavigationSource;
use Byfareska\Crud\Navigation\NavigationExtension;
use Byfareska\Crud\Navigation\TopbarWidgetSource;
use Byfareska\Crud\Dashboard\WidgetChoices;
use Byfareska\Crud\Dashboard\DashboardWidgetSource;
use Byfareska\Crud\Dashboard\WidgetSettingValidator;
use Byfareska\Crud\Dashboard\DashboardWidgetExtension;
use Byfareska\Crud\Dashboard\DashboardWidgetFilter;
use Byfareska\Crud\Action\RecordActionRunner;
use Byfareska\Crud\CommandPalette\CommandPaletteRecordSource;
use Byfareska\Crud\CommandPalette\CommandPaletteSource;
use Byfareska\Crud\Resource\RecordActionGuard;
use Byfareska\Crud\Resource\CrudFormFiller;
use Byfareska\Crud\Resource\CrudFormExtension;
use Byfareska\Crud\Resource\CrudDefinitionExtension;
use Byfareska\Crud\Resource\OwnRecordResolver;
use Byfareska\Crud\Resource\CrudAdditionsProvider;
use Byfareska\Crud\Resource\CrudResourceProvider;
use Byfareska\Crud\UseCase\UseCaseErrorMapper;
use Byfareska\Crud\Resource\ListDefaults;
use Byfareska\Crud\UseCase\UseCaseMiddleware;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service_locator;

/**
 * Panels of CRUD pages, dashboards and a command palette, declared with #[AsCrud] and drawn with Twig and live
 * components. See README.md.
 */
final class CrudBundle extends AbstractBundle
{
    protected string $extensionAlias = 'byfareska_crud';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('name')
                    ->info('The name of the panel: the brand of the menu, the title of the pages.')
                    ->defaultValue('Panel')
                ->end()
                ->scalarNode('theme')
                    ->info(
                        'The theme of the panels that name none: "daisyui", "bootstrap5", "tailwind" or one of '
                        . '"themes". An env var will do: it is read when a page is drawn.',
                    )
                    ->defaultValue(Themes::DAISYUI)
                ->end()
                ->arrayNode('themes')
                    ->info(
                        'The application\'s own themes, by name: a directory of templates with only what differs from '
                        . 'its parent.',
                    )
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('path')->isRequired()->cannotBeEmpty()->end()
                            ->scalarNode('parent')
                                ->info('The theme it falls back to.')
                                ->defaultValue(Themes::BOOTSTRAP5)
                            ->end()
                            ->arrayNode('classes')
                                ->info(
                                    'Classes by token (crud_class()), over those of its parent: "button.primary", '
                                    . '"card", "loading"... A token of its own for its own templates too.',
                                )
                                ->normalizeKeys(false)
                                ->useAttributeAsKey('token')
                                ->scalarPrototype()->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('color_themes')
                    ->info(
                        'The colour themes the picker of the "daisyui" theme offers (data-theme on <html>), in order; '
                        . 'the stylesheet of the application builds them (@plugin "daisyui" { themes: ... }).',
                    )
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue(Themes::DAISYUI_COLOR_THEMES)
                ->end()
                ->arrayNode('dark_color_themes')
                    ->info('Which of "color_themes" are dark: the charts and the native controls follow them.')
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue(Themes::DAISYUI_DARK_COLOR_THEMES)
                ->end()
                ->enumNode('assets')
                    ->info(
                        'What builds the assets the panel loads (@CrudTheme/panel/_assets.html.twig): "auto" (the '
                        . 'prebuilt ones of the bundle while "entries" is not set, else the tool that is installed), '
                        . '"builtin" (the prebuilt stylesheet and script of the bundle, bundles/crud/panel), '
                        . '"reprise" (Vite through Symfony Reprise), "encore" (Webpack Encore), "importmap" '
                        . '(AssetMapper) or "none" (the layout loads them itself).',
                    )
                    ->values(['auto', 'builtin', 'reprise', 'encore', 'importmap', 'none'])
                    ->defaultValue('auto')
                ->end()
                ->enumNode('frame_options')
                    ->info(
                        'The X-Frame-Options of the answers of the panels: "SAMEORIGIN" (only pages of the same '
                        . 'origin may show them in a frame), "DENY" (none may) or false (not sent). A response that '
                        . 'has one already, or a Content-Security-Policy with frame-ancestors, keeps its own.',
                    )
                    ->values([PanelFrameOptions::SAMEORIGIN, 'DENY', false])
                    ->defaultValue(PanelFrameOptions::SAMEORIGIN)
                ->end()
                ->arrayNode('entries')
                    ->info(
                        'The entries every page of the panels loads, in order '
                        . '(@CrudTheme/panel/_assets.html.twig). "{theme}" stands for the theme the page is drawn '
                        . 'with: "panel_{theme}" is the entry built for each theme.',
                    )
                    ->scalarPrototype()->cannotBeEmpty()->end()
                    ->defaultValue(['app'])
                ->end()
                ->scalarNode('layout')
                    ->info(
                        'The template the pages extend (blocks "page_title" and "content"), '
                        . 'for a scope that names none.',
                    )
                    ->defaultValue('@CrudTheme/panel/layout.html.twig')
                ->end()
                ->scalarNode('icon_template')
                    ->info(
                        'The Twig template every icon of the panel is drawn with (crud_icon()), given "name", "class" '
                        . 'and "attributes": another set of icons (Font Awesome, an SVG sprite, ux-icons, images of '
                        . 'AssetMapper), names mapped to it. Default: the icon template of the theme, Bootstrap Icons.',
                    )
                    ->defaultValue(PanelExtension::DEFAULT_ICON_TEMPLATE)
                    ->cannotBeEmpty()
                ->end()
                ->arrayNode('paths')
                    ->info(
                        'The words of the addresses of the pages of a resource, after its path: "new" (/products/new), '
                        . '"edit" (/products/7/edit), "page" (/products/page/3) - in the language of the panel.',
                    )
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('new')->defaultValue('new')->cannotBeEmpty()->end()
                        ->scalarNode('edit')->defaultValue('edit')->cannotBeEmpty()->end()
                        ->scalarNode('page')->defaultValue('page')->cannotBeEmpty()->end()
                    ->end()
                ->end()
                ->booleanNode('preview')
                    ->info(
                        'Whether a click on a row of a list opens the record in the preview drawer, for a resource '
                        . 'that does not say (AsCrud::$preview).',
                    )
                    ->defaultTrue()
                ->end()
                ->arrayNode('resizable')
                    ->info(
                        'The panels whose width is dragged by their edge (or set with the arrow keys on it), '
                        . 'remembered in the browser: "sidebar" (the menu), "preview" (the preview drawer of a list) '
                        . 'and names of your own (Ui:ResizeHandle, the "resize" of Ui:Offcanvas), whose remembered '
                        . 'width is then put back before the first paint. None by default.',
                    )
                    ->scalarPrototype()
                        ->validate()
                            ->ifTrue(static fn (mixed $name): bool => !is_string($name)
                                || preg_match(PanelExtension::RESIZABLE_NAME, $name) !== 1)
                            ->thenInvalid('%s is not the name of a panel ("sidebar", "preview", "my_list").')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('per_page')
                    ->info(
                        'How many records a page of a list can have, to choose from below it, for a resource that '
                        . 'does not say (AsCrud::$perPage); one alone = no choice.',
                    )
                    ->integerPrototype()->min(1)->end()
                    ->requiresAtLeastOneElement()
                    ->defaultValue([15, 30, 50, 100])
                ->end()
                ->integerNode('default_per_page')
                    ->info(
                        'Which of them a list shows at first, for a resource that does not say '
                        . '(AsCrud::$defaultPerPage); null or one a resource does not offer = the first.',
                    )
                    ->min(1)
                    ->defaultNull()
                ->end()
                ->arrayNode('form')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('save')
                            ->info(
                                'Where "save" of the add and edit forms leads, for a resource that does not say '
                                . '(AsCrud::$save): edit (the edit form of the record, of a new one too), return '
                                . '(the list), show (its details), new (the add form again), or the name of a '
                                . 'CrudSaveButton.',
                            )
                            ->defaultValue(AfterSave::Edit->value)
                            ->cannotBeEmpty()
                            ->validate()
                                ->ifTrue(static fn (mixed $save): bool => !is_string($save)
                                    || preg_match(CrudSaveButton::NAME, $save) !== 1)
                                ->thenInvalid('%s is not a case of AfterSave nor the name of a CrudSaveButton.')
                            ->end()
                        ->end()
                        ->arrayNode('save_buttons')
                            ->info(
                                'The buttons of the forms besides "save", for a resource that does not say '
                                . '(AsCrud::$afterSave): return ("save and back to the list"), new ("save and add '
                                . 'another"), edit ("save and keep editing"), show ("save and view").',
                            )
                            ->enumPrototype()
                                ->values(array_column(AfterSave::cases(), 'value'))
                            ->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('files')
                    ->info(
                        'Uploading files: fields of files and galleries, a library to pick them again. Off until '
                        . 'enabled - nothing of it (services, routes, tables) is there before; needs symfony/mime, '
                        . 'and league/flysystem for storages of Flysystem.',
                    )
                    ->canBeEnabled()
                    ->children()
                        ->scalarNode('default_storage')
                            ->info('Where a field that names none uploads; default the first of "storages".')
                            ->defaultNull()
                        ->end()
                        ->arrayNode('storages')
                            ->info(
                                'The storages by name - the name is a part of every reference kept ("public://ab/cd/'
                                . '...jpg"): renaming one is a migration of the data.',
                            )
                            ->useAttributeAsKey('name')
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('service')
                                        ->info(
                                            'Its bytes: the id of a FilesystemOperator of Flysystem ("default.storage" '
                                            . 'of league/flysystem-bundle) or of a FileStorage.',
                                        )
                                        ->isRequired()
                                        ->cannotBeEmpty()
                                    ->end()
                                    ->enumNode('url')
                                        ->info(
                                            'How its files are opened: public (an address of the storage, or '
                                            . 'public_url + the path), temporary (one of the storage that works for '
                                            . '"ttl"), signed (the panel\'s download address, for "ttl"), none.',
                                        )
                                        ->values(array_column(UrlMode::cases(), 'value'))
                                        ->defaultValue(UrlMode::Public->value)
                                    ->end()
                                    ->scalarNode('public_url')
                                        ->info(
                                            'What its paths are under on the web: "/uploads", '
                                            . '"https://cdn.example.com".',
                                        )
                                        ->defaultNull()
                                    ->end()
                                    ->integerNode('ttl')
                                        ->info('Seconds a temporary or signed address works.')
                                        ->min(1)
                                        ->defaultValue(3600)
                                    ->end()
                                    ->scalarNode('role')
                                        ->info(
                                            'Who may upload to it and pick its files; null = whoever the panel is for.',
                                        )
                                        ->defaultNull()
                                    ->end()
                                    ->booleanNode('upload')
                                        ->info('Whether files may be uploaded to it; false = only picked.')
                                        ->defaultTrue()
                                    ->end()
                                    ->scalarNode('library')
                                        ->info(
                                            'What is known of its files, to pick them again: "storage" (the storage '
                                            . 'listed), "none", or the id of a FileLibrary; default "library".',
                                        )
                                        ->defaultNull()
                                    ->end()
                                    ->scalarNode('urls')
                                        ->info(
                                            'The id of a FileUrls making the addresses of its files, in place '
                                            . 'of "url".',
                                        )
                                        ->defaultNull()
                                    ->end()
                                    ->scalarNode('variants')
                                        ->info(
                                            'When its images get the sizes of files.images: eager (on upload), lazy '
                                            . '(when first asked for, through the panel), none; default eager with '
                                            . 'files.images, none for a storage with "urls", "url: none" or '
                                            . '"upload: false".',
                                        )
                                        ->defaultNull()
                                        ->validate()
                                            ->ifTrue(static fn (mixed $strategy): bool => !in_array(
                                                $strategy,
                                                [null, ...array_column(VariantStrategy::cases(), 'value')],
                                                true,
                                            ))
                                            ->thenInvalid('%s is no strategy of sizes: eager, lazy or none.')
                                        ->end()
                                    ->end()
                                    ->scalarNode('signed_scope')
                                        ->info(
                                            'The panel whose download address its files get (url: signed), and the '
                                            . 'address that makes a size of its images (variants: lazy), where no '
                                            . 'page of a panel is asked for (a worker, a command, an e-mail); '
                                            . 'default files.signed_scope.',
                                        )
                                        ->defaultNull()
                                    ->end()
                                    ->arrayNode('offload')
                                        ->info(
                                            'For "url: signed" on the disk of the server: PHP checks the address, the '
                                            . 'web server sends the file - X-Accel-Redirect to an internal location '
                                            . 'of nginx ("location /_protected/ { internal; alias /var/app/private/; '
                                            . '}"), or X-Sendfile with the directory of the storage on the disk.',
                                        )
                                        ->children()
                                            ->enumNode('header')
                                                ->values(array_column(OffloadHeader::cases(), 'value'))
                                                ->isRequired()
                                            ->end()
                                            ->scalarNode('prefix')
                                                ->info('"/_protected/" for nginx, "/var/app/private" for X-Sendfile.')
                                                ->isRequired()
                                                ->cannotBeEmpty()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                                ->validate()
                                    ->ifTrue(static fn (array $storage): bool => isset($storage['offload'])
                                        && $storage['url'] !== UrlMode::Signed->value)
                                    ->thenInvalid('Only the files of a storage with "url: signed" are sent by the '
                                        . 'web server ("offload"): %s')
                                ->end()
                            ->end()
                            ->validate()
                                ->ifTrue(static fn (array $storages): bool => array_any(
                                    array_keys($storages),
                                    static fn (int|string $name): bool => !FileReference::isStorageName((string) $name),
                                ))
                                ->thenInvalid(
                                    'The name of a storage is lower-case letters, digits, "_" and "-", starting with a '
                                    . 'letter, and no scheme of addresses (http, https, ftp, data...): %s',
                                )
                            ->end()
                        ->end()
                        ->scalarNode('signed_scope')
                            ->info(
                                'The panel whose download address a file of a storage with "url: signed" gets, and '
                                . 'the address that makes a size of an image (variants: lazy), where no page of a '
                                . 'panel is asked for (a worker, a command, an e-mail): one of "scopes" or of a '
                                . 'resource. Null = default_scope, else none: the file has no address there. A '
                                . 'storage may name its own; '
                                . 'a SignedScopeResolver of yours chooses by anything else.',
                            )
                            ->defaultNull()
                        ->end()
                        ->arrayNode('path')
                            ->info('Where in its storage an upload goes (ShardedPathGenerator), or a PathGenerator.')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('generator')->defaultNull()->end()
                                ->integerNode('levels')->min(0)->defaultValue(2)->end()
                                ->integerNode('width')->min(1)->defaultValue(2)->end()
                                ->integerNode('length')->min(8)->defaultValue(32)->end()
                                ->booleanNode('keep_name')
                                    ->info('The name it was uploaded under after the random one: findable by it.')
                                    ->defaultFalse()
                                ->end()
                            ->end()
                        ->end()
                        ->scalarNode('library')
                            ->info(
                                'The library of a storage that names none: "doctrine" (a table: files.entity), '
                                . '"storage" (the storage listed), "none", or the id of a FileLibrary; default '
                                . 'doctrine with Doctrine ORM, else storage.',
                            )
                            ->defaultNull()
                        ->end()
                        ->scalarNode('entity')
                            ->info(
                                'The entity of the library "doctrine": the bundle\'s (table crud_file), or one of the '
                                . 'application extending AbstractFileRecord or implementing FileRecord.',
                            )
                            ->defaultValue(CrudFileRecord::class)
                        ->end()
                        ->arrayNode('entity_fields')
                            ->info(
                                'The properties of an entity of the application implementing FileRecord with names '
                                . 'of its own: reference (the whole "public://..." in one), or storage and path; '
                                . 'name, mime_type, created.',
                            )
                            ->children()
                                ->scalarNode('reference')->end()
                                ->scalarNode('storage')->end()
                                ->scalarNode('path')->end()
                                ->scalarNode('name')->end()
                                ->scalarNode('mime_type')->end()
                                ->scalarNode('created')->end()
                            ->end()
                        ->end()
                        ->scalarNode('record_factory')
                            ->info(
                                'The id of a FileRecordFactory; default the constructor of the entity, given the file.',
                            )
                            ->defaultNull()
                        ->end()
                        ->scalarNode('usages')
                            ->info(
                                'The index of where files are used: "doctrine" (table crud_file_usage), "none" (no '
                                . 'pruning), or the id of a FileUsages; default doctrine with Doctrine ORM, else none.',
                            )
                            ->defaultNull()
                        ->end()
                        ->scalarNode('prune_after')
                            ->info(
                                'How old an unused file is before byfareska:crud:files:prune deletes it (ISO 8601): '
                                . 'time to save the form it was uploaded in.',
                            )
                            ->defaultValue('PT24H')
                        ->end()
                        ->arrayNode('images')
                            ->info(
                                'The sizes of images (thumbnails): made by intervention/image (GD or Imagick) or an '
                                . 'ImageResizer, kept in the storage of the image under "directory". Off until '
                                . 'enabled.',
                            )
                            ->canBeEnabled()
                            ->children()
                                ->scalarNode('resizer')
                                    ->info(
                                        'intervention/image with auto (Imagick when PHP has it, else GD), imagick or '
                                        . 'gd - Imagick keeps the colour profile of a photo, GD drops it - or the id '
                                        . 'of an ImageResizer.',
                                    )
                                    ->defaultValue('auto')
                                    ->cannotBeEmpty()
                                ->end()
                                ->scalarNode('directory')
                                    ->info(
                                        'The directory of a storage the sizes are under: "_variants/thumbnail/ab/cd/'
                                        . '....jpg".',
                                    )
                                    ->defaultValue('_variants')
                                    ->cannotBeEmpty()
                                ->end()
                                ->integerNode('max_pixels')
                                    ->info(
                                        'An image of more pixels (width x height) gets no sizes - decoding it takes '
                                        . 'about 4 bytes a pixel of memory: it is shown itself.',
                                    )
                                    ->min(1)
                                    ->defaultValue(40_000_000)
                                ->end()
                                ->integerNode('quality')
                                    ->info('Of a lossy format (JPEG, WebP, AVIF), for a size that does not say.')
                                    ->min(1)
                                    ->max(100)
                                    ->defaultValue(82)
                                ->end()
                                ->arrayNode('variants')
                                    ->info(
                                        'The sizes by name, besides the bundle\'s "thumbnail" (96 x 96, cover: the '
                                        . 'lists) and "preview" (480 x 480: the details, the library), which a size '
                                        . 'of the same name changes.',
                                    )
                                    ->useAttributeAsKey('name')
                                    ->arrayPrototype()
                                        ->children()
                                            ->integerNode('width')->min(1)->defaultNull()->end()
                                            ->integerNode('height')->min(1)->defaultNull()->end()
                                            ->enumNode('fit')
                                                ->info(
                                                    'inside (within the box, its proportions kept) or cover (fills '
                                                    . 'the box, what goes beyond cut off). Never made bigger.',
                                                )
                                                ->values(array_column(VariantFit::cases(), 'value'))
                                                ->defaultValue(VariantFit::Inside->value)
                                            ->end()
                                            ->scalarNode('format')
                                                ->info('jpg, png, gif, webp or avif; default the format of the image.')
                                                ->defaultNull()
                                                ->validate()
                                                    ->ifTrue(static fn (mixed $format): bool => $format !== null
                                                        && !in_array($format, ImageVariant::FORMATS, true))
                                                    ->thenInvalid('%s is no format: jpg, png, gif, webp, avif.')
                                                ->end()
                                            ->end()
                                            ->integerNode('quality')->min(1)->max(100)->defaultNull()->end()
                                            ->scalarNode('label')
                                                ->info(
                                                    'What it is called where it is chosen (rich text): a translation '
                                                    . 'key or a text; default file.size.<name>, else the name.',
                                                )
                                                ->defaultNull()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                        ->scalarNode('max_size')
                            ->info('The biggest file a field takes: bytes, or "512K", "10M", "1G".')
                            ->defaultValue('10M')
                            ->validate()
                                ->ifTrue(static fn (mixed $size): bool => self::bytes($size) === null)
                                ->thenInvalid('%s is no size: bytes, or "512K", "10M", "1G".')
                            ->end()
                        ->end()
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $files): bool => $files['enabled'] && $files['storages'] === [])
                        ->thenInvalid('byfareska_crud.files is enabled without a storage: name one in "storages".')
                    ->end()
                ->end()
                ->arrayNode('rich_text')
                    ->info('The fields of rich text (CrudRichTextType): the editor that draws them in the browser.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('editor')
                            ->info(
                                'The name the editor is registered under in the browser (registerRichTextEditor() of '
                                . '@byfareska/crud): "tinymce" for the bundle\'s adapter.',
                            )
                            ->defaultValue('tinymce')
                            ->cannotBeEmpty()
                        ->end()
                        ->variableNode('options')
                            ->info(
                                'What the editor of every field is given, before the field\'s "editor_options": '
                                . '{license_key: gpl, toolbar: ...} of TinyMCE.',
                            )
                            ->defaultValue([])
                            ->validate()
                                ->ifTrue(static fn (mixed $options): bool => !is_array($options))
                                ->thenInvalid('byfareska_crud.rich_text.options is a map of options of the editor.')
                            ->end()
                        ->end()
                        ->booleanNode('files')
                            ->info(
                                'Whether a field uploads images and files into its text unless it says itself: into '
                                . 'the default storage, which needs public addresses (byfareska_crud.files).',
                            )
                            ->defaultFalse()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('scopes')
                    ->info('The panels (route scopes), each imported with `type: byfareska_crud, resource: <name>`.')
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('label')
                                ->info('Translation key of its name; default panel.scope.<name>.')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('icon')
                                ->info('Bootstrap Icons name.')
                                ->defaultValue('window')
                            ->end()
                            ->scalarNode('layout')
                                ->info('The template of its pages; default "layout".')
                                ->defaultNull()
                            ->end()
                            ->arrayNode('paths')
                                ->info(
                                    'The words of its addresses in place of "paths" - a panel in another language: '
                                    . '{new: nowy, edit: edycja, page: strona}.',
                                )
                                ->children()
                                    ->scalarNode('new')->cannotBeEmpty()->end()
                                    ->scalarNode('edit')->cannotBeEmpty()->end()
                                    ->scalarNode('page')->cannotBeEmpty()->end()
                                ->end()
                            ->end()
                            ->scalarNode('theme')
                                ->info(
                                    'The theme of its pages and of its live components; default "theme". '
                                    . 'An env var will do.',
                                )
                                ->defaultNull()
                            ->end()
                            ->arrayNode('entries')
                                ->info('More Vite entries its pages load, after "entries"; "{theme}" as there.')
                                ->scalarPrototype()->cannotBeEmpty()->end()
                            ->end()
                            ->scalarNode('role')
                                ->info(
                                    'Who may go into it: its menu, palette and dashboard, and its resources (their '
                                    . 'pages, lists, forms, palette records) - checked by the bundle on every way to '
                                    . 'them; access_control may guard its addresses as well.',
                                )
                                ->defaultNull()
                            ->end()
                            ->booleanNode('dashboard')
                                ->info('Whether "/" of the scope is a dashboard of widgets.')
                                ->defaultTrue()
                            ->end()
                            ->arrayNode('boards')
                                ->info(
                                    'More dashboards of the panel, by name ("sales", "warehouse"): each with its own '
                                    . 'path, layouts and widgets (AsDashboardWidget::$boards), in its menu. A name '
                                    . 'is that of no panel nor of another board.',
                                )
                                ->useAttributeAsKey('name')
                                ->arrayPrototype()
                                    ->children()
                                        ->scalarNode('label')
                                            ->info(
                                                'Translation key of its name in the menu; default panel.board.<name>.',
                                            )
                                            ->defaultNull()
                                        ->end()
                                        ->scalarNode('icon')->defaultValue('grid-1x2')->end()
                                        ->scalarNode('path')
                                            ->info('Where it is, under the prefix of the panel; default "/<name>".')
                                            ->defaultNull()
                                        ->end()
                                        ->scalarNode('role')
                                            ->info('Who may have it, besides the role of the panel.')
                                            ->defaultNull()
                                        ->end()
                                        ->scalarNode('template')
                                            ->info(
                                                'The template of its page in place of the theme\'s; it may extend '
                                                . '"@CrudTheme/panel/dashboard.html.twig" and change a block of it.',
                                            )
                                            ->defaultNull()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                            ->scalarNode('home')
                                ->info('The route the way into it leads to; default its dashboard.')
                                ->defaultNull()
                            ->end()
                            ->scalarNode('brand')
                                ->info(
                                    'The name its pages go by (the menu, the title of the window); default "name". '
                                    . 'An env var will do.',
                                )
                                ->defaultNull()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->scalarNode('default_scope')
                    ->info(
                        'The panel of what is made where no page of a panel is asked for (a worker, a command, an '
                        . 'e-mail, a page of the site): of a link to a record of resources in several panels '
                        . '(RecordUrls), of the signed addresses of files (files.signed_scope over it), the panel '
                        . 'drawn there (its theme, its brand). One of "scopes" or of a resource. Null = none: the '
                        . 'first resource named, no signed addresses, the first of "scopes". A RecordScopeResolver of '
                        . 'yours chooses by anything else.',
                    )
                    ->defaultNull()
                ->end()
                ->arrayNode('value_themes')
                    ->info(
                        'Templates of blocks the values and the layouts of every resource are printed with, looked '
                        . 'into after its own "theme" and before the bundle\'s: a type_money for every resource.',
                    )
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
                ->arrayNode('form_themes')
                    ->info(
                        'Form themes of the application the forms and the filters of the panel are drawn with, after '
                        . 'the theme\'s own (@CrudTheme/crud/form_layout.html.twig), so their blocks win: the '
                        . 'choice_widget of a tom-select, a money_widget of your own. The global twig.form_themes come '
                        . 'only after the theme\'s; name them here to have them in the panel.',
                    )
                    ->scalarPrototype()->cannotBeEmpty()->end()
                ->end()
                ->arrayNode('command_palette')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('search')
                            ->info('The service that finds the entries for what was typed (a PaletteSearch).')
                            ->defaultValue(TextPaletteSearch::class)
                        ->end()
                        ->arrayNode('suggested')
                            ->info(
                                'Keys of the entries offered before anything is typed; empty = the pages of the menu.',
                            )
                            ->scalarPrototype()->end()
                        ->end()
                        ->arrayNode('locales')
                            ->info(
                                'The languages byfareska:crud:command-palette:index indexes; empty = '
                                . 'framework.enabled_locales.',
                            )
                            ->scalarPrototype()->end()
                        ->end()
                        ->integerNode('limit')
                            ->info('How many items the palette lists at most.')
                            ->min(1)
                            ->defaultValue(14)
                        ->end()
                        ->integerNode('records_per_source')
                            ->info('How many records a source of records gives at most for what was typed.')
                            ->min(0)
                            ->defaultValue(5)
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('keyboard')
                    ->info(
                        'The keyboard layer of the panels: shortcuts on the buttons of the pages and of the actions '
                        . 'of a record, shown on them, 1-9 on the tabs, the rows of a list, Ctrl + ← / → between the '
                        . 'parts of a page. Off until enabled.',
                    )
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->arrayNode('shortcuts')
                            ->info(
                                'The shortcuts by name, over the bundle\'s (Keyboard::SHORTCUTS: save mod+s, back '
                                . 'escape, new n, search "/ mod+/", clear_filters escape, palette mod+k, page_previous '
                                . 'arrowleft, page_next arrowright, dashboard_add n, dashboard_edit e, dashboard_done '
                                . 'escape); null leaves one out. A name of your own for your own templates '
                                . '(crud_hotkey()). The `key` of the keyboard event in lower case, "mod+" for Ctrl / '
                                . '⌘, "alt+", "shift+"; several separated by a space.',
                            )
                            ->normalizeKeys(false)
                            ->useAttributeAsKey('name')
                            ->scalarPrototype()
                                ->validate()
                                    ->ifTrue(static fn (mixed $keys): bool => $keys !== null
                                        && !KeyShortcut::isValid($keys))
                                    ->thenInvalid('%s is not a keyboard shortcut ("e", "mod+s", "escape", "/ mod+/").')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('actions')
                            ->info(
                                'The keys of the actions of a record by the name of the action, over the bundle\'s '
                                . '(details d, edit e, delete delete): on a row of a list, in its menu and among the '
                                . 'buttons of a record. null leaves one out; an ActionButton may name its own (key).',
                            )
                            ->normalizeKeys(false)
                            ->useAttributeAsKey('name')
                            ->scalarPrototype()
                                ->validate()
                                    ->ifTrue(static fn (mixed $keys): bool => $keys !== null
                                        && !KeyShortcut::isValid($keys))
                                    ->thenInvalid('%s is not a keyboard shortcut ("d", "delete", "mod+p").')
                                ->end()
                            ->end()
                        ->end()
                        ->booleanNode('tab_digits')
                            ->info('Whether 1-9 open the tabs of a form or of the details, their number on them.')
                            ->defaultTrue()
                        ->end()
                        ->booleanNode('rows')
                            ->info(
                                'Whether the rows of a list take the focus: ↑ / ↓ between them, Enter opens the '
                                . 'record, the keys of its actions, ← / → the pages.',
                            )
                            ->defaultTrue()
                        ->end()
                        ->booleanNode('zones')
                            ->info(
                                'Whether Ctrl + ← / → move the focus between the parts of a page (the menu, the head, '
                                . 'the list, the tabs), ↑ / ↓ along the links of the menu.',
                            )
                            ->defaultFalse()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('dashboard')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('storage')
                            ->info(
                                'Where the layouts are kept: "doctrine" (a table), "cache" (cache.app) or the id of a '
                                . 'DashboardLayouts service; default doctrine when there is Doctrine ORM.',
                            )
                            ->defaultNull()
                        ->end()
                        ->scalarNode('share_role')
                            ->info('Who may store a layout for everybody; null = nobody.')
                            ->defaultValue('ROLE_ADMIN')
                        ->end()
                        ->arrayNode('disabled_widgets')
                            ->info(
                                'Keys of the widgets left out, e.g. those of the bundle: "panel.clock", "panel.note", '
                                . '"panel.quick_actions".',
                            )
                            ->scalarPrototype()->end()
                        ->end()
                        ->integerNode('columns')
                            ->info(
                                'The columns of the grid of the dashboards; the sizes widgets declare are cells of '
                                . 'it, the presets (s, m, l, xl) are made as wide as on 12.',
                            )
                            ->min(1)->max(48)
                            ->defaultValue(12)
                        ->end()
                        ->arrayNode('widgets')
                            ->info(
                                'What changes in the widgets of #[AsDashboardWidget], the bundle\'s among them, by key '
                                . '("panel.clock": { accent: "var(--app-orange)", tone: ~, settings: { zone: { '
                                . 'default: Europe/Warsaw } } }); what is not named stays as declared. Checked when '
                                . 'the container is built. A widget of a DashboardWidgetSource is changed by a '
                                . 'DashboardWidgetExtension.',
                            )
                            ->normalizeKeys(false)
                            ->useAttributeAsKey('key')
                            ->arrayPrototype()
                                ->children()
                                    ->scalarNode('title')->info('A translation key.')->cannotBeEmpty()->end()
                                    ->scalarNode('description')->info('A translation key.')->cannotBeEmpty()->end()
                                    ->scalarNode('icon')
                                        ->info('Bootstrap Icons name without "bi-".')
                                        ->cannotBeEmpty()
                                    ->end()
                                    ->scalarNode('accent')
                                        ->info('A CSS colour of its icon: "#f97316", "var(--app-orange)".')
                                        ->cannotBeEmpty()
                                    ->end()
                                    ->scalarNode('category')->info('A translation key.')->cannotBeEmpty()->end()
                                    ->scalarNode('tone')
                                        ->info('A hint for a theme painting cards in colours ("yellow"); null = none.')
                                    ->end()
                                    ->scalarNode('role')->info('Who may have it; null = everybody signed in.')->end()
                                    ->booleanNode('default')->info('Part of the layout every user starts with.')->end()
                                    ->integerNode('priority')->info('Lower comes first.')->end()
                                    ->variableNode('boards')
                                        ->info('The dashboards that offer it, by name; null = every one.')
                                        ->validate()
                                            ->ifTrue(static fn (mixed $boards): bool => $boards !== null
                                                && (!is_array($boards) || !array_is_list($boards)
                                                    || array_filter($boards, is_string(...)) !== $boards))
                                            ->thenInvalid('%s is not a list of the names of dashboards, nor null.')
                                        ->end()
                                    ->end()
                                    ->arrayNode('settings')
                                        ->info('What changes in its settings, by name.')
                                        ->normalizeKeys(false)
                                        ->useAttributeAsKey('name')
                                        ->arrayPrototype()
                                            ->children()
                                                ->scalarNode('label')
                                                    ->info('A translation key.')
                                                    ->cannotBeEmpty()
                                                ->end()
                                                ->variableNode('default')
                                                    ->info('A value it takes; a list of them for a multiple choice.')
                                                    ->validate()
                                                        ->ifTrue(static fn (mixed $value): bool => !is_scalar($value)
                                                            && !(is_array($value) && array_is_list($value)
                                                                && array_filter($value, is_scalar(...)) === $value))
                                                        ->thenInvalid('%s is neither a value nor a list of values.')
                                                    ->end()
                                                ->end()
                                                ->booleanNode('searchable')
                                                    ->info('A field to type in, its choices filtered.')
                                                ->end()
                                                ->scalarNode('placeholder')
                                                    ->info('A translation key of an empty choice first; null = none.')
                                                ->end()
                                                ->booleanNode('personal')
                                                    ->info('Left out when the layout is shared with others.')
                                                ->end()
                                                ->scalarNode('choices_from')
                                                    ->info('The index of the WidgetChoices service of its choices.')
                                                ->end()
                                                ->integerNode('max_length')->min(1)->end()
                                                ->floatNode('min')->end()
                                                ->floatNode('max')->end()
                                                ->floatNode('step')->end()
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('account')
                    ->info('The one signed in, as the user menu shows them (PanelAccount).')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('avatar')
                            ->info(
                                'The property (a path of PropertyAccess) of the user holding their picture: an address '
                                . 'or a reference to a file of "files" (its "thumbnail"). Null = none, their initials.',
                            )
                            ->defaultValue('avatar')
                        ->end()
                    ->end()
                ->end()
                ->scalarNode('timezone')
                    ->info(
                        'The zone the panel shows times in (ChartTimezone): the periods of the charts, the dates of '
                        . 'the translations (WallClock) - for everybody, and wherever nobody is signed in (a worker, a '
                        . 'command, an e-mail). Null = the zone of Twig (twig.date.timezone). An env var will do. '
                        . 'Alias ChartTimezone for the zone of the one signed in, falling back to '
                        . 'ConfiguredChartTimezone.',
                    )
                    ->defaultNull()
                ->end()
                ->enumNode('wall_clock')
                    ->info(
                        'How a date is handed to a translation that formats it (crud_wall_clock, time_ago), to show '
                        . 'the time of the zone of the panel (ChartTimezone): "shift" relabels it to the default zone '
                        . 'of PHP, the one ICU formats in; "zone_aware" gives the moment in the zone of the panel, for '
                        . 'a MessageFormatter of the application that formats in the zone shown already. Alias '
                        . 'WallClock for one of your own.',
                    )
                    ->values(['shift', 'zone_aware'])
                    ->defaultValue('shift')
                ->end()
                ->arrayNode('chart')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('stored_timezone')
                            ->info(
                                'The zone the date columns of the charts hold their times in (TimeSeries): Doctrine '
                                . 'writes a datetime in the zone of PHP. Null for columns with a zone of their own '
                                . '(PostgreSQL timestamptz).',
                            )
                            ->defaultValue('UTC')
                        ->end()
                        ->scalarNode('day_bucket')
                            ->info(
                                'The SQL of counts by day (DailySeries::bucket()): the index of a DayBucket service '
                                . '("postgresql", "mysql", "sqlite") or its id; default the PlatformDayBucket of the '
                                . 'platform of Doctrine\'s connection when there is Doctrine.',
                            )
                            ->defaultNull()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // The classes of #[AsCrud] & co., including entities in directories excluded from the services.
        $container->addCompilerPass(new CollectCrudDeclarationsPass());
        // After the declarations are collected: a panel the configuration names (default_scope) is one of them.
        $container->addCompilerPass(new ScopeNamesPass());
        // After the declarations are collected: the texts made of the names of the resources, first of the translator.
        $container->addCompilerPass(new CrudDefaultTextsPass());
        // The bundle's own translation files first, so one of the application or of any bundle overrides them.
        $container->addCompilerPass(new CrudTranslationsPass());
        // With AssetMapper and StimulusBundle, the panel's script an entrypoint of the application's importmap.
        $container->addCompilerPass(new ImportMapPanelPass());
        // The components of #[AsDashboardWidget] and #[AsTopbarWidget], by the names of their #[AsTwigComponent].
        $container->addCompilerPass(new CollectWidgetsPass());
        // A component of the application named as one of the bundle's would never be drawn: said at once.
        $container->addCompilerPass(new ComponentCollisionPass());
        // The live requests of a panel under its prefix, in its firewall.
        $container->addCompilerPass(new PanelLiveUrlsPass());

        $tags = [
            AsCrud::class => AsCrud::TAG,
            AsCrudFormSection::class => AsCrudFormSection::TAG,
            AsCrudDetailsSection::class => AsCrudDetailsSection::TAG,
            AsCrudPage::class => AsCrudPage::TAG,
            AsDashboardWidget::class => AsDashboardWidget::TAG,
            AsTopbarWidget::class => AsTopbarWidget::TAG,
        ];
        foreach ($tags as $attribute => $tag) {
            $container->registerAttributeForAutoconfiguration(
                $attribute,
                static function (ChildDefinition $definition) use ($tag): void {
                    $definition->addTag($tag);
                },
            );
        }
        $container->registerForAutoconfiguration(Query::class)->addTag(UseCaseExecutor::TAG);
        $container->registerForAutoconfiguration(Command::class)->addTag(UseCaseExecutor::TAG);
        // A service of the application implementing one of these gets its TAG. Here, not by #[AutoconfigureTag] on the
        // interface: Symfony reads that attribute only off an interface in a directory loaded as services with
        // autoconfiguration, and the bundle excludes some of its directories (Autocomplete/, Layout/, Files/...).
        $autoconfigured = [
            DayBucket::class,
            PlatformDayBucket::class,
            RecordActionHandler::class,
            BulkActionHandler::class,
            ValueFormatter::class,
            RecordGuard::class,
            RecordRow::class,
            ValueNormalizer::class,
            FileRecordMapper::class,
            DoctrineFilterHandler::class,
            DoctrineListExtension::class,
            DoctrineScope::class,
            DoctrineSortHandler::class,
            ScopeExtension::class,
            RelationChoiceLabel::class,
            CrudDriver::class,
            ResourceFieldNames::class,
            DoctrineCount::class,
            DoctrineItems::class,
            DoctrineSearch::class,
            LayoutCondition::class,
            ChartExtension::class,
            NavigationSource::class,
            NavigationExtension::class,
            TopbarWidgetSource::class,
            WidgetChoices::class,
            DashboardWidgetSource::class,
            WidgetSettingValidator::class,
            DashboardWidgetFilter::class,
            DashboardWidgetExtension::class,
            RecordActionRunner::class,
            CommandPaletteRecordSource::class,
            CommandPaletteSource::class,
            RecordActionGuard::class,
            CrudFormFiller::class,
            CrudFormExtension::class,
            CrudDefinitionExtension::class,
            OwnRecordResolver::class,
            CrudAdditionsProvider::class,
            CrudResourceProvider::class,
            CrudSaveButton::class,
            UseCaseErrorMapper::class,
            ListDefaults::class,
            UseCaseMiddleware::class,
        ];
        foreach ($autoconfigured as $interface) {
            $container->registerForAutoconfiguration($interface)->addTag($interface::TAG);
        }
    }

    /**
     * @param array{
     *     name: string,
     *     layout: string,
     *     icon_template: string,
     *     preview: bool,
     *     resizable: list<string>,
     *     paths: array{new: string, edit: string, page: string},
     *     per_page: list<int>,
     *     default_per_page: int|null,
     *     form: array{save: string, save_buttons: list<string>},
     *     entries: list<string>,
     *     assets: string,
     *     frame_options: string|false,
     *     theme: string,
     *     themes: array<string, array{path: string, parent: string, classes: array<string, string|null>}>,
     *     color_themes: list<string>,
     *     dark_color_themes: list<string>,
     *     scopes: array<string, array<string, mixed>>,
     *     default_scope: string|null,
     *     value_themes: list<string>,
     *     form_themes: list<string>,
     *     command_palette: array{
     *         search: string,
     *         suggested: list<string>,
     *         locales: list<string>,
     *         limit: int,
     *         records_per_source: int,
     *     },
     *     dashboard: array{
     *         storage: string|null,
     *         share_role: string|null,
     *         disabled_widgets: list<string>,
     *         columns: int,
     *         widgets: array<string, array<string, mixed>>,
     *     },
     *     chart: array{day_bucket: string|null, stored_timezone: string|null},
     *     account: array{avatar: string|null},
     *     timezone: string|null,
     *     wall_clock: string,
     *     keyboard: array{
     *         enabled: bool,
     *         shortcuts: array<string, string|null>,
     *         actions: array<string, string|null>,
     *         tab_digits: bool,
     *         rows: bool,
     *         zones: bool,
     *     },
     *     files: array{
     *         enabled: bool,
     *         default_storage: string|null,
     *         signed_scope: string|null,
     *         storages: array<string, array{service: string, url: string, public_url: string|null, ttl: int,
     *             role: string|null, upload: bool, library: string|null, urls: string|null, variants: string|null,
     *             signed_scope: string|null}>,
     *         path: array{generator: string|null, levels: int, width: int, length: int, keep_name: bool},
     *         library: string|null,
     *         entity: string,
     *         entity_fields: array<string, string>,
     *         record_factory: string|null,
     *         usages: string|null,
     *         prune_after: string,
     *         images: array{enabled: bool, resizer: string, directory: string, max_pixels: int, quality: int,
     *             variants: array<string, array{width: int|null, height: int|null, fit: string, format: string|null,
     *             quality: int|null, label: string|null}>},
     *         max_size: int|string,
     *     },
     *     rich_text: array{editor: string, options: array<string, mixed>, files: bool},
     * } $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $parameters = $container->parameters();
        $parameters->set('byfareska_crud.name', $config['name']);
        $parameters->set('byfareska_crud.layout', $config['layout']);
        $parameters->set('byfareska_crud.icon_template', $config['icon_template']);
        $parameters->set('byfareska_crud.preview', $config['preview']);
        $parameters->set('byfareska_crud.resizable', array_values(array_unique($config['resizable'])));
        $parameters->set('byfareska_crud.per_page', array_values($config['per_page']));
        $parameters->set('byfareska_crud.default_per_page', $config['default_per_page']);
        $parameters->set('byfareska_crud.form.save', $config['form']['save']);
        $parameters->set(
            'byfareska_crud.form.save_buttons',
            array_values(array_unique($config['form']['save_buttons'])),
        );
        $parameters->set('byfareska_crud.entries', $config['entries']);
        $parameters->set('byfareska_crud.assets', $config['assets']);
        $parameters->set('byfareska_crud.frame_options', $config['frame_options']);
        $parameters->set('byfareska_crud.paths', $config['paths']);
        $parameters->set('byfareska_crud.theme', $config['theme']);
        $themes = [];
        foreach ([Themes::BOOTSTRAP5, Themes::TAILWIND, Themes::DAISYUI] as $name) {
            $path = $this->getPath() . '/templates/' . $name;
            // The classes of the theme are kept with its templates: Tailwind reads them there (@source).
            $builder->fileExists($path . '/' . Themes::CLASSES_FILE);
            $themes[$name] = ['path' => $path, 'parent' => null, 'classes' => $this->themeClasses($path)];
        }
        foreach ($config['themes'] as $name => $theme) {
            $themes[$name] = [
                'path' => rtrim($theme['path'], '/'),
                'parent' => $theme['parent'],
                'classes' => array_map(strval(...), $theme['classes']),
            ];
        }
        $parameters->set('byfareska_crud.themes', $themes);
        $parameters->set('byfareska_crud.color_themes', array_values($config['color_themes']));
        $parameters->set('byfareska_crud.dark_color_themes', array_values($config['dark_color_themes']));
        $parameters->set('byfareska_crud.scopes', $config['scopes']);
        $parameters->set('byfareska_crud.default_scope', $config['default_scope']);
        $parameters->set('byfareska_crud.command_palette.suggested', $config['command_palette']['suggested']);
        $parameters->set('byfareska_crud.command_palette.locales', $config['command_palette']['locales']);
        $parameters->set('byfareska_crud.command_palette.limit', $config['command_palette']['limit']);
        $parameters->set(
            'byfareska_crud.command_palette.records_per_source',
            $config['command_palette']['records_per_source'],
        );
        $parameters->set('byfareska_crud.dashboard.share_role', $config['dashboard']['share_role']);
        $parameters->set('byfareska_crud.dashboard.columns', $config['dashboard']['columns']);
        $parameters->set('byfareska_crud.value_themes', array_values([
            ...$config['value_themes'],
            // How files are printed: their blocks use the functions of files, there only when files are.
            ...($config['files']['enabled'] ? ['@CrudTheme/crud/file_values.html.twig'] : []),
        ]));
        $parameters->set('byfareska_crud.form_themes', array_values($config['form_themes']));
        $parameters->set('byfareska_crud.chart.stored_timezone', $config['chart']['stored_timezone']);
        $parameters->set('byfareska_crud.account.avatar', $config['account']['avatar']);
        $parameters->set('byfareska_crud.keyboard.enabled', $config['keyboard']['enabled']);
        $parameters->set('byfareska_crud.keyboard.shortcuts', $config['keyboard']['shortcuts']);
        $parameters->set('byfareska_crud.keyboard.actions', $config['keyboard']['actions']);
        $parameters->set('byfareska_crud.keyboard.parts', [
            'tab_digits' => $config['keyboard']['tab_digits'],
            'rows' => $config['keyboard']['rows'],
            'zones' => $config['keyboard']['zones'],
        ]);

        $services = $container->services();
        $services->defaults()->autowire()->autoconfigure();
        $src = $this->getPath() . '/src';
        $services->load('Byfareska\\Crud\\', $src . '/')
            ->exclude([
                $src . '/CrudBundle.php',
                $src . '/DependencyInjection/',
                // The importmap reader of AssetMapper, put in place of its own by ImportMapPanelPass.
                $src . '/AssetMapper/',
                // Registered by loadFiles() when byfareska_crud.files is enabled.
                $src . '/Files/',
                $src . '/Controller/FilesController.php',
                // Registered below when symfony/ux-autocomplete is there.
                $src . '/Autocomplete/',
                $src . '/Filter/{Comparison,Compared}.php',
                $src . '/{Attribute,Event,Layout,Navigation/NavigationItem.php,Navigation/TopbarWidget.php}',
                $src . '/CommandPalette/{PaletteEntry,PaletteRecord,PaletteItem}.php',
                $src . '/Dashboard/{DashboardWidget,WidgetSetting,WidgetSize,WidgetPlacement}.php',
                $src . '/Dashboard/{DashboardView,PlacementView,WidgetView}.php',
                $src . '/Dashboard/Storage/DashboardLayoutRecord.php',
                $src . '/Driver/*/*Source.php',
                $src . '/Driver/Doctrine/{DoctrineForm,DoctrineQuery,DoctrineListQuery,FieldSort,LikePattern}.php',
                $src . '/Panel/{Scope,KeyShortcut}.php',
                $src . '/Page/CrudContext.php',
                $src . '/Action/{ActionButton,ComponentAction,DeleteAction,DetailsAction,EditAction}.php',
                $src . '/Action/{LiveListAction,NoAction,RouteAction,DuplicateAction,ConfirmInput}.php',
                $src . '/Action/{BulkDeleteAction,BulkResult,BulkSelection,RunAction}.php',
                $src . '/Resource/{AfterSave,Column,CrudCell,CrudFailure,CrudFill,CrudListedIn,RecordView}.php',
                $src . '/Resource/{CrudToast,ListState}.php',
                $src . '/Value/{ComponentFormat,TranslatedValue,TypedValue,ValueView}.php',
                $src . '/UseCase/{AccessDeniedException,InvalidIdException,ListPage,Sort,UseCaseFailed,Failure}.php',
                $src . '/Component/Widget/CountryFlag.php',
                $src . '/Chart/Sql/ZoneOffsets.php',
            ]);

        $services->alias(Actor::class, SecurityActor::class);
        $services->alias(UserIdMapper::class, DefaultUserIdMapper::class);
        $services->alias(IdMapper::class, DefaultIdMapper::class);
        $services->alias(DoctrineIdCodec::class, DefaultDoctrineIdCodec::class);
        $services->alias(UseCaseResolver::class, AttributeUseCaseResolver::class);
        $services->alias(DoctrineTextMatch::class, LowerTextMatch::class);
        // What an application may replace or decorate (#[AsDecorator]).
        $services->alias(CrudAccess::class, DefaultCrudAccess::class);
        $services->alias(CrudReturn::class, DefaultCrudReturn::class);
        $services->alias(FailureMessage::class, DefaultFailureMessage::class);
        $services->alias(PageSizes::class, DefaultPageSizes::class);
        $services->alias(RecordDeletion::class, DefaultRecordDeletion::class);
        $services->alias(DashboardPolicy::class, RoleDashboardPolicy::class);
        $services->alias(CrudRecords::class, DefaultCrudRecords::class);
        $services->alias(CrudPages::class, DefaultCrudPages::class);
        $services->alias(ThemeSelector::class, ScopeThemeSelector::class);
        $services->alias(PaletteSearch::class, $config['command_palette']['search']);
        $services->alias(PaletteRanker::class, BalancedPaletteRanker::class);
        $services->alias(DtoFactory::class, ConstructorDtoFactory::class);
        $services->alias(DashboardKey::class, ParametersDashboardKey::class);
        $services->get(ConfiguredChartTimezone::class)->arg('$zone', $config['timezone']);
        $services->alias(ChartTimezone::class, ConfiguredChartTimezone::class);
        $services->alias(RecordScopeResolver::class, ConfiguredRecordScopeResolver::class);
        $services->alias(WallClock::class, match ($config['wall_clock']) {
            'zone_aware' => ZoneAwareWallClock::class,
            default => ShiftedWallClock::class,
        });
        $services->get(DashboardWidgets::class)->arg('$disabled', $config['dashboard']['disabled_widgets']);
        // Checked against the widgets of #[AsDashboardWidget] by CollectWidgetsPass.
        $services->get(AttributeDashboardWidgets::class)->arg('$overrides', $config['dashboard']['widgets']);
        $services->get(PanelLiveUrls::class)->arg('$router', new Reference('router'));

        // Only this bundle's extension is known here: whether DoctrineBundle is there is told by the kernel.
        $bundles = $builder->hasParameter('kernel.bundles') ? $builder->getParameter('kernel.bundles') : [];
        $hasDoctrineBundle = is_array($bundles) && isset($bundles['DoctrineBundle']);
        // AssetMapper with StimulusBundle: "auto" loads the panel's script through the application's importmap.
        $parameters->set(
            'byfareska_crud.stimulus_importmap',
            is_array($bundles) && isset($bundles['StimulusBundle']) && $this->isAssetMapperAvailable($builder),
        );
        // The one signed in, in the menu: Symfony Security's user, or nobody without it.
        if (is_array($bundles) && isset($bundles['SecurityBundle'])) {
            $services->alias(PanelAccount::class, SecurityPanelAccount::class);
        } else {
            $services->remove(SecurityPanelAccount::class);
            $services->alias(PanelAccount::class, NoPanelAccount::class);
        }
        $hasOrm = $hasDoctrineBundle && interface_exists(EntityManagerInterface::class);
        $storage = $config['dashboard']['storage'] ?? ($hasOrm ? 'doctrine' : 'cache');
        $services->alias(DashboardLayouts::class, match ($storage) {
            'doctrine' => DoctrineDashboardLayouts::class,
            'cache' => CacheDashboardLayouts::class,
            default => $storage,
        });
        $parameters->set('byfareska_crud.dashboard.storage', $storage);

        // A save and a delete all or nothing: in a transaction of the connection, when Doctrine ORM is there.
        $transaction = $hasOrm ? DoctrineRecordTransaction::class : NoRecordTransaction::class;
        $services->alias(RecordTransaction::class, $transaction);
        if (!$hasOrm) {
            $services->remove(DoctrineRecordTransaction::class);
            $services->remove(DoctrineDashboardLayouts::class);
            $services->remove(DoctrineDriver::class);
            $services->remove(DoctrineEntityNormalizer::class);
            $services->remove(DoctrineRecordLabels::class);
            $services->remove(DoctrineFieldNames::class);
            $services->remove(ChoiceRelationFormField::class);
            $services->remove(FieldFilterHandler::class);
            $services->remove(FieldSortHandler::class);
            $services->remove(DoctrineScopes::class);
            $services->remove(DoctrineRelations::class);
            $services->remove(ConstructorEntityFactory::class);
            $services->remove(FlushingPersister::class);
            $services->remove(DefaultDoctrineExceptionMapper::class);
            $services->remove(DoctrineSearches::class);
            $services->remove(WordsSearch::class);
            $services->remove(MappingFilterGuesser::class);
        }

        // How a typed text finds entities: the application aliases DoctrineSearch to change it for every resource.
        $services->alias(DoctrineSearch::class, WordsSearch::class);
        // How the doctrine driver makes and writes entities, and what its errors mean: the application's to change.
        if ($hasOrm) {
            $services->alias(DoctrineEntityFactory::class, ConstructorEntityFactory::class);
            $services->alias(DoctrinePersister::class, FlushingPersister::class);
            $services->alias(DoctrineExceptionMapper::class, DefaultDoctrineExceptionMapper::class);
        }

        // Relation filters to search in, when symfony/ux-autocomplete is there; else a choice of every entity.
        $services->alias(DoctrineFilterGuesser::class, MappingFilterGuesser::class);
        $hasAutocomplete = $hasOrm
            && is_array($bundles)
            && isset($bundles['AutocompleteBundle'])
            && interface_exists(OptionsAwareAutocompleterInterface::class);
        $parameters->set('byfareska_crud.autocomplete', $hasAutocomplete);
        if ($hasAutocomplete) {
            $services->set(RelationAutocompleter::class)
                ->tag('ux.autocompleter', ['alias' => RelationAutocompleter::ALIAS]);
            // Whether the form of the one asking has the relation it searches.
            $services->set(AutocompletedFormFields::class);
            $services->set(RelationChoiceLabels::class);
            $services->set(AutocompleteRelationFilterField::class);
            $services->alias(RelationFilterField::class, AutocompleteRelationFilterField::class);
            // The relations of the guessed forms too: searched as one types, only the chosen entity loaded.
            $services->set(AutocompleteRelationFormField::class);
            $services->alias(RelationFormField::class, AutocompleteRelationFormField::class);
        } else {
            $services->alias(RelationFilterField::class, ChoiceRelationFilterField::class);
            $services->alias(RelationFormField::class, ChoiceRelationFormField::class);
        }

        $hasDbal = $hasDoctrineBundle && class_exists(Connection::class);
        // The two that choose one of the tagged buckets are no bucket to choose themselves.
        $services->get(DoctrineDayBucket::class)->autoconfigure(false);
        $services->get(NamedDayBucket::class)->autoconfigure(false);
        $dayBucket = $config['chart']['day_bucket'];
        if ($dayBucket !== null) {
            $services->get(NamedDayBucket::class)->arg('$name', $dayBucket);
            $services->alias(DayBucket::class, NamedDayBucket::class);
        } else {
            $services->remove(NamedDayBucket::class);
            if ($hasDbal) {
                $services->alias(DayBucket::class, DoctrineDayBucket::class);
            }
        }
        if (!$hasDbal) {
            $services->remove(DoctrineDayBucket::class);
        }

        $parameters->set('byfareska_crud.rich_text', $config['rich_text']);
        if ($config['rich_text']['files'] && !$config['files']['enabled']) {
            throw new LogicException('byfareska_crud.rich_text.files uploads with byfareska_crud.files enabled only.');
        }
        $parameters->set('byfareska_crud.files.enabled', $config['files']['enabled']);
        // The panels the configuration names, by where: ScopeNamesPass checks there is one of each name.
        $named = ['default_scope' => $config['default_scope']];
        if ($config['files']['enabled']) {
            $named['files.signed_scope'] = $config['files']['signed_scope'];
            foreach ($config['files']['storages'] as $name => $storage) {
                $named['files.storages.' . $name . '.signed_scope'] = $storage['signed_scope'];
            }
            $this->loadFiles($config['files'], $container, $hasOrm, $config['default_scope']);
        }
        $parameters->set(ScopeNamesPass::PARAMETER, array_filter($named, is_string(...)));
    }

    /**
     * The services of files, only when byfareska_crud.files is enabled: the storages, their libraries, the uploader,
     * the addresses of files and the controller of the routes.
     *
     * @param array{
     *     default_storage: string|null,
     *     signed_scope: string|null,
     *     storages: array<string, array{service: string, url: string, public_url: string|null, ttl: int,
     *         role: string|null, upload: bool, library: string|null, urls: string|null, variants: string|null,
     *         signed_scope: string|null}>,
     *     path: array{generator: string|null, levels: int, width: int, length: int, keep_name: bool},
     *     library: string|null,
     *     entity: string,
     *     entity_fields: array<string, string>,
     *     record_factory: string|null,
     *     usages: string|null,
     *     prune_after: string,
     *     images: array{enabled: bool, resizer: string, directory: string, max_pixels: int, quality: int,
     *         variants: array<string, array{width: int|null, height: int|null, fit: string, format: string|null,
     *         quality: int|null, label: string|null}>},
     *     max_size: int|string,
     * } $config
     */
    private function loadFiles(
        array $config,
        ContainerConfigurator $container,
        bool $hasOrm,
        ?string $defaultScope = null,
    ): void {
        if (!class_exists(MimeTypes::class)) {
            throw new LogicException(
                'byfareska_crud.files reads what an uploaded file is from its bytes: composer require symfony/mime.',
            );
        }
        $flysystem = interface_exists(FilesystemOperator::class);
        $services = $container->services();
        $services->defaults()->autowire()->autoconfigure();

        $images = $config['images'];
        $storages = [];
        $doctrineLibrary = false;
        $libraries = [];
        $urls = [];
        $settings = [];
        $signedScopes = [];
        foreach ($config['storages'] as $name => $storage) {
            $id = 'byfareska_crud.files.storage.' . $name;
            if ($flysystem) {
                // A FilesystemOperator is made a FileStorage; a FileStorage stays itself.
                $services->set($id, FileStorage::class)
                    ->factory([FlysystemFileStorage::class, 'adapt'])
                    ->args([service($storage['service'])]);
            } else {
                $services->alias($id, $storage['service']);
            }
            $storages[$name] = service($id);

            $libraryId = 'byfareska_crud.files.library.' . $name;
            $library = $storage['library'] ?? $config['library'] ?? ($hasOrm ? 'doctrine' : 'storage');
            match ($library) {
                'doctrine' => $services->set($libraryId, DoctrineFileLibrary::class)->args([
                    service('doctrine'),
                    $config['entity'],
                    $name,
                    service(FileRecordFactory::class),
                    service(FileRecordMappers::class),
                    inline_service(RecordFields::class)
                        ->factory(RecordFields::fromConfig(...))
                        ->args([$config['entity_fields'] ?? []]),
                ]),
                'storage' => $services->set($libraryId, StorageFileLibrary::class)
                    ->args([service($id), $name, service('cache.app')->nullOnInvalid()])
                    // The sizes of images are no files of the library.
                    ->arg('$exclude', $images['enabled'] ? $images['directory'] : null),
                'none' => $services->set($libraryId, NoFileLibrary::class),
                default => $services->alias($libraryId, $library),
            };
            $doctrineLibrary = $doctrineLibrary || $library === 'doctrine';
            $libraries[$name] = service($libraryId);

            if ($storage['urls'] !== null) {
                $urls[$name] = service($storage['urls']);
            }
            if ($storage['signed_scope'] !== null) {
                $signedScopes[$name] = $storage['signed_scope'];
            }
            $settings[$name] = array_intersect_key(
                $storage,
                array_flip(['url', 'public_url', 'ttl', 'role', 'upload', 'offload']),
            ) + ['variants' => $this->variantStrategy($name, $storage, $images['enabled'])];
        }

        $services->set(FileStorages::class)
            ->args([$settings, service_locator($storages), $config['default_storage']]);
        $services->set(FileLibraries::class)->args([service_locator($libraries)]);

        if ($config['path']['generator'] !== null) {
            $services->alias(PathGenerator::class, $config['path']['generator']);
        } else {
            $services->set(ShardedPathGenerator::class)->args([
                $config['path']['levels'],
                $config['path']['width'],
                $config['path']['length'],
                $config['path']['keep_name'],
            ]);
            $services->alias(PathGenerator::class, ShardedPathGenerator::class);
        }

        $services->set(FileUploader::class)->arg('$maxSize', self::bytes($config['max_size']));
        $services->set(FileReferenceSigner::class)->arg('$secret', '%kernel.secret%');
        // The panel of signed addresses outside of a panel, of the storage, else of all, else default_scope.
        $services->set(ConfiguredSignedScopeResolver::class)
            ->args([$signedScopes, $config['signed_scope'] ?? $defaultScope]);
        $services->alias(SignedScopeResolver::class, ConfiguredSignedScopeResolver::class);
        $services->set(StorageFileUrls::class)
            ->arg('$own', service_locator($urls))
            ->arg('$router', service('router'));
        $services->alias(FileUrls::class, StorageFileUrls::class);
        $services->set(BrowserFiles::class)->arg('$router', service('router'));
        $services->set(FileDownload::class);
        $services->set(FilesController::class);

        // The entities of files, the index of their usages, and pruning.
        if ($doctrineLibrary && !$hasOrm) {
            throw new LogicException('The library "doctrine" of byfareska_crud.files needs Doctrine ORM.');
        }
        $services->set(FileRecordMappers::class);
        if ($config['record_factory'] !== null) {
            $services->alias(FileRecordFactory::class, $config['record_factory']);
        } else {
            $services->set(ConstructorFileRecordFactory::class);
            $services->alias(FileRecordFactory::class, ConstructorFileRecordFactory::class);
        }
        if ($doctrineLibrary) {
            $services->set(DoctrineFileRecordMapper::class)->arg('$class', $config['entity']);
        }
        $usages = $config['usages'] ?? ($hasOrm ? 'doctrine' : 'none');
        match ($usages) {
            'doctrine' => $hasOrm
                ? $services->set(DoctrineFileUsages::class)->arg('$doctrine', service('doctrine'))
                : throw new LogicException('The usages "doctrine" of byfareska_crud.files need Doctrine ORM.'),
            'none' => $services->set(NoFileUsages::class),
            default => null,
        };
        $services->alias(FileUsages::class, match ($usages) {
            'doctrine' => DoctrineFileUsages::class,
            'none' => NoFileUsages::class,
            default => $usages,
        });
        $services->set(SubmittedFiles::class);
        $services->set(FileUsageListener::class)
            ->tag('kernel.event_listener', ['event' => RecordSaved::class, 'method' => 'saved'])
            ->tag('kernel.event_listener', ['event' => RecordDeleted::class, 'method' => 'deleted']);
        $services->set(FileRemover::class);
        $container->parameters()->set('byfareska_crud.files.prune_after', $config['prune_after']);
        $services->set(PruneFilesCommand::class);
        $services->set(ReindexFilesCommand::class);

        if ($images['enabled']) {
            $this->loadImages($images, $services);
        }

        // The field, the window of the library, the values of lists.
        $services->set(CrudFileType::class);
        $services->set(FileTypeGuesser::class);
        $services->set(FileValueNormalizer::class);
        $services->set(FilesExtension::class);
        $services->set(FileLibrary::class);
        $services->set(RichTextFiles::class);
    }

    /**
     * The sizes of images (byfareska_crud.files.images): what makes them, the sizes, making them on upload, the
     * commands.
     *
     * @param array{resizer: string, directory: string, max_pixels: int, quality: int,
     *     variants: array<string, array{width: int|null, height: int|null, fit: string, format: string|null,
     *     quality: int|null, label: string|null}>} $config
     */
    private function loadImages(array $config, ServicesConfigurator $services): void
    {
        if (in_array($config['resizer'], ['auto', 'imagick', 'gd'], true)) {
            if (!class_exists(ImageManager::class)) {
                throw new LogicException(sprintf(
                    'byfareska_crud.files.images makes the sizes of images with intervention/image (resizer: %s): '
                    . 'composer require intervention/image - or name an ImageResizer of your own.',
                    $config['resizer'],
                ));
            }
            $services->set(InterventionImageResizer::class)->args([$config['resizer']]);
            $services->alias(ImageResizer::class, InterventionImageResizer::class);
        } else {
            $services->alias(ImageResizer::class, $config['resizer']);
        }

        $variants = [];
        foreach ($config['variants'] + ImageVariant::DEFAULTS as $name => $variant) {
            try {
                // A mistake of the configuration fails the build of the container, not the first image.
                ImageVariant::fromConfig((string) $name, $variant);
            } catch (InvalidArgumentException $invalid) {
                throw new LogicException(
                    'byfareska_crud.files.images.variants: ' . $invalid->getMessage(),
                    0,
                    $invalid,
                );
            }
            $variants[] = inline_service(ImageVariant::class)
                ->factory([ImageVariant::class, 'fromConfig'])
                ->args([(string) $name, $variant]);
        }
        $services->set(ImageVariants::class)->args([
            service(FileStorages::class),
            service(ImageResizer::class),
            $variants,
            $config['directory'],
            $config['max_pixels'],
            $config['quality'],
            service('logger')->nullOnInvalid(),
        ]);
        $services->set(ImageVariantsListener::class)
            ->tag('kernel.event_listener', ['event' => FileUploaded::class, 'method' => 'uploaded']);
        $services->set(ClearImageVariantsCommand::class);
        $services->set(GenerateImageVariantsCommand::class);
    }

    /**
     * When the images of a storage get their sizes: as it says, else on upload - unless its files have addresses of
     * another service, none at all, or are never uploaded through the panel.
     *
     * @param array{url: string, upload: bool, urls: string|null, variants?: string|null} $storage
     */
    private function variantStrategy(string $name, array $storage, bool $images): string
    {
        $strategy = $storage['variants'] ?? null;
        if (!$images) {
            if ($strategy !== null && $strategy !== VariantStrategy::None->value) {
                throw new LogicException(sprintf(
                    'The storage "%s" makes sizes of images ("variants: %s") with byfareska_crud.files.images enabled '
                    . 'only.',
                    $name,
                    $strategy,
                ));
            }

            return VariantStrategy::None->value;
        }

        $none = $storage['urls'] !== null || $storage['url'] === UrlMode::None->value || !$storage['upload'];

        return $strategy ?? ($none ? VariantStrategy::None->value : VariantStrategy::Eager->value);
    }

    /**
     * Bytes of a size of the configuration: 1048576, "512K", "10M", "1G"; null for anything else.
     */
    private static function bytes(mixed $size): ?int
    {
        if (is_int($size)) {
            return $size > 0 ? $size : null;
        }
        if (!is_string($size) || preg_match('/^\s*(\d+)\s*([kmg]?)b?\s*$/i', $size, $match) !== 1) {
            return null;
        }

        return (int) $match[1] * match (strtolower($match[2])) {
            'k' => 1024,
            'm' => 1024 ** 2,
            'g' => 1024 ** 3,
            default => 1,
        };
    }

    /**
     * The classes of a theme of the bundle by token: the array its classes.php returns.
     *
     * @return array<string, string>
     */
    private function themeClasses(string $path): array
    {
        $classes = require $path . '/' . Themes::CLASSES_FILE;
        if (!is_array($classes)) {
            throw new LogicException(sprintf('%s/%s returns no array.', $path, Themes::CLASSES_FILE));
        }

        $tokens = [];
        foreach ($classes as $token => $value) {
            if (!is_string($value)) {
                throw new LogicException(sprintf('%s/%s gives "%s" no classes.', $path, Themes::CLASSES_FILE, $token));
            }
            $tokens[(string) $token] = $value;
        }

        return $tokens;
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        // Whether the application names entries of its own (read before the configuration is merged with its
        // defaults): "auto" then loads them by the tool that is installed, else the prebuilt assets of the panel.
        $configs = $this->configsOf($builder, $this->extensionAlias);
        $builder->setParameter('byfareska_crud.entries_configured', array_any(
            $configs,
            static fn (array $raw): bool => array_key_exists('entries', $raw),
        ));

        // The table of the dashboard layouts, when they are kept by Doctrine.
        $storage = null;
        foreach ($configs as $config) {
            $dashboard = $config['dashboard'] ?? null;
            if (is_array($dashboard)) {
                $storage = $dashboard['storage'] ?? $storage;
            }
        }
        $mappings = [];
        if ($builder->hasExtension('doctrine') && in_array($storage, [null, 'doctrine'], true)) {
            $mappings['ByfareskaCrud'] = $this->mapping('Dashboard/Storage');
        }
        // The tables of files: only when files are enabled, and only those their configuration keeps in Doctrine.
        if ($builder->hasExtension('doctrine')) {
            $mappings += $this->fileMappings($configs);
        }
        if ($mappings !== []) {
            // Into the default entity manager of the application: a configuration of named managers would otherwise
            // get one more, named "default", for the tables alone.
            $manager = $this->defaultEntityManager($this->configsOf($builder, 'doctrine'));
            $orm = ['mappings' => $mappings];
            $builder->prependExtensionConfig('doctrine', ['orm' => $manager === null
                ? $orm
                : ['entity_managers' => [$manager => $orm]]]);
        }

        // The controllers and styles of the panel for AssetMapper (byfareska_crud.assets: importmap), under the name
        // npm gives them for Vite and Encore: @byfareska/crud.
        if ($this->isAssetMapperAvailable($builder)) {
            $builder->prependExtensionConfig('framework', ['asset_mapper' => ['paths' => [
                $this->getPath() . '/assets' => '@byfareska/crud',
            ]]]);
        }
    }

    /**
     * The configurations of an extension as written, those that are arrays: since symfony/dependency-injection 8.2 a
     * configuration may be any value the root of the extension's tree accepts.
     *
     * @return list<array<array-key, mixed>>
     */
    private function configsOf(ContainerBuilder $builder, string $extension): array
    {
        return array_values(array_filter($builder->getExtensionConfig($extension), is_array(...)));
    }

    /**
     * The mapping of the entities of a directory of src/ (attributes). No "alias": Doctrine ORM 3 has no aliases of
     * namespaces, and DoctrineBundle 3.4 deprecates the option.
     *
     * @return array{type: string, is_bundle: bool, dir: string, prefix: string}
     */
    private function mapping(string $directory): array
    {
        return [
            'type' => 'attribute',
            'is_bundle' => false,
            'dir' => $this->getPath() . '/src/' . $directory,
            'prefix' => 'Byfareska\\Crud\\' . str_replace('/', '\\', $directory),
        ];
    }

    /**
     * The mappings of the entities of files the configuration needs - none while files are not enabled: the parent of
     * the entities of a library (when a storage keeps its library in Doctrine), the bundle's entity of files (unless
     * the application names its own) and the index of usages (when it is Doctrine's).
     *
     * @param array<array<array-key, mixed>> $configs of byfareska_crud, as written
     * @return array<string, array{type: string, is_bundle: bool, dir: string, prefix: string}>
     */
    private function fileMappings(array $configs): array
    {
        $enabled = false;
        $library = null;
        $libraries = [];
        $entity = null;
        $usages = null;
        foreach ($configs as $config) {
            if (!array_key_exists('files', $config)) {
                continue;
            }
            $files = $config['files'];
            // As canBeEnabled() reads it: "files: ~" and a list of settings enable them, "enabled: false" does not.
            $enabled = is_array($files) ? ($files['enabled'] ?? true) !== false : $files !== false;
            if (!is_array($files)) {
                continue;
            }
            $library = is_string($files['library'] ?? null) ? $files['library'] : $library;
            $entity = is_string($files['entity'] ?? null) ? $files['entity'] : $entity;
            $usages = is_string($files['usages'] ?? null) ? $files['usages'] : $usages;
            foreach (is_array($files['storages'] ?? null) ? $files['storages'] : [] as $name => $storage) {
                $libraries[$name] = is_array($storage) && is_string($storage['library'] ?? null)
                    ? $storage['library']
                    : ($libraries[$name] ?? null);
            }
        }
        if (!$enabled) {
            return [];
        }

        $mappings = [];
        $library ??= 'doctrine';
        if (array_any($libraries, static fn (?string $own): bool => ($own ?? $library) === 'doctrine')) {
            $mappings['ByfareskaCrudFilesMapped'] = $this->mapping('Files/Doctrine/Mapped');
            if ($entity === null || $entity === CrudFileRecord::class) {
                $mappings['ByfareskaCrudFilesRecord'] = $this->mapping('Files/Doctrine/Record');
            }
        }
        if (($usages ?? 'doctrine') === 'doctrine') {
            $mappings['ByfareskaCrudFilesUsage'] = $this->mapping('Files/Doctrine/Usage');
        }

        return $mappings;
    }

    /**
     * Whether the application has AssetMapper: its own bundle since Symfony 8.2, a part of FrameworkBundle before. As
     * Symfony UX decides it; the configuration stays under "framework" either way.
     */
    private function isAssetMapperAvailable(ContainerBuilder $builder): bool
    {
        if (!interface_exists(AssetMapperInterface::class)) {
            return false;
        }
        $bundles = $builder->hasParameter('kernel.bundles_metadata')
            ? $builder->getParameter('kernel.bundles_metadata')
            : [];
        $framework = is_array($bundles) ? ($bundles['FrameworkBundle'] ?? null) : null;
        if (!is_array($framework) || !is_string($framework['path'] ?? null)) {
            return false;
        }

        return isset($bundles['AssetMapperBundle'])
            || is_file($framework['path'] . '/Resources/config/asset_mapper.php');
    }

    /**
     * The name of the default entity manager of a configuration of named ones ("entity_managers"); null for the
     * configuration of one manager.
     *
     * @param array<array<array-key, mixed>> $configs
     */
    private function defaultEntityManager(array $configs): ?string
    {
        $default = null;
        $first = null;
        foreach ($configs as $config) {
            $orm = $config['orm'] ?? null;
            if (!is_array($orm)) {
                continue;
            }
            if (isset($orm['default_entity_manager']) && is_string($orm['default_entity_manager'])) {
                $default = $orm['default_entity_manager'];
            }
            if (isset($orm['entity_managers']) && is_array($orm['entity_managers']) && $orm['entity_managers'] !== []) {
                $first ??= (string) array_key_first($orm['entity_managers']);
            }
        }

        return $first === null ? null : $default ?? $first;
    }

    public function getPath(): string
    {
        return dirname(__DIR__);
    }
}

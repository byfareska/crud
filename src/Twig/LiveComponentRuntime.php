<?php

declare(strict_types=1);

namespace Byfareska\Crud\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\UX\TwigComponent\ComponentFactory;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * The test crud_live_component: whether the component of that name is a live one (#[AsLiveComponent]). The templates
 * that render several components from one line - the sections of a details page, the widgets of a dashboard - give
 * those a "key", so that LiveComponent tells them apart (live-<line>-<key>): each is a component of its own there, and
 * LiveComponent counts the components of a line again from 0 for every such one, so without a key they all get the
 * same id. A plain Twig component is not given one: it would get it as an attribute, or as a property called so.
 */
final readonly class LiveComponentRuntime implements RuntimeExtensionInterface
{
    public function __construct(
        #[Autowire(service: 'ux.twig_component.component_factory')]
        private ComponentFactory $components,
    ) {
    }

    public function isLive(string $name): bool
    {
        return (bool) $this->components->metadataFor($name)->get('live', false);
    }
}

<?php

declare(strict_types=1);

namespace Byfareska\Crud\DependencyInjection;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Resource\CrudRegistry;
use LogicException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * A panel the configuration names - byfareska_crud.default_scope, files.signed_scope, the signed_scope of a storage -
 * is one there is: of byfareska_crud.scopes, or one an #[AsCrud] resource is in. A typo would leave every link and
 * signed address of a worker or an e-mail of no panel, silently. After CollectCrudDeclarationsPass, which finds the
 * resources.
 */
final class ScopeNamesPass implements CompilerPassInterface
{
    /** The panels named, by the key of the configuration naming them ("files.storages.staff.signed_scope"). */
    public const string PARAMETER = 'byfareska_crud.named_scopes';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter(self::PARAMETER)) {
            return;
        }
        $named = $container->getParameter(self::PARAMETER);
        if (!is_array($named) || $named === []) {
            return;
        }

        $scopes = $container->hasParameter('byfareska_crud.scopes')
            ? $container->getParameter('byfareska_crud.scopes')
            : [];
        $known = is_array($scopes) ? array_map(strval(...), array_keys($scopes)) : [];
        $resources = $container->hasDefinition(CrudRegistry::class)
            ? $container->getDefinition(CrudRegistry::class)->getArguments()['$resources'] ?? []
            : [];
        foreach (is_array($resources) ? $resources : [] as $class) {
            $reflection = is_string($class) ? $container->getReflectionClass($class, false) : null;
            foreach ($reflection?->getAttributes(AsCrud::class) ?? [] as $attribute) {
                $known[] = $attribute->newInstance()->scope;
            }
        }

        foreach ($named as $key => $scope) {
            if (!in_array($scope, $known, true)) {
                throw new LogicException(sprintf(
                    'byfareska_crud.%s: "%s" is no panel - not in byfareska_crud.scopes nor the scope of a resource '
                    . '(the panels: %s). Configure it under byfareska_crud.scopes.',
                    $key,
                    is_scalar($scope) ? (string) $scope : get_debug_type($scope),
                    implode(', ', array_unique($known)) ?: 'none',
                ));
            }
        }
    }
}

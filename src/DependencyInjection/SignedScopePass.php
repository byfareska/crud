<?php

declare(strict_types=1);

namespace Byfareska\Crud\DependencyInjection;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Resource\CrudRegistry;
use LogicException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * A panel named by byfareska_crud.files.signed_scope (or by the signed_scope of a storage) is one there is: of
 * byfareska_crud.scopes, or one an #[AsCrud] resource is in. A typo would leave every signed address of a worker or
 * an e-mail null, silently. After CollectCrudDeclarationsPass, which finds the resources.
 */
final class SignedScopePass implements CompilerPassInterface
{
    public const string PARAMETER = 'byfareska_crud.files.signed_scopes';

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

        foreach ($named as $scope) {
            if (!in_array($scope, $known, true)) {
                throw new LogicException(sprintf(
                    'byfareska_crud.files: the signed_scope "%s" is no panel - not in byfareska_crud.scopes nor the '
                    . 'scope of a resource (the panels: %s). Configure it under byfareska_crud.scopes.',
                    is_scalar($scope) ? (string) $scope : get_debug_type($scope),
                    implode(', ', array_unique($known)) ?: 'none',
                ));
            }
        }
    }
}

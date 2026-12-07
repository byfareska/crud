<?php

declare(strict_types=1);

namespace Byfareska\Crud\Security;

use Byfareska\Crud\Files\FileReference;
use Byfareska\Crud\Files\FileUrls;
use InvalidArgumentException;
use Stringable;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PropertyAccess\Exception\AccessException;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Impersonate\ImpersonateUrlGenerator;
use Symfony\Component\Security\Http\Logout\LogoutUrlGenerator;

/**
 * The {@see PanelAccount} of Symfony Security: the user of the token. A firewall without "logout" (a single sign-on,
 * a token in a header) has no way to sign out, and the menu offers none - rather than every page failing to make
 * its address. The address of signing out carries the CSRF token of the firewall's own "logout" settings. The picture
 * is the property of the user byfareska_crud.account.avatar names, when it has it.
 */
final readonly class SecurityPanelAccount implements PanelAccount
{
    /** The size of an image an avatar kept as a file is shown in (byfareska_crud.files.images), when there is one. */
    public const string AVATAR_SIZE = 'thumbnail';

    public function __construct(
        private Security $security,
        #[Autowire(service: 'security.logout_url_generator')]
        private ?LogoutUrlGenerator $logoutUrls = null,
        #[Autowire(service: 'security.impersonate_url_generator')]
        private ?ImpersonateUrlGenerator $impersonation = null,
        #[Autowire(param: 'byfareska_crud.account.avatar')]
        private ?string $avatar = 'avatar',
        // The addresses of files, when byfareska_crud.files is enabled: of an avatar kept as a reference.
        private ?FileUrls $files = null,
        private ?PropertyAccessorInterface $properties = null,
    ) {
    }

    public function user(): ?object
    {
        return $this->security->getUser();
    }

    public function name(): ?string
    {
        $user = $this->security->getUser();
        if (!$user instanceof UserInterface) {
            return null;
        }

        return $user instanceof Stringable ? (string) $user : $user->getUserIdentifier();
    }

    public function avatarUrl(): ?string
    {
        $user = $this->security->getUser();
        if (!$user instanceof UserInterface || $this->avatar === null) {
            return null;
        }
        $properties = $this->properties ?? PropertyAccess::createPropertyAccessor();
        try {
            $avatar = $properties->isReadable($user, $this->avatar)
                ? $properties->getValue($user, $this->avatar)
                : null;
        } catch (AccessException) {
            // A typed property not set yet.
            return null;
        }
        if (!is_string($avatar) && !$avatar instanceof Stringable || (string) $avatar === '') {
            return null;
        }
        // A file of byfareska_crud.files ("public://ab/cd/x7k2.jpg") is at its address, none without files; any other
        // text is an address ("/images/ann.png", "https://...").
        $reference = $avatar instanceof FileReference ? $avatar : FileReference::tryParse((string) $avatar);

        return $reference instanceof FileReference && !$reference->isExternal()
            ? $this->files?->url($reference, self::AVATAR_SIZE)
            : (string) $avatar;
    }

    public function identifier(): ?string
    {
        return $this->security->getUser()?->getUserIdentifier();
    }

    public function logoutUrl(): ?string
    {
        if (!$this->security->getUser() instanceof UserInterface || !$this->logoutUrls instanceof LogoutUrlGenerator) {
            return null;
        }

        try {
            return $this->logoutUrls->getLogoutPath();
        } catch (InvalidArgumentException) {
            // No "logout" on the firewall of the request.
            return null;
        }
    }

    public function impersonationExitUrl(): ?string
    {
        if (
            !$this->impersonation instanceof ImpersonateUrlGenerator
            || !$this->security->isGranted('IS_IMPERSONATOR')
        ) {
            return null;
        }

        // Empty when the firewall has no "switch_user".
        $exit = $this->impersonation->generateExitPath();

        return $exit === '' ? null : $exit;
    }
}

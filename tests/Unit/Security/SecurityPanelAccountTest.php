<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Security;

use Byfareska\Crud\Files\FileReference;
use Byfareska\Crud\Files\FileUrls;
use Byfareska\Crud\Security\NoPanelAccount;
use Byfareska\Crud\Security\SecurityPanelAccount;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The picture of the one signed in: the property of the user byfareska_crud.account.avatar names - an address, or a
 * file of byfareska_crud.files at the address of its thumbnail.
 */
final class SecurityPanelAccountTest extends TestCase
{
    public function testAnAddress(): void
    {
        self::assertSame('/images/ann.png', $this->account($this->user('/images/ann.png'))->avatarUrl());
        self::assertSame(
            'https://example.com/ann.png',
            $this->account($this->user('https://example.com/ann.png'), $this->files())->avatarUrl(),
        );
    }

    public function testAFileIsAtTheAddressOfItsThumbnail(): void
    {
        $files = $this->files();

        self::assertSame(
            '/media/thumbnail/ab/ann.png',
            $this->account($this->user('public://ab/ann.png'), $files)->avatarUrl(),
        );
        self::assertSame(
            '/media/thumbnail/ab/ann.png',
            $this->account($this->user(FileReference::parse('public://ab/ann.png')), $files)->avatarUrl(),
        );
        self::assertNull($this->account($this->user('public://ab/ann.png'))->avatarUrl(), 'No files: no address.');
    }

    public function testNoneWithoutIt(): void
    {
        self::assertNull($this->account($this->user(null))->avatarUrl());
        self::assertNull($this->account($this->user(''))->avatarUrl());
        self::assertNull($this->account(new InMemoryUser('ann', null))->avatarUrl(), 'No such property.');
        self::assertNull($this->account(null)->avatarUrl(), 'Nobody signed in.');
        self::assertNull(new NoPanelAccount()->avatarUrl());
    }

    public function testThePropertyConfigured(): void
    {
        $user = new class implements UserInterface {
            public string $photo = '/images/ann.png';

            public function getUserIdentifier(): string
            {
                return 'ann';
            }

            public function getRoles(): array
            {
                return [];
            }

            public function eraseCredentials(): void
            {
            }
        };

        self::assertSame('/images/ann.png', $this->account($user, avatar: 'photo')->avatarUrl());
        self::assertNull($this->account($user, avatar: null)->avatarUrl(), 'None.');
    }

    private function user(string|FileReference|null $avatar): UserInterface
    {
        return new readonly class ($avatar) implements UserInterface {
            public function __construct(private string|FileReference|null $avatar)
            {
            }

            public function getAvatar(): string|FileReference|null
            {
                return $this->avatar;
            }

            public function getUserIdentifier(): string
            {
                return 'ann';
            }

            public function getRoles(): array
            {
                return [];
            }

            public function eraseCredentials(): void
            {
            }
        };
    }

    private function files(): FileUrls
    {
        return new class implements FileUrls {
            public function url(FileReference $reference, ?string $variant = null): string
            {
                return $reference->isExternal()
                    ? (string) $reference
                    : '/media/' . ($variant !== null ? $variant . '/' : '') . $reference->path;
            }

            public function referenceOf(string $url): ?FileReference
            {
                return null;
            }
        };
    }

    private function account(
        ?UserInterface $user,
        ?FileUrls $files = null,
        ?string $avatar = 'avatar',
    ): SecurityPanelAccount {
        $security = $this->createStub(Security::class);
        $security->method('getUser')->willReturn($user);

        return new SecurityPanelAccount($security, avatar: $avatar, files: $files);
    }
}

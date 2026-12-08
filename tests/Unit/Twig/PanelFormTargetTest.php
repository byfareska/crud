<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Unit\Twig;

use Byfareska\Crud\Twig\PanelExtension;
use PHPUnit\Framework\TestCase;

/**
 * crud_form_target(): the logout of the user menu POSTs to the address without its query, the CSRF token of the
 * firewall a field of the form - where a double-submit CSRF script finds it - whatever the firewall calls it.
 */
final class PanelFormTargetTest extends TestCase
{
    public function testTheTokenOfTheLogoutIsAField(): void
    {
        self::assertSame(
            ['action' => '/admin/logout', 'fields' => [['name' => '_csrf_token', 'value' => 'csrf-token']]],
            PanelExtension::formTarget('/admin/logout?_csrf_token=csrf-token'),
        );
    }

    public function testEveryParameterOfAnyNameIsAFieldDecoded(): void
    {
        self::assertSame(
            [
                'action' => 'https://example.com/sign-out#top',
                'fields' => [
                    ['name' => 'logout[token]', 'value' => 'a+b/c=='],
                    ['name' => 'next', 'value' => '/a b'],
                    ['name' => 'next', 'value' => ''],
                    ['name' => 'flag', 'value' => ''],
                ],
            ],
            PanelExtension::formTarget(
                'https://example.com/sign-out?logout%5Btoken%5D=a%2Bb%2Fc%3D%3D&next=%2Fa+b&&next=&flag&=x#top',
            ),
        );
    }

    public function testAnAddressWithoutAQuery(): void
    {
        self::assertSame(['action' => '/logout', 'fields' => []], PanelExtension::formTarget('/logout'));
        self::assertSame(['action' => '/logout', 'fields' => []], PanelExtension::formTarget('/logout?'));
    }
}

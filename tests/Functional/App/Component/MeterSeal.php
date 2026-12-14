<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Component;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** A plain (not live) section under the details of a meter (MeterSections). */
#[AsTwigComponent('App:MeterSeal', template: 'components/App/MeterSeal.html.twig')]
final class MeterSeal
{
    /** The id of the meter, as in the address. */
    public string $id = '';
}

<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Component;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/** A live section under the details of a meter (MeterSections). */
#[AsLiveComponent('App:MeterReadings', template: 'components/App/MeterReadings.html.twig')]
final class MeterReadings
{
    use DefaultActionTrait;

    /** The id of the meter, as in the address. */
    #[LiveProp]
    public string $id = '';
}

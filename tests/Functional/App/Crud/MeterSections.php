<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Crud;

use Byfareska\Crud\Attribute\AsCrudDetailsSection;

/**
 * Two live sections and a plain one under the details of a meter, on the page or placed by its layout.
 */
#[AsCrudDetailsSection('meter', 'readings', 'App:MeterReadings')]
#[AsCrudDetailsSection('meter', 'seal', 'App:MeterSeal')]
#[AsCrudDetailsSection('meter', 'faults', 'App:MeterFaults')]
#[AsCrudDetailsSection('placed_meter', 'readings', 'App:MeterReadings')]
#[AsCrudDetailsSection('placed_meter', 'seal', 'App:MeterSeal')]
#[AsCrudDetailsSection('placed_meter', 'faults', 'App:MeterFaults')]
final class MeterSections
{
}

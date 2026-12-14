<?php

declare(strict_types=1);

namespace Byfareska\Crud\Tests\Functional\App\Entity;

use Byfareska\Crud\Attribute\AsCrud;
use Byfareska\Crud\Driver\Doctrine\DoctrineSource;
use Doctrine\ORM\Mapping as ORM;

/**
 * A meter, whose details other parts of the application add sections to (MeterSections): under the details as they
 * come ("meter"), or placed by the layout of the details ("placed_meter").
 */
#[ORM\Entity]
#[AsCrud(
    name: 'meter',
    path: '/meters',
    icon: 'speedometer',
    source: new DoctrineSource(Meter::class),
    columns: ['serial'],
    details: ['serial'],
)]
#[AsCrud(
    name: 'placed_meter',
    path: '/placed-meters',
    icon: 'speedometer',
    source: new DoctrineSource(Meter::class),
    columns: ['serial'],
    details: ['serial'],
    detailsLayout: ['serial', 'readings', 'seal', 'faults'],
)]
class Meter
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    public function __construct(
        #[ORM\Column]
        public string $serial,
    ) {
    }
}

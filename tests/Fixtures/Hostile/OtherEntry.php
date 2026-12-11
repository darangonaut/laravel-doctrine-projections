<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Fixtures\Hostile;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class OtherEntry extends SpecialEntry {}

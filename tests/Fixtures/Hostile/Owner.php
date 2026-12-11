<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Fixtures\Hostile;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'owners')]
class Owner
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: "i'd", type: 'integer')]
    public ?int $id = null;

    /** @var Collection<int, Entry> */
    #[ORM\OneToMany(targetEntity: Entry::class, mappedBy: 'owner')]
    #[ORM\OrderBy(['quote' => 'DESC'])]
    public Collection $entries;

    public function __construct()
    {
        $this->entries = new ArrayCollection;
    }
}

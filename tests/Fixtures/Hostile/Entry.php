<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Fixtures\Hostile;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Every name the generator writes into PHP source, spelled so that pasting
 * it between single quotes breaks the file or runs code: a quote, a
 * backslash, a `$` and a docblock terminator.
 */
#[ORM\Entity]
#[ORM\Table(name: "it's\\entries")]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: "k'ind", type: 'string')]
#[ORM\DiscriminatorMap(['plain' => Entry::class, "it's" => SpecialEntry::class, "o\\'ne" => OtherEntry::class])]
class Entry
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: "i'd", type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(name: "o'clock", type: 'integer')]
    public int $quote = 0;

    #[ORM\Column(name: 'back\\slash\\', type: 'boolean')]
    public bool $slash = false;

    #[ORM\Column(name: '{$dollar}', type: 'float')]
    public float $dollar = 0.0;

    #[ORM\Column(name: "x */ \\exit(1); /* '); \\exit(1); ('", type: 'json')]
    public array $breakout = [];

    #[ORM\ManyToOne(targetEntity: Owner::class, inversedBy: 'entries')]
    #[ORM\JoinColumn(name: "own'er_id", referencedColumnName: "i'd")]
    public ?Owner $owner = null;

    /** @var Collection<int, Label> */
    #[ORM\ManyToMany(targetEntity: Label::class)]
    #[ORM\JoinTable(name: "entry's_labels")]
    #[ORM\JoinColumn(name: "ent'ry_id", referencedColumnName: "i'd")]
    #[ORM\InverseJoinColumn(name: 'la\\bel_id', referencedColumnName: 'id')]
    public Collection $labels;

    public function __construct()
    {
        $this->labels = new ArrayCollection;
    }
}

<?php

declare(strict_types=1);

namespace Darangonaut\DoctrineProjections\Tests\Fixtures\Commented;

use Doctrine\ORM\Mapping as ORM;

/**
 * SQLite writes a column comment inline as `--comment` plus a newline, so
 * this entity's CREATE TABLE is several lines long.
 */
#[ORM\Entity]
#[ORM\Table(name: 'notes')]
class Note
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    public ?int $id = null;

    #[ORM\Column(type: 'string', options: ['comment' => "what the note says\nSQL);\nexit(1);"])]
    public string $body = '';
}

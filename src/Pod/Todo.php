<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Pod;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'todos')]
final class Todo
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    #[ORM\Column]
    public bool $done = false;

    public function __construct(
        #[ORM\Column(length: 200)]
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        public string $text,
    ) {
    }
}

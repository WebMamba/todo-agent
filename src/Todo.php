<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent;

use Symfony\Component\Validator\Constraints as Assert;

final class Todo
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        public string $text,
        public bool $done = false,
    ) {
    }
}

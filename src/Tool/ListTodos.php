<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Crew\Pod\Pod;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use Twig\Environment;
use WebMamba\TodoAgent\Pod\Todo;

#[AsTool('list_todos', 'Gives the to-do list as it is now, as HTML: each item has its id in data-id, and a checked box is an item done.')]
final readonly class ListTodos
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    public function __invoke(Pod $pod): string
    {
        return trim($this->twig->render('@TodoAgent/list.html.twig', ['todos' => $pod->getRepository(Todo::class)->findBy([], ['id' => 'ASC'])]));
    }
}

<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use Twig\Environment;
use WebMamba\TodoAgent\TodoList;

#[AsTool('list_todos', 'Gives the to-do list as it is now, numbered, as HTML: a checked box is an item done.')]
final readonly class ListTodos
{
    public function __construct(
        private Environment $twig,
    ) {
    }

    public function __invoke(TodoList $todos): string
    {
        return trim($this->twig->render('@TodoAgent/list.html.twig', ['todos' => $todos]));
    }
}

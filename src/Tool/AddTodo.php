<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\TodoList;

#[AsTool('add_todo', 'Adds an item at the end of the to-do list.')]
final readonly class AddTodo
{
    /**
     * @param string $text what there is to do, in a few words
     */
    public function __invoke(string $text, TodoList $todos): string
    {
        $number = $todos->add($text);

        return \sprintf('Added item %d: "%s".', $number, trim($text));
    }
}

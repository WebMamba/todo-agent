<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\TodoList;

#[AsTool('check_todo', 'Ticks an item of the to-do list off, or unticks it.')]
final readonly class CheckTodo
{
    /**
     * @param int  $number the item's number in the list, from 1
     * @param bool $done   false to untick the item
     */
    public function __invoke(int $number, TodoList $todos, bool $done = true): string
    {
        $todo = $todos->item($number);
        if (null === $todo) {
            return $todos->missing($number);
        }

        $todo->done = $done;

        return \sprintf('%s item %d: "%s".', $done ? 'Ticked off' : 'Unticked', $number, $todo->text);
    }
}

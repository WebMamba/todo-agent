<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Crew\Pod\Pod;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\Pod\Todo;

#[AsTool('check_todo', 'Ticks an item of the to-do list off, or unticks it.')]
final readonly class CheckTodo
{
    /**
     * @param int  $id   the item's id, its data-id in the list
     * @param bool $done false to untick the item
     */
    public function __invoke(int $id, Pod $pod, bool $done = true): string
    {
        $todo = $pod->find(Todo::class, $id);
        if (null === $todo) {
            return \sprintf('There is no item %d on the to-do list: read it again.', $id);
        }

        $todo->done = $done;

        return \sprintf('%s "%s".', $done ? 'Ticked off' : 'Unticked', $todo->text);
    }
}

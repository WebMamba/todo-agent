<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Crew\Interrupt\Answer;
use Crew\Interrupt\InterruptingTool;
use Crew\Pod\Pods;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\TodoList;

#[AsTool('remove_todo', 'Removes an item from the to-do list. The user is always asked to confirm first: call it directly, do not ask in text before.')]
final readonly class RemoveTodo implements InterruptingTool
{
    public function __construct(
        private Pods $pods,
    ) {
    }

    /**
     * @param int $number the item's number in the list, from 1
     */
    public function __invoke(int $number, TodoList $todos): string
    {
        return $todos->missing($number);
    }

    public function interrupt(string $tool, array $arguments): ?string
    {
        $number = \is_int($arguments['number'] ?? null) ? $arguments['number'] : 0;
        $todo = $this->pods->load(TodoList::class)->item($number);

        return null === $todo ? null : \sprintf('Remove item %d, "%s", from the to-do list?', $number, $todo->text);
    }

    public function resume(string $tool, array $arguments, Answer $answer): string
    {
        if (!\is_array($answer->payload) || true !== ($answer->payload['approved'] ?? false)) {
            return 'The user kept the item: nothing was removed.';
        }

        $number = \is_int($arguments['number'] ?? null) ? $arguments['number'] : 0;
        $todos = $this->pods->load(TodoList::class);
        $todo = $todos->remove($number);
        if (null === $todo) {
            return $todos->missing($number);
        }

        $this->pods->keep($todos);

        return \sprintf('Removed item %d: "%s".', $number, $todo->text);
    }
}

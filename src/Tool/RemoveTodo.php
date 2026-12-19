<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Crew\Interrupt\Answer;
use Crew\Interrupt\InterruptingTool;
use Crew\Pod\Pod;
use Crew\Pod\Pods;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\Pod\Todo;

#[AsTool('remove_todo', 'Removes an item from the to-do list. The user is always asked to confirm first: call it directly, do not ask in text before.')]
final readonly class RemoveTodo implements InterruptingTool
{
    public function __construct(
        private Pods $pods,
    ) {
    }

    /**
     * @param int $id the item's id, its data-id in the list
     */
    public function __invoke(int $id, Pod $pod): string
    {
        return \sprintf('There is no item %d on the to-do list: read it again.', $id);
    }

    public function interrupt(string $tool, array $arguments): ?string
    {
        $todo = $this->pods->of('todo')->find(Todo::class, self::idIn($arguments));

        return null === $todo ? null : \sprintf('Remove "%s" from the to-do list?', $todo->text);
    }

    public function resume(string $tool, array $arguments, Answer $answer): string
    {
        if (!\is_array($answer->payload) || true !== ($answer->payload['approved'] ?? false)) {
            return 'The user kept the item: nothing was removed.';
        }

        $pod = $this->pods->of('todo');
        $todo = $pod->find(Todo::class, self::idIn($arguments));
        if (null === $todo) {
            return 'The item was removed before the user answered.';
        }

        $pod->remove($todo);
        $this->pods->keep($pod);

        return \sprintf('Removed "%s".', $todo->text);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private static function idIn(array $arguments): int
    {
        return \is_int($arguments['id'] ?? null) ? $arguments['id'] : 0;
    }
}

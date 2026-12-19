<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Crew\Interrupt\Answer;
use Crew\Interrupt\InterruptingTool;
use Crew\Pod\Pods;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\TodoList;

#[AsTool('remove_todo', 'Removes an item from the to-do list, named by its number and its text as the list shows them. The user is always asked to confirm first: call it directly, do not ask in text before.')]
final readonly class RemoveTodo implements InterruptingTool
{
    public function __construct(
        private Pods $pods,
    ) {
    }

    /**
     * @param int    $number the item's number in the list, from 1
     * @param string $text   the item's text, as the list shows it
     */
    public function __invoke(int $number, string $text, TodoList $todos): string
    {
        $todo = $todos->item($number);

        return null === $todo ? $todos->missing($number) : \sprintf('Item %d is "%s", not "%s": read the list again. Nothing was removed.', $number, $todo->text, $text);
    }

    public function interrupt(string $tool, array $arguments): ?string
    {
        [$number, $text] = self::itemIn($arguments);
        $todo = $this->pods->load(TodoList::class)->item($number);

        return null === $todo || $todo->text !== $text ? null : \sprintf('Remove item %d, "%s", from the to-do list?', $number, $todo->text);
    }

    public function resume(string $tool, array $arguments, Answer $answer): string
    {
        if (!\is_array($answer->payload) || true !== ($answer->payload['approved'] ?? false)) {
            return 'The user kept the item: nothing was removed.';
        }

        [$number, $text] = self::itemIn($arguments);
        $todos = $this->pods->load(TodoList::class);
        if ($todos->item($number)?->text !== $text) {
            return \sprintf('The list changed before the user answered: item %d is no longer "%s". Nothing was removed.', $number, $text);
        }

        $todos->remove($number);
        $this->pods->keep($todos);

        return \sprintf('Removed item %d: "%s".', $number, $text);
    }

    /**
     * @param array<string, mixed> $arguments
     *
     * @return array{int, string}
     */
    private static function itemIn(array $arguments): array
    {
        return [\is_int($arguments['number'] ?? null) ? $arguments['number'] : 0, \is_string($arguments['text'] ?? null) ? $arguments['text'] : ''];
    }
}

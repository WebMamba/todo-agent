<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent;

use Symfony\Component\Validator\Constraints as Assert;

final class TodoList
{
    /**
     * @param list<Todo> $items
     */
    public function __construct(
        #[Assert\Valid]
        public array $items = [],
    ) {
    }

    public function add(string $text): int
    {
        $this->items[] = new Todo(trim($text));

        return \count($this->items);
    }

    public function item(int $number): ?Todo
    {
        return $this->items[$number - 1] ?? null;
    }

    public function remove(int $number): ?Todo
    {
        $todo = $this->item($number);
        if (null !== $todo) {
            array_splice($this->items, $number - 1, 1);
        }

        return $todo;
    }

    public function missing(int $number): string
    {
        return \sprintf('There is no item %d: the list has %d.', $number, \count($this->items));
    }
}

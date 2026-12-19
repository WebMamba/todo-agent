<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tool;

use Crew\Pod\Pod;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;
use WebMamba\TodoAgent\Pod\Todo;

#[AsTool('add_todo', 'Adds an item at the end of the to-do list.')]
final readonly class AddTodo
{
    /**
     * @param string $text what there is to do, in a few words
     */
    public function __invoke(string $text, Pod $pod): string
    {
        $pod->persist(new Todo(trim($text)));

        return \sprintf('Added "%s".', trim($text));
    }
}

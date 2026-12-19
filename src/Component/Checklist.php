<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Component;

use Crew\Pod\Pods;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use WebMamba\TodoAgent\TodoList;

#[AsLiveComponent('TodoAgent:Checklist', template: '@TodoAgent/components/Checklist.html.twig')]
final class Checklist
{
    use DefaultActionTrait;

    public function __construct(
        private readonly Pods $pods,
    ) {
    }

    public function getTodos(): TodoList
    {
        return $this->pods->load(TodoList::class);
    }
}

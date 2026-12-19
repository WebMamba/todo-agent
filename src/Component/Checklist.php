<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Component;

use Crew\Pod\Pods;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use WebMamba\TodoAgent\Pod\Todo;

#[AsLiveComponent('TodoAgent:Checklist', template: '@TodoAgent/components/Checklist.html.twig')]
final class Checklist
{
    use DefaultActionTrait;

    public function __construct(
        private readonly Pods $pods,
    ) {
    }

    /**
     * @return list<Todo>
     */
    public function getTodos(): array
    {
        return $this->pods->of('todo')->getRepository(Todo::class)->findBy([], ['id' => 'ASC']);
    }
}

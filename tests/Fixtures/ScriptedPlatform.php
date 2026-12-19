<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tests\Fixtures;

use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\ModelCatalog\InMemoryModelCatalog;
use Symfony\AI\Platform\Platform;
use Symfony\AI\Platform\Result\Stream\Delta\DeltaInterface;
use Symfony\AI\Platform\Result\StreamResult;
use Symfony\AI\Platform\Test\MockPlatformFactory;

final class ScriptedPlatform
{
    /**
     * @var list<list<DeltaInterface>>
     */
    public static array $rounds = [];

    /**
     * @var list<array{input: mixed, options: array<mixed>}>
     */
    public static array $calls = [];

    public static function create(): Platform
    {
        return MockPlatformFactory::createPlatform(static function (mixed $model, mixed $input, array $options): StreamResult {
            self::$calls[] = ['input' => $input, 'options' => $options];
            $deltas = array_shift(self::$rounds) ?? [];

            return new StreamResult((static fn (): \Generator => yield from $deltas)());
        }, new InMemoryModelCatalog(['mock-default' => ['class' => Model::class, 'capabilities' => []]]));
    }
}

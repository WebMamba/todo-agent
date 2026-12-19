<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
        ->load('WebMamba\\TodoAgent\\', '../src/')
            ->exclude([
                '../src/TodoAgentBundle.php',
                '../src/Todo.php',
                '../src/TodoList.php',
            ]);
};

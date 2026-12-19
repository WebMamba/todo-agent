<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class TodoAgentBundle extends AbstractBundle
{
    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->prependExtensionConfig('crew_harness', ['agent_packages' => [\dirname(__DIR__).'/agents']]);
        $builder->prependExtensionConfig('framework', [
            'asset_mapper' => ['paths' => [\dirname(__DIR__).'/assets/src' => '@webmamba/todo-agent']],
        ]);
    }
}

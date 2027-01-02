<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tests;

use Crew\Chat\CrewChatBundle;
use Crew\Cockpit\CrewCockpitBundle;
use Crew\Conversation\CrewConversationBundle;
use Crew\HarnessBundle\CrewHarnessBundle;
use Crew\Interrupt\CrewInterruptBundle;
use Crew\Pod\CrewPodBundle;
use Crew\State\CrewStateBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Psr\Log\NullLogger;
use Symfony\AI\Agent\Bridge\Doctrine\DoctrineDbalMessageStore;
use Symfony\AI\Platform\Platform;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;
use WebMamba\TodoAgent\Tests\Fixtures\ScriptedPlatform;
use WebMamba\TodoAgent\TodoAgentBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new StimulusBundle();
        yield new TwigComponentBundle();
        yield new LiveComponentBundle();
        yield new DoctrineBundle();
        yield new CrewHarnessBundle();
        yield new CrewConversationBundle();
        yield new CrewStateBundle();
        yield new CrewInterruptBundle();
        yield new CrewPodBundle();
        yield new CrewChatBundle();
        yield new CrewCockpitBundle();
        yield new TodoAgentBundle();
    }

    public function getProjectDir(): string
    {
        return __DIR__;
    }

    public function getCacheDir(): string
    {
        return $this->varDir().'/cache';
    }

    public function getLogDir(): string
    {
        return $this->varDir().'/log';
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'test' => true,
            'secret' => 'test',
            'http_method_override' => false,
            'asset_mapper' => ['paths' => [__DIR__.'/Fixtures' => ''], 'importmap_path' => __DIR__.'/Fixtures/importmap.php'],
        ]);
        $container->extension('twig_component', ['anonymous_template_directory' => 'components/']);
        $container->extension('crew_pod', ['directory' => self::pods()]);
        $container->extension('crew_harness', [
            'agents' => [__DIR__.'/Fixtures/agents'],
            'platform' => 'test.platform',
            'model' => 'mock-default',
            'message_store' => 'test.message_store',
        ]);
        $container->extension('doctrine', [
            'dbal' => ['url' => 'sqlite:///:memory:'],
            'orm' => [],
        ]);

        $services = $container->services()->defaults()->autowire()->autoconfigure();
        $services->set('logger', NullLogger::class);
        $services->set('test.platform', Platform::class)->factory([ScriptedPlatform::class, 'create']);
        $services->set('test.message_store', DoctrineDbalMessageStore::class)->autowire(false)->args(['messages', service('doctrine.dbal.default_connection')])->public();
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(__DIR__.'/../vendor/webmamba/crew-cockpit/config/routes.php');
        $routes->import(__DIR__.'/../vendor/webmamba/crew-harness-bundle/config/routes.php');
        $routes->import(__DIR__.'/../vendor/webmamba/crew-conversation/config/routes.php');
        $routes->import(__DIR__.'/../vendor/symfony/ux-live-component/config/routes.php')->prefix('/_components');
    }

    public static function pods(): string
    {
        return sys_get_temp_dir().'/todo-agent/pods';
    }

    private function varDir(): string
    {
        return sys_get_temp_dir().'/todo-agent/'.hash('xxh3', (string) (new \ReflectionClass(Kernel::class))->getFileName());
    }
}

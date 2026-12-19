<?php

declare(strict_types=1);

namespace WebMamba\TodoAgent\Tests;

use Crew\Harness\Agent\AgentRegistry;
use Crew\Harness\Event\RunFinished;
use Crew\Harness\Harness;
use Crew\Harness\RunInput;
use Crew\Interrupt\Interrupt;
use Crew\Pod\Pods;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Metadata\Metadata;
use Symfony\AI\Platform\Result\Stream\Delta\DeltaInterface;
use Symfony\AI\Platform\Result\Stream\Delta\TextDelta;
use Symfony\AI\Platform\Result\Stream\Delta\ToolCallComplete;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;
use WebMamba\TodoAgent\Tests\Fixtures\ScriptedPlatform;
use WebMamba\TodoAgent\TodoList;

final class TodoAgentTest extends WebTestCase
{
    private KernelBrowser $client;

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    protected function setUp(): void
    {
        (new Filesystem())->remove(TestKernel::pods());
        $this->client = static::createClient();
        $this->client->disableReboot();
        (new CommandTester((new Application(self::$kernel ?? throw new \LogicException('No kernel.')))->find('crew:setup')))->execute([]);
        ScriptedPlatform::$rounds = [];
        ScriptedPlatform::$calls = [];
    }

    public function testCrewFindsToDoInItsPackageWithItsPodAndItsAvatar(): void
    {
        $agents = self::getContainer()->get(AgentRegistry::class);
        self::assertInstanceOf(AgentRegistry::class, $agents);

        self::assertSame('To-do', $agents->find('todo')?->name);
        self::assertFileExists(\dirname(__DIR__).'/assets/src/icon.svg');
    }

    public function testToDoAddsAndTicksOffItemsInItsPodWithNoQuestion(): void
    {
        $asked = $this->ask('todo', Uuid::v7(), 'Buy rope and call the harbour; I bought the rope.', [
            $this->calls(['add_todo', ['text' => 'Buy rope']], ['add_todo', ['text' => 'Call the harbour']]),
            $this->calls(['check_todo', ['number' => 1]]),
            [new TextDelta('Done.')],
        ]);

        self::assertSame([], $asked);
        self::assertSame([['Buy rope', true], ['Call the harbour', false]], $this->items());
    }

    public function testTheListIsTheSameInEveryConversation(): void
    {
        $this->ask('todo', Uuid::v7(), 'Buy rope', [$this->calls(['add_todo', ['text' => 'Buy rope']]), [new TextDelta('Added.')]]);
        $this->ask('todo', Uuid::v7(), 'Call the harbour', [$this->calls(['add_todo', ['text' => 'Call the harbour']]), [new TextDelta('Added.')]]);

        self::assertSame([['Buy rope', false], ['Call the harbour', false]], $this->items());
    }

    public function testListTodosGivesTheListAsSemanticHtml(): void
    {
        $this->ask('todo', Uuid::v7(), 'Buy rope, done', [$this->calls(['add_todo', ['text' => 'Buy rope']], ['add_todo', ['text' => 'Call the harbour']], ['check_todo', ['number' => 1]]), [new TextDelta('Done.')]]);

        $this->ask('todo', Uuid::v7(), 'What is left?', [$this->calls(['list_todos', []]), [new TextDelta('Call the harbour.')]]);

        $last = end(ScriptedPlatform::$calls);
        $input = json_encode(false === $last ? null : $last['input'], \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('<li class=\"todo-item todo-item--done\"><input type=\"checkbox\" disabled checked> <span>Buy rope<\/span><\/li>', $input);
        self::assertStringContainsString('<li class=\"todo-item\"><input type=\"checkbox\" disabled> <span>Call the harbour<\/span><\/li>', $input);
    }

    public function testRemovingAnItemAsksTheUserFirst(): void
    {
        $conversation = Uuid::v7();
        $this->ask('todo', $conversation, 'Buy rope', [$this->calls(['add_todo', ['text' => 'Buy rope']]), [new TextDelta('Added.')]]);

        $asked = $this->ask('todo', $conversation, 'Remove it', [$this->calls(['remove_todo', ['number' => 1, 'text' => 'Buy rope']])]);
        self::assertSame('Remove item 1, "Buy rope", from the to-do list?', $asked[0]->question);
        self::assertSame([['Buy rope', false]], $this->items());

        $this->ask('todo', $conversation, null, [[new TextDelta('Removed.')]], [['id' => $asked[0]->id, 'payload' => ['approved' => true]]]);
        self::assertSame([], $this->items());
    }

    public function testAnItemIsNotRemovedIfTheListChangedBeforeTheUserAnswered(): void
    {
        $conversation = Uuid::v7();
        $this->ask('todo', $conversation, 'Buy rope, call the harbour', [$this->calls(['add_todo', ['text' => 'Buy rope']], ['add_todo', ['text' => 'Call the harbour']]), [new TextDelta('Added.')]]);
        $asked = $this->ask('todo', $conversation, 'Remove the first', [$this->calls(['remove_todo', ['number' => 1, 'text' => 'Buy rope']])]);

        $pods = self::getContainer()->get(Pods::class);
        self::assertInstanceOf(Pods::class, $pods);
        $todos = $pods->load(TodoList::class);
        $todos->remove(1);
        $pods->keep($todos);

        $this->ask('todo', $conversation, null, [[new TextDelta('The list changed.')]], [['id' => $asked[0]->id, 'payload' => ['approved' => true]]]);

        self::assertSame([['Call the harbour', false]], $this->items());
    }

    public function testRemovingAnItemByAStaleTextAsksNothingAndRemovesNothing(): void
    {
        $this->ask('todo', Uuid::v7(), 'Buy rope', [$this->calls(['add_todo', ['text' => 'Buy rope']]), [new TextDelta('Added.')]]);

        $asked = $this->ask('todo', Uuid::v7(), 'Remove the rope', [$this->calls(['remove_todo', ['number' => 1, 'text' => 'Call the harbour']]), [new TextDelta('Let me read it again.')]]);

        self::assertSame([], $asked);
        self::assertSame([['Buy rope', false]], $this->items());
    }

    public function testAnotherAgentUsesTheListOnlyOnceTheUserAllowsIt(): void
    {
        $this->ask('todo', Uuid::v7(), 'Buy rope', [$this->calls(['add_todo', ['text' => 'Buy rope']]), [new TextDelta('Added.')]]);
        $conversation = Uuid::v7();

        $asked = $this->ask('helper', $conversation, 'Add: book the mooring', [$this->calls(['todo_add_todo', ['text' => 'Book the mooring']])]);
        self::assertSame('Helper wants to use To-do\'s add_todo.', $asked[0]->question);
        self::assertSame(['once' => 'Once', 'always' => 'Always', 'refuse' => 'Refuse'], $asked[0]->choices);
        self::assertSame([['Buy rope', false]], $this->items());

        $this->ask('helper', $conversation, null, [[new TextDelta('Added.')]], [['id' => $asked[0]->id, 'payload' => ['choice' => 'always']]]);
        self::assertSame([['Buy rope', false], ['Book the mooring', false]], $this->items());

        $again = $this->ask('helper', Uuid::v7(), 'Add: fill the water', [$this->calls(['todo_add_todo', ['text' => 'Fill the water']]), [new TextDelta('Added.')]]);
        self::assertSame([], $again);
        self::assertCount(3, $this->items());
    }

    public function testTheZoneShowsTheListFromThePod(): void
    {
        $this->ask('todo', Uuid::v7(), 'Buy rope', [$this->calls(['add_todo', ['text' => 'Buy rope']], ['check_todo', ['number' => 1]]), [new TextDelta('Added.')]]);

        $page = $this->client->request('GET', '/todo');

        self::assertResponseIsSuccessful();
        self::assertSame('Buy rope', $page->filter('.todo-checklist .todo-item--done span')->text());
        self::assertStringContainsString('ag-ui:tool-call-result@document->live#$render', (string) $page->filter('.todo-checklist')->attr('data-action'));
    }

    public function testAnEmptyListSaysSo(): void
    {
        $page = $this->client->request('GET', '/todo');

        self::assertResponseIsSuccessful();
        self::assertSame('The to-do list is empty.', $page->filter('.todo-empty')->text());
    }

    /**
     * @param list<list<DeltaInterface>> $rounds
     * @param list<array<string, mixed>> $answers
     *
     * @return list<Interrupt> the questions the run stopped on
     */
    private function ask(string $agent, UuidV7 $conversation, ?string $message, array $rounds, array $answers = []): array
    {
        ScriptedPlatform::$rounds = $rounds;
        $container = self::getContainer();
        $harness = $container->get(Harness::class);
        $dispatcher = $container->get('event_dispatcher');
        self::assertInstanceOf(Harness::class, $harness);
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);

        $asked = [];
        $listener = static function (RunFinished $event) use (&$asked): void {
            $interrupts = $event->getMetadata()->get('crew.interrupts', []);
            $asked = \is_array($interrupts) ? array_values(array_filter($interrupts, static fn (mixed $interrupt): bool => $interrupt instanceof Interrupt)) : [];
        };
        $dispatcher->addListener(RunFinished::class, $listener);

        try {
            $messages = null === $message ? new MessageBag() : new MessageBag(Message::ofUser($message));
            iterator_to_array($harness->run(new RunInput($agent, $messages, new Metadata(['conversation' => $conversation->toRfc4122(), 'crew.answers' => $answers]))), false);
        } finally {
            $dispatcher->removeListener(RunFinished::class, $listener);
        }

        return $asked;
    }

    /**
     * @param array{string, array<string, mixed>} ...$calls
     *
     * @return list<DeltaInterface>
     */
    private function calls(array ...$calls): array
    {
        $toolCalls = [];
        foreach ($calls as $i => [$tool, $arguments]) {
            $toolCalls[] = new ToolCall('call_'.bin2hex(random_bytes(4)).'_'.$i, $tool, $arguments);
        }

        return [new ToolCallComplete($toolCalls)];
    }

    /**
     * @return list<array{string, bool}> each item's text and whether it is done
     */
    private function items(): array
    {
        $pods = self::getContainer()->get(Pods::class);
        self::assertInstanceOf(Pods::class, $pods);

        return array_map(static fn ($todo): array => [$todo->text, $todo->done], $pods->load(TodoList::class)->items);
    }
}

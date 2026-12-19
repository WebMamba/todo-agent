# To-do

A to-do list agent for [Crew](https://github.com/WebMamba/crew), and Crew's first agent
that keeps the user's data in a **pod**: its own SQLite file on the user's machine, which
the other agents of the crew reach only through the tools To-do exposes, once the user
allows it.

## What it shows

- **A pod with a contract**: the list is the `Todo` entity in `src/Pod`, which its manifest
  names under `pod`; its tools get the pod as an entity manager, and Crew keeps it in
  `var/pods/todo.sqlite`, a `todos` table any SQLite tool reads, refusing an item with no
  text.
- **Exposed tools**: `list_todos`, `add_todo`, `check_todo` and `remove_todo` are offered to
  every other agent as `todo_list_todos`…; the first call asks the user once, always, or
  refuse.
- **An interrupt**: `remove_todo` asks the user before it removes an item.
- **An agent template**: the list beside the chat, a Live Component that reads the pod and
  redraws after each tool call.
- **Semantic HTML**: `list_todos` gives any agent the list as the zone shows it.

## Install it in Crew

Until Crew's packages are on Packagist, To-do is required by path:

```bash
cd crew/app
composer config repositories.todo-agent '{"type": "path", "url": "../../todo-agent"}'
composer require webmamba/todo-agent:@dev webmamba/crew-pod:@dev
```

Its bundle adds its agent to Crew and its assets to AssetMapper. Crew's pods folder is
`crew_pod.directory`, `var/pods` by default.

## Test it

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix --dry-run
```

The tests run the agent through Crew's harness with a scripted platform: no network, no
key.

## Words and decisions

The words are in [`CONTEXT.md`](CONTEXT.md), the decisions in [`docs/adr/`](docs/adr).
Crew's own decisions on pods are its ADRs 0073, 0074, 0075 and 0078.

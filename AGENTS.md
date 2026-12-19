# AGENTS.md: todo-agent

To-do is an agent package for Crew. Read [`CONTEXT.md`](CONTEXT.md) and
[`docs/adr/`](docs/adr) first, and Crew's own `AGENTS.md` for the standards: they hold
here too (strict types, no comments, tests as a caller uses the code, no network in tests,
phpstan at level max with no ignores).

- The agent is `agents/todo`: its manifest and its prompt (`AGENT.md`). A new tool is
  listed under `tools`, and under `exposes` if the other agents may use it.
- A tool takes the to-do list as an argument (`TodoList $todos`); only `resume()`, which
  Crew gives no argument, loads and keeps it through `Pods`.
- The list is in the pod and nowhere else: no shared state, no copy in a template.
- Templates use the package's own CSS (`assets/src/todo.css`) and the cockpit's
  variables, never the application's Tailwind classes.
- Crew's packages are required by path from `../crew/packages`. A feature this package
  needs from Crew is built in Crew first, then used here.

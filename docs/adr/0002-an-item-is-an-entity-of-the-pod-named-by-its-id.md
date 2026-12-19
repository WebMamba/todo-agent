# An item is an entity of the pod, named by its id

Crew's pod contract became Doctrine entities (Crew's ADR 0078), so an item of the to-do
list is a `Todo` entity in `src/Pod`, in the `todos` table of To-do's pod. Its id never
changes, so every tool names an item by its id, which `list_todos` gives in each item's
`data-id`; the number the user sees is only its place in the list. 0001 named items by
their number, which moved when an item was removed: a question asked about item 1 could be
answered once item 1 was another, and `remove_todo` had to carry the item's text to tell.

## Considered Options

- **The number and the text**, as `remove_todo` had it: safe, but every tool would need
  both, and two items with one text would still meet.

## Consequences

- The model must read the list before it changes an item, to know its id; the prompt tells
  it so, and never to show ids to the user.
- A list of lists, or sub-tasks, is now a relation between entities of the pod, when the
  agent needs one.

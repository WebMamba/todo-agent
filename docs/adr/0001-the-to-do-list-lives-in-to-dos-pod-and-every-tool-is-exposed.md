> Amended by [0002](0002-an-item-is-an-entity-of-the-pod-named-by-its-id.md): an item is a `Todo` entity, named by its id, not by its number.

# The to-do list lives in To-do's pod, and every tool is exposed

To-do keeps the user's list in its pod (Crew's ADR 0073), not in a shared state: a list
is the user's, the same in every conversation, and the other agents of the crew should
reach it. Its four tools are exposed (Crew's ADR 0074), so any agent can read, add, tick
off or remove an item, once the user allows it. Adding and ticking off are effects:
To-do does them with no question in its own pod. Removing an item is an interrupt, since
it loses the user's text; an agent that removes one asks once, with the consent question.

The zone shows the list beside the chat, with a Live Component that reads the pod and
redraws after each tool call, and on the page's load. The list is stored as data and shown
as semantic HTML, from one Twig template that `list_todos` renders for the model too.

## Considered Options

- **The list as a shared state**: the template would get it as `states`, and AG-UI would
  send each change; but it would be one list per conversation, which no one keeps.
- **Agent components in the chat** (a card of the list after each change): the list would
  scroll away with the conversation.
- **Only `list_todos` and `add_todo` exposed**: safer, but the user decides per tool with
  the grant, which is what the grant is for.

## Consequences

- An item is named by its number; a number another agent read may be stale, so the prompt
  tells To-do to read the list before it changes an item it is unsure of.
- `remove_todo` names the item by its number and its text, so the signed interrupt carries
  the item the user confirmed: if the list changed before the answer, nothing is removed.
- The checklist redraws from the pod on each tool call of its own zone; a change another
  agent made shows when To-do's zone is opened.
- The user cannot tick an item off on the page yet: a click would go around the agent,
  and the pod has no client event like a shared state's.

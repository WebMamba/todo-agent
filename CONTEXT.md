# To-do

An agent for Crew that keeps the user's to-do list in its pod, and lets the other agents
of the crew use it with the user's grant. It uses Crew's words (agent, tool, interrupt,
pod, pod contract, exposed tool, grant, agent template) as Crew defines them, and narrows
them to a list.

## Language

**To-do list**:
The user's list of things to do, in the order they were added: the `Todo` entities of
To-do's pod, the same in every conversation and for every agent.
_Avoid_: task list, checklist (the component that shows it), backlog

**Item**:
One thing to do on the to-do list: a `Todo`, with its text and whether it is done. Named by
its id, which never changes; the number the user sees is only its place in the list.
_Avoid_: task, todo (the agent's name), entry

**Done**:
An item ticked off. It stays on the list, struck through, until it is removed.
_Avoid_: completed, closed, checked

**Checklist**:
The Live Component that shows the to-do list in To-do's zone, read from the pod, and
redrawn after each tool call.
_Avoid_: list view, widget

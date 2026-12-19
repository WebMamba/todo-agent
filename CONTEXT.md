# To-do

An agent for Crew that keeps the user's to-do list in its pod, and lets the other agents
of the crew use it with the user's grant. It uses Crew's words (agent, tool, interrupt,
pod, pod contract, exposed tool, grant, agent template) as Crew defines them, and narrows
them to a list.

## Language

**To-do list**:
The user's list of things to do, in order: To-do's pod contract (`TodoList`, under the key
`todos`), the same in every conversation and for every agent.
_Avoid_: task list, checklist (the component that shows it), backlog

**Item**:
One thing to do on the to-do list: its text, and whether it is done. Named by its number
in the list, from 1; removing an item renumbers the ones after it.
_Avoid_: task, todo (the agent's name), entry

**Done**:
An item ticked off. It stays on the list, struck through, until it is removed.
_Avoid_: completed, closed, checked

**Checklist**:
The Live Component that shows the to-do list in To-do's zone, read from the pod, and
redrawn after each tool call.
_Avoid_: list view, widget

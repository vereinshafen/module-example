# DECISIONS

Every decision Claude takes without asking, and every assumption, is recorded
here, as long as it holds. What a phase chose at a
low cost of change stays in its phase folder (`CONTEXT.md`) and goes
with it; `wcc tidy` removes such entries of built phases from here.

An entry is a heading of the second level with the date and a short title,
followed by these lines:

```
- Type: decision | assumption | change | approval
- Phase: idea | spec | phase <id> | change | feedback | upgrade
- What: <one sentence>
- Why: <one sentence>
- Cost of change: low | medium | high
- Replaces: <date> <title of the earlier entry>   (only if it replaces one)
```

The cost is high when a later change needs a migration or breaks something
others already use: data schema, file and save formats, public URLs and
interfaces, authentication. Claude never takes such decisions alone. They are
taken with the approval of the spec or by an answer from the user.

An entry that revokes or changes an earlier one states in full what holds
now, names the earlier entry under `Replaces:`, and the earlier entry is
deleted, so this file holds only what is valid.

Keep entries short and their titles telling: phases find the entries
they need by their titles and do not read this file in full. Details belong
in ARCHITECTURE.md or the plan.

<!-- Entries follow below this line, newest first: a new entry goes
     directly under this comment. -->

## 2027-01-01 The draft of the module is approved

- Type: decision
- Phase: 01
- What: The module keeps notes and shows every extension point once. The controller reads the address and calls `Mailer::send()` itself. Checks run against the branch `wcc/milestone-1` of the core, named in `scripts/ci` only, and against the tag of the core's first release once there is one.
- Why: The user approved the draft with these changes; `main` of the core has no code yet.
- Cost of change: low

## 2027-01-01 Every text names the translation file of the module

- Type: decision
- Phase: 01
- What: Templates write `|trans(domain: 'example')`, not `trans_default_domain`.
- Why: `trans_default_domain` does not reach the content of `Core:Card`, which is a template of its own; the key would show instead of the text.
- Cost of change: low

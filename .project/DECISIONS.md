# DECISIONS

Every decision Claude takes without asking, and every assumption, is recorded
here, as long as it holds. Newest entries first.

Format:

```
## <date> <short title>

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

<!-- Entries follow below this line, newest first. -->

## 2026-12-23 Planning files stay out of the release archive; CI also runs on milestone branches

- Type: change
- Phase: change
- What: `.gitattributes` excludes `/.project`, `/CLAUDE.md` and `/.claude` from the release archive, the CI workflow also runs on pushes to `wcc/milestone-*`, and the planning documents are pushed to the public repository.
- Why: The user agreed to each: the archive keeps holding only the module, every phase is checked on both databases, and the documents may be public.
- Cost of change: low

## 2026-12-23 Goals and limits of the module, answered at the adoption

- Type: decision
- Phase: idea
- What: Working with the newest Vereinshafen is a goal, and a break is fixed promptly; the module shows every extension point the application offers to modules, each with a test; it never becomes a club feature or a library and stays German only; a generator or skeleton for new modules is a separate repository and is not created from this module.
- Why: The user answered these four points, which the repository could not say.
- Cost of change: low

## 2026-12-23 The module is built and tested in the checkout of the application next door

- Type: decision
- Phase: spec
- What: Work on this machine uses the checkout of Vereinshafen in the folder `vereinshafen` beside this project, in its current state, not a clone of its own.
- Why: The user chose it: both are developed together, so the module is tested against the application as it is now.
- Cost of change: low

## 2026-12-23 Tests for the untested promises are added first

- Type: change
- Phase: change
- What: The 14 requirements of the adopted module that have no automated test get one, as the first phase of milestone 1; a test that fails becomes an open decision and no code is changed to make it pass.
- Why: The user chose it: as an example module it then also shows how each kind of extension is tested.
- Cost of change: low

## 2026-12-23 Adopted at e635f73

- Type: approval
- Phase: spec
- What: The user approved the requirements read from the existing code as milestone 0; the table schema (`example__note`, `example__remark`), the URLs `/example`, `/example/mail` and `/example/about`, the right `example.use` and the release archive are adopted as built.
- Why: The module exists and is released; nothing is rebuilt, and the documents describe what is there.
- Cost of change: high

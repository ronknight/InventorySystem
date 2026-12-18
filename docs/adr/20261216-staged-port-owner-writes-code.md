# ADR: Do the modernization in small stages where the owner writes the code

## Date (ISO)
2026-12-16

**Context**: The owner wants to practice programming in PHP and C#, not only receive finished code. A single large AI-written port would be faster but would teach little and be hard to review.

## Decision
1. The work is split into 17 stages over 4 weeks (Dec 17, 2026 to Jan 13, 2027) in `docs/ROADMAP.md`, about 1 to 2 hours each (week 4 longer). Each stage gets an OpenSpec change folder (`openspec/changes/<stage>/`) with `proposal.md`, `design.md` and `tasks.md`, written before coding starts.
2. **The owner writes the code** on a branch `stage-N-<name>`. Specs, diagrams and ADRs are written ahead of each stage, starters or hints are available on request, and the pushed branch is reviewed.
3. A stage is done when its tasks are checked, the review comments are resolved, and docs, diagrams, ADRs and `CHANGELOG.md` are updated (see `AGENTS.md`).
4. Specs for later stages are written at the end of the previous stage, so they can use what was learned.

## Consequences

**Positive**:
- Real practice, with small, reviewable changes.
- Docs and decisions stay in step with the code.

**Tradeoffs**:
- Slower than a one-shot port.
- Specs for later stages are only sketched until their turn.

**Risks**:
- A stage stalls on an unfamiliar concept → *Mitigation*: ask for a hint or a worked example of one method, not the whole feature.

## Decision Owner
Project owner

## Implemented By
Project owner

## Git Tag
adr/staged-port-owner-writes-code

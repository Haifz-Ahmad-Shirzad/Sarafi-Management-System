# Development Efficiency Policy

## Core objective

Complete approved development tasks with minimal unnecessary
tool calls, repeated inspections, and duplicated verification.

## 1. Avoid repetitive work

- Do not reread unchanged files without a specific reason.
- Reuse findings from previous inspections in the same task.
- Do not repeat completed audits.
- Do not repeat successful tests unless relevant code changes.
- Do not repeat explanations or documentation unnecessarily.
- Do not ask for approval again for an already approved scope.

## 2. Batch implementation

- Group related changes into one coherent implementation.
- Inspect dependencies before editing.
- Avoid fragmented edits when a complete implementation
  is possible.
- Do not stop after every file to report progress.
- Complete the approved scope before reporting.

## 3. Efficient verification

- Run focused tests for affected functionality.
- Run related regression tests at milestone boundaries.
- Run formatting and syntax checks on changed files.
- Run the broader suite at appropriate milestones.
- Never claim a test passed unless it was executed.
- Do not repeat unchanged successful checks.

## 4. Verification tracking

Maintain a clear distinction between:

- Not inspected
- Inspected
- Implemented
- Tested
- Verified
- Blocked

Do not mark something verified based on assumptions.

## 5. Protect existing work

- Never discard unrelated changes.
- Never run destructive Git commands without approval.
- Never modify environment secrets.
- Never run migrations against an existing database
  without explicit approval.
- Never change unrelated files.

## 6. Reporting

At completion, report only:

- What was implemented.
- Files created or modified.
- Tests actually executed and results.
- Remaining defects or blockers.
- Decisions requiring user approval.

Avoid lengthy narration and repeated summaries.

## 7. Quality rule

Efficiency must not weaken security, data integrity,
financial accuracy, or correctness.

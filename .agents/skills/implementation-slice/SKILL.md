---
name: implementation-slice
description: Use when planning or implementing any roadmap slice (S0-B through S10) in this real-estate brokerage platform before editing code or adding packages.
---

# Implementation Slice Workflow

Follow this workflow strictly for every roadmap slice (`S0-B` through `S10`).

## Steps

1. **Context & Docs Check:** Read the target slice in `docs/ROADMAP.md` plus relevant sections of `docs/ARCHITECTURE.md` and `docs/DOMAIN_MODEL.md`. Verify official documentation for the installed Laravel 13, Filament 5, Livewire 4, Tailwind 4, and Spatie package versions before writing code.
2. **Plan First (Max 8 Lines) & Wait:** Output a concise plan of at most 8 lines covering goal, scheduled packages (if any), files/migrations/Actions, planned tests, and risks. **STOP and wait for explicit user approval before editing files or installing packages.**
3. **Implement One Slice:** Build only the approved slice. Keep all business logic in `app/Domains/{Name}/Actions`, enforce server-side Policies and Query Scopes, place all Arabic RTL UI strings in `lang/ar/*.php`, and install Spatie/third-party packages only at their scheduled slice.
4. **Write & Run Tests:** Add Pest tests covering happy paths, server-side authorization/scoping, edge cases, and DB/concurrency constraints; verify all tests pass.
5. **Quality Gate:** Run `composer check` (`pint --test`, `phpstan analyse`, `pest`) and fix every error or warning.
6. **Update Docs:** Update slice status in `docs/ROADMAP.md` and sync `docs/DOMAIN_MODEL.md` or `docs/ARCHITECTURE.md` if any design detail changed.
7. **Report (Max 10 Lines):** Summarize implemented files, `composer check` results, any remaining notes, and the next slice in at most 10 lines.

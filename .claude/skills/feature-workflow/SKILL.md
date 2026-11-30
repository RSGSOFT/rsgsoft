---
name: feature-workflow
description: Step-by-step workflow for building any feature or roadmap stage in the RSG SOFT Laravel project, from approval to tested, reviewed code. Use whenever starting work on a feature, a roadmap item or a change request.
---

# Feature workflow (RSG SOFT)

Follow these steps in order. Don't skip the approval step, even for small changes.

## 1. Understand
- Find the item in `.claude/docs/roadmap.md` and the related part of `.claude/docs/requirements.md`.
- Look at what already exists (models, routes, components) so you extend instead of duplicating.
- List anything unclear.

## 2. Ask for approval
Write to the owner, briefly:
- "Here's my understanding: …" (what will be built, which files/areas, what will not be touched)
- Commands that change state (migrations, package installs, seeders) and why
- Questions, each with a proposed default
- End with: "Should I go ahead?"

Wait for an explicit yes. A new request or "also do X" means a new approval.

## 3. Build in this order (skip what doesn't apply)
1. Enums (`app/Enums`) with `label()`
2. Migration (indexes on foreign keys, slugs, status, sort_order)
3. Model: fillable, casts, translatable fields, relations, scopes
4. Factory (and seeder if reference data)
5. Service / Action for business logic
6. Form Request for validation
7. Admin resource (`admin-panel` agent)
8. Controller + named route with locale prefix
9. Blade components, then the page (`frontend-blade` agent), mobile-first
10. Translation keys in `lang/uz`, `lang/ru`, `lang/en` (`content-i18n` agent)
11. Tests: feature tests for routes and forms, unit tests for logic

Delegate to the subagent that owns each part, giving it the approved scope and the files involved.

## 4. Verify
```
php artisan test
vendor/bin/pint
npm run build        # if views/CSS changed
```
Then ask `qa-reviewer` to review the stage. Fix every "must fix" item.

## 5. Report and update the roadmap
- Tick the done items in `.claude/docs/roadmap.md`; add new open questions with the date.
- Tell the owner: what changed, how to check it (URLs, admin pages, steps), placeholders left, what the next step is.

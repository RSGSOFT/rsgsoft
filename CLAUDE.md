# RSG SOFT — website and software catalog

## What this project is
RSG SOFT (Uzbekistan) is a software and Auto-ID company:
- **Partner and reseller of local and global software**, from simple POS to full ERP. The public site's core is a **catalog of these software products**.
- **Custom software development** (Laravel web systems, CRM/BI dashboards, e-commerce, PDA apps, integrations with 1C, POS, fiscal and payment systems).
- **Auto-ID equipment service and integration**: setup and repair of barcode scanners, label/receipt printers, PDA terminals, POS terminals and scales, plus integrations and driver software for them. RSG SOFT does **not sell** equipment (owner 2026-11-30): never write "supply", "pick hardware" or equipment prices.
- **Startup direction**: an AI-native retail ecosystem (12 sub-projects), shown in its own "Startup" section.

Site will run on `soft.rsg.uz`. Full scope and data model: `.claude/docs/requirements.md`. Stages and progress: `.claude/docs/roadmap.md`. Visual design reference: `.claude/docs/design/theme.html`.

## Working rules (always follow)
1. **Approval before code.** Before writing or editing code, running migrations, installing packages or building, state your understanding of the task as a question and wait for the user's explicit approval. This applies to every request, including small follow-ups.
2. **Work in stages** from `.claude/docs/roadmap.md`. Do one stage (or one clearly named part of it) at a time. At the end of each stage: run tests and Pint, update the roadmap checkboxes, and report what changed, how to check it, and what is next.
3. **Never invent facts.** No made-up vendor names, partner statuses, prices, client names, statistics, certificates or reviews. Use clearly marked placeholders (`[PLACEHOLDER: vendor name]`) or seeders labelled as demo data, and list them in the report.
4. **Keep scope.** If you find something outside the current stage, write it under "Open questions" in `.claude/docs/roadmap.md` instead of doing it.
5. **Ask when unsure** about business rules. Don't guess pricing, statuses or partner levels.

## Stack
- Laravel 13, PHP 8.3+, MySQL (OSPanel locally; same on hosting). Tests: PHPUnit. Code style: Laravel Pint.
- Public site: Blade + Tailwind CSS 4 (via Vite), minimal vanilla JS (or Alpine.js if needed). Mobile-first.
- Admin panel: custom, built with Livewire 4 + Tailwind CSS 4 at `/admin` (owner decision 2026-11-03: no Filament).
- Translatable content: JSON columns with `spatie/laravel-translatable` (verify Laravel 13 support before installing).
- Languages: **uz, ru, en**. Interface strings in `lang/{uz,ru,en}`; catalog content translated in the database.
- Leads go to the database and to Telegram (bot token and chat IDs in `.env`, read through `config/services.php`).

## Conventions
- PHP enums in `app/Enums` for every fixed list (statuses, deployment types, platforms, partner levels…). Cast them on models.
- Business logic in `app/Services` or `app/Actions`, not in controllers or Livewire components.
- Every model gets a factory. Every public route and every form gets a feature test.
- Validation in Form Request classes. Never trust input for prices or statuses from the public site.
- Slugs are unique and stable; routes use slugs, not IDs.
- Public URLs are prefixed by locale: `/{locale}/...` with `hreflang` alternates.
- Images and brochures on the `public` disk via `php artisan storage:link`.
- Don't read or edit `.env`. If a value is needed, tell the user which key to add and update `.env.example`.

## Commands (Windows, OSPanel terminal, project root)
```
composer run dev           # local server + Vite
php artisan migrate        # after approval only
php artisan test           # run tests
vendor/bin/pint            # format code
npm run build              # production assets
```
For Claude's Bash tool (Git Bash), PHP is not on PATH. First run `export PATH="/d/OSPanel/modules/PHP-8.4/PHP:$PATH"`. Composer is `php /d/OSPanel/modules/PHP-8.4/ospanel_data/default_data/composer/composer.phar`. Never run commands that wait on stdin (e.g. a bare `python -`).

## Team (subagents in `.claude/agents`)
The main session acts as **project manager**: it plans, asks for approval, delegates, and reports. Delegate to:
- `laravel-backend` — migrations, enums, models, services, lead handling, Telegram.
- `admin-panel` — Livewire admin screens (lists, forms) for catalog, vendors and leads.
- `ui-ux-designer` — senior UI/UX for IT companies: page specs and mockups before frontend work, design/UX/accessibility review after it. Does not edit app code.
- `frontend-blade` — public pages and components from the design reference (and `ui-ux-designer` specs).
- `content-i18n` — uz/ru/en texts, SEO meta, sitemap, placeholder audit.
- `qa-reviewer` — read-only review after each stage: tests, Pint, security, scope.

Skills in `.claude/skills`: `feature-workflow`, `software-catalog`, `rsg-design-system`, `lead-to-telegram`.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

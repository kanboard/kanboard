# Contributing to Kanboard

Thanks for your interest in Kanboard! It's a free and open source Kanban project management tool, and it relies on contributions from its community.

## Project Status

Kanboard is in maintenance mode. The original author no longer develops major new features, but new versions are still released regularly, with fixes and improvements that come from the community.

That means the most helpful contributions are bug fixes and small, focused improvements. Larger changes are much harder to review and may not fit the project. Many new features can be built as a [plugin](https://docs.kanboard.org/v1/plugins/) instead.

## Ways to Contribute

### Reporting Bugs

If you find a bug, please [open an issue](https://github.com/kanboard/kanboard/issues/new/choose). Before you do, search the existing issues to see if someone has already reported it, and check that the problem still happens with all plugins disabled. Problems with a plugin should go to its author.

The issue form asks for the details we need to reproduce the bug: your Kanboard version, database, PHP version, browser, and operating system, the steps to reproduce it, and what you expected to happen instead. Logs and screenshots help too.

If you found a security vulnerability, please don't open a public issue or pull request. Follow the [security policy](SECURITY.md) instead.

### Fixing Bugs

Pull requests for bug fixes and small improvements are welcome. Keep each one focused on a single problem, and have a look at the [pull request guidelines](#pull-request-guidelines) before you open it.

### Improving the Documentation

The documentation at <https://docs.kanboard.org/> lives in its own repository, [kanboard/documentation](https://github.com/kanboard/documentation). Fixes for typos, unclear explanations, and outdated or missing information are welcome there. The documentation is available in several languages, so translations help too.

### Translating the Interface

Kanboard's interface is available in many languages. Each language has a file in `app/Locale/<locale>/translations.php` that maps the English text to its translation. Missing translations are commented out with `//`, so you can fill them in and remove the comment.

The French translation (`fr_FR`) is the reference for all the others. If your change adds new text to the interface, add it to the French translation, then run `./cli locale:sync` to copy the new keys to the other languages. `./cli locale:compare` lists missing and unused translations.

The [translation guide](https://docs.kanboard.org/v1/dev/translations/) explains how to add a new language.

## Development Setup

You'll need PHP 8.1 or later, with the extensions listed in the [requirements](https://docs.kanboard.org/v1/admin/requirements/), and [Composer](https://getcomposer.org/).

```bash
git clone https://github.com/kanboard/kanboard.git
cd kanboard
composer install
php -S localhost:8000
```

Then open <http://localhost:8000> and log in with `admin` / `admin`.

By default, Kanboard uses SQLite and keeps its data in the `data` folder, so there's no database to set up. To use MySQL or PostgreSQL, copy `config.default.php` to `config.php` and change the database settings.

If you prefer to work in a container, the repository includes a [dev container](https://containers.dev/) configuration in `.devcontainer/`.

### Running the Tests

Before you open a pull request, run the unit tests and try your change in a browser. The unit tests run against SQLite by default:

```bash
make test-sqlite
```

`make test-mysql` and `make test-postgres` run the same tests against MySQL and PostgreSQL. They need a local database server with an empty `kanboard_unit_test` database, and you'll find the connection settings in `tests/units.mysql.xml` and `tests/units.postgres.xml`. If your change touches database queries, it's worth running them.

The integration tests go through the API of a running Kanboard instance, so they're mostly useful when you change the API. CI runs them on every pull request against SQLite, MySQL, and PostgreSQL. You can see how they're set up in `.github/workflows/integration_tests.yml`.

### Checking Code Style

CI checks PHP code with [PHP-CS-Fixer](https://cs.symfony.com/) and JavaScript with [JSHint](https://jshint.com/). To run the same checks locally:

```bash
docker run --rm -v "$PWD":/code ghcr.io/php-cs-fixer/php-cs-fixer:3-php8.4 check --diff
jshint assets/js/core assets/js/components
```

You can install JSHint with `npm install -g jshint`.

### Building the Assets

The browser loads minified CSS and JavaScript files. If you change files in `assets/css/src/` or `assets/js/`, rebuild them and include the result in your pull request:

```bash
./cli css
./cli js
```

## Pull Request Guidelines

Before you open a pull request:

- Create a branch from `main`, and keep the pull request focused on one problem. Small pull requests get reviewed much faster than big ones.
- Add or update tests when it makes sense. A bug fix that comes with a test that fails without the fix is the easiest kind of pull request to review.
- Make sure the tests and linters pass.
- Update the documentation if your change affects how something works.
- Fill in the [pull request template](.github/pull_request_template.md): what the problem was, what you changed, and how you tested it.

Commit messages follow the [Conventional Commits](https://www.conventionalcommits.org/) format, for example `fix(task): keep the due date when duplicating a task`. CI checks every commit in the pull request. The accepted types are `build`, `chore`, `ci`, `docs`, `feat`, `fix`, `perf`, `refactor`, `revert`, `style`, and `test`, and the optional scope can only use lowercase letters, numbers, and dashes.

Pull requests with no activity for 60 days are marked as stale, and closed 14 days later.

## AI-Assisted Contributions

You're welcome to use AI tools, like code assistants or coding agents, when working on Kanboard, and you don't need to tell us that you did. What matters is the pull request itself, and that you stand behind it as if you had written every line yourself.

In practice, that means:

- You understand the change and can explain why each part of it is there. If a reviewer asks a question, we'd like the answer to come from you, not from the tool.
- You tested it yourself: you ran the tests, reproduced the bug, and checked on a real Kanboard installation that your change fixes it.
- The diff only contains what's needed. AI tools like to rename things, reformat code, add comments, or touch files that have nothing to do with the issue, so please clean that up before you open the pull request.
- The code fits in with the code around it, and doesn't add dependencies or abstractions it doesn't need.
- You wrote the description yourself, and kept it short: what was wrong, what you changed, and how you tested it. A long generated summary makes a pull request harder to review, not easier.
- A person opened the pull request and will follow up on it. We don't accept pull requests from unattended agents or bot accounts.

Kanboard is maintained by volunteers, and reviewing a pull request takes much longer than generating one. If a pull request clearly doesn't follow these guidelines, we'll close it without a review.

## Code Style Guidelines

Kanboard follows the PSR-1 and PSR-2 coding standards, with a few extra rules, such as short array syntax, defined in `.php-cs-fixer.php`. Indent with 4 spaces.

Beyond that, the best guide is the code around your change: use the same naming, structure, and patterns. A few more things to keep in mind:

- Use clear names, and keep functions and methods small and focused.
- Use type declarations where they make sense.
- Add comments where the code isn't obvious.
- Plugins can extend Kanboard's classes, so be careful when you change public or protected methods.

The [coding standards](https://docs.kanboard.org/v1/dev/coding_standards/) page has more details.

## Resources

- **Website**: <https://kanboard.org/>
- **Documentation**: <https://docs.kanboard.org/>
- **Forums**: <https://kanboard.discourse.group/> or <https://github.com/orgs/kanboard/discussions>
- **Issues**: <https://github.com/kanboard/kanboard/issues>

## License

By contributing to Kanboard, you agree that your contributions will be licensed under the same [MIT License](LICENSE) as the project.

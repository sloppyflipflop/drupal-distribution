# Drupal Distribution

A Drupal development project for exploring, extending, and evaluating Arizona State University's Webspark platform.

## Goals

- Build on ASU's official Webspark distribution and components.
- Explore Drupal architecture, configuration, and site-building workflows.
- Develop accessibility and usability improvements.
- Evaluate performance and maintainability.
- Create custom functionality without modifying upstream ASU modules.

## Development environment

- Drupal and ASU Webspark
- DDEV
- Composer
- Git

## Local setup

Start your Docker provider. From the repository root, run `ddev setup`.
Use the project name `drupal-distribution` with the default DDEV MariaDB database
(`db`) and DDEV-managed settings. Use a separate project name for other sites.
This command is intended for local development only.

- **Existing database** — Checks Drupal bootstrap, the Webspark profile and
  expected modules. Skips dependency installation and all site changes. For a
  fresh checkout using an existing database, run `ddev composer install` and
  `ddev exec npm ci` first if dependencies are missing.
- **Empty database** — Installs locked Composer and npm dependencies, then
  installs Webspark. Review Drush prompts. Cancel if any existing tables would
  be dropped. Setup enables Playground Isolation and requests removal of the
  SiteFactory installer and seven Purge extensions. Cancel if the removal list
  includes unrelated extensions. CAS stays installed.
- **Interrupted installation** — A nonempty database switches the next run to
  verification only. Inspect `ddev drush status` and the enabled module list
  before resuming any unfinished steps manually.

Open the site with `ddev launch`. For administrator access, run
`ddev drush uli --no-browser` and open the one-time URL privately.

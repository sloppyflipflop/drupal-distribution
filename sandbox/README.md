# Webspark sandbox

This local Drupal site hosts the projects in [the catalog](../packages/).
Run every command below from the repository root.

## Existing checkout after the restructure

Keep the existing DDEV project and database. Verify the links on both
sides of the mount, then rebuild Drupal caches.

```sh
bash sandbox/scripts/check-links
ddev exec bash sandbox/scripts/check-links
ddev drush cr
ddev drush status
```

The [isolation module](modules/playground_isolation/) belongs only to
this sandbox. Keep it out of any reusable module package.

## Local setup

Start your Docker provider. From the repository root, run `ddev setup`.
Use the project name `webspark-toolkit` with the default DDEV MariaDB database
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

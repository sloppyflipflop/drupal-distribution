# Stock Webspark

The profile name is in [profile](profile). The [root Composer project](../../composer.json)
requires ASU's Webspark package. Its [lockfile](../../composer.lock) pins the
installed version. The sandbox reads the profile name during setup and
verification. The upstream profile and bundled Renovation theme remain
Composer-managed. Keep the root files in place for Webspark's sync scripts.

## Export the project starter

After committing, run from the root in a clean checkout.

```sh
bash distributions/webspark/export > webspark-starter.zip
unzip -t webspark-starter.zip
```

The ZIP contains the [listed build inputs](starter-files) from HEAD. Review
that list and the dependency files before sharing. It excludes DDEV, local
settings, databases, Toolkit modules and themes. It is a source starter
requiring Composer and network access. It has no installed Drupal files.
The starter retains the Toolkit Composer project name and development
dependencies. For a separate project, assign a distinct name and refresh
the lock metadata before release.

Extract into a new location, initialize Git, run `composer install` and
`npm ci`, and configure the server to serve `docroot/`. Use the Webspark
installer with a new database. Review upstream requirements and licenses
before distribution. Verify a clean installation before publishing.

# Package guide

## Available now

[Layout Builder Clipboard](modules/layout_builder_clipboard/) is a Drupal
module for copying inline blocks. Its source, tests and installation notes
travel together. See the [module guide](modules/) for export instructions.

## Where new projects belong

Create directories when the first project needs them. Use the unit someone
would actually install or reuse as the package boundary.

| What you are building | Location | How the sandbox uses it |
| --- | --- | --- |
| Drupal functionality, blocks or plugins | `packages/modules/<name>/` | Link into `docroot/modules/custom/` and enable it. |
| A theme or subtheme | `packages/themes/<name>/` | Use the [theme guide](themes/) to opt in. |
| A repeatable set of Drupal configuration and extensions | `packages/recipes/<name>/` | Apply explicitly to a disposable test site first. |
| A reusable PHP or JavaScript library | `packages/libraries/<name>/` | Declare it in the consuming project's dependency manager. |
| An independent CLI or audit tool | `packages/tools/<name>/` | Document its own entry point and tests. |
| An experiment tied to this site | `sandbox/` | Keep setup helpers and local-only code here. |

A component used by one theme belongs in that theme's `components/`
directory. Keep a module's plugins and tests with it. A feature spanning
several packages can use a recipe plus a guide that links to each package.
Add each new project to the [repository index](../README.md) and extend
`sandbox/scripts/check-links` for any new Drupal links.

## Why the web root stays at the top level

[Webspark](https://packagist.org/packages/asuwebplatforms/webspark)
runs dependency synchronization from `docroot/profiles/contrib/webspark/`.
Its scripts manage project-level files and Git hooks. Keep the distribution
layout intact and develop new packages outside the public directory.
The links are for local development. Copy or package the real source for
distribution. If packages gain external dependencies, evaluate
[Composer path repositories](https://getcomposer.org/doc/05-repositories.md#path)
with lockfile and clean-install testing before replacing the links.

Further reading covers [Drupal project layouts](https://www.drupal.org/docs/develop/using-composer/starting-a-site-using-drupal-composer-project-templates),
[recipes](https://www.drupal.org/docs/extending-drupal/drupal-recipes/how-to-download-and-apply-drupal-recipes)
and [DDEV configuration](https://docs.ddev.com/en/stable/users/configuration/config/).

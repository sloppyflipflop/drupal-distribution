# Webspark Toolkit

An independent collection of reusable Drupal projects for ASU Webspark,
with a local sandbox for development and testing.

[Packages](packages/) · [Themes](packages/themes/) · [Distributions](distributions/) · [Run the sandbox](sandbox/) · [Install the clipboard](packages/modules/layout_builder_clipboard/#installation)

## Projects

| Project | What editors can do | Status |
| --- | --- | --- |
| [Layout Builder Clipboard](packages/modules/layout_builder_clipboard/) | Copy a saved or draft inline block and paste independent copies across pages. | Experimental |

The clipboard can be installed independently. Its [source and tests](packages/modules/layout_builder_clipboard/) live together.

## Try the clipboard locally

From the repository root with Docker and DDEV running, use the following
commands. Review the [setup notes](sandbox/) first if reusing a database.

```sh
ddev setup
ddev drush en layout_builder_clipboard -y
ddev launch
```

Open a page in Layout Builder, add a block and choose **Copy block** from
its pencil menu. Choose **Paste block** beside **Add block** in another
region. Save the layout when ready. Section copying is planned.

## Repository guide

| Directory | Purpose |
| --- | --- |
| [distributions/](distributions/) | Stock Webspark profile selection and starter export. |
| [packages/](packages/) | Reusable code and configuration. Start here to review or extract a feature. |
| [sandbox/](sandbox/) | Local setup, environment checks and sandbox-only Drupal code. |
| [docroot/](docroot/) | Public site files served by the web server. Relative links expose the modules to Drupal. |

Run DDEV, Composer and npm from the repository root. The root lockfiles,
Webspark dependencies and DDEV configuration support the local site.

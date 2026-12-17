# Packages

Each package has its own source code, documentation and tests. You can
take a package to another Drupal site without bringing along the sandbox.

## Available now

[Layout Builder Clipboard](modules/layout_builder_clipboard/) lets editors
copy a block to another page and change each copy separately.
[Install the clipboard](modules/layout_builder_clipboard/README.md#installation)
or [review its tests](modules/layout_builder_clipboard/DEVELOPMENT.md).

## Add a project

Start with what someone would download. For example, keep a theme's
components with that theme unless another project needs to use them
independently. Create a new directory when you have a project to put in it.

| What you're building | Where it belongs |
| --- | --- |
| A Drupal module, block or plugin | [Module guide](modules/) |
| A theme or subtheme | [Theme guide](themes/) |
| A Drupal recipe that applies a set of configuration changes | `packages/recipes/<name>/` |
| A reusable PHP or JavaScript library | `packages/libraries/<name>/` |
| A standalone tool, such as a site audit script | `packages/tools/<name>/` |
| A helper used only by the local site | [Sandbox](../sandbox/) |

Add a [package README](../docs/writing.md#organize-a-package-readme) and
link to it from the [project overview](../README.md). List any software
the package needs so someone else can install it on a separate site.

## How the sandbox finds packages

The public site uses links to the source directories. Edit the files in
`packages/` and Drupal sees the changes through those links. When sharing a
package, export the source directory so recipients get the actual files.

[Webspark](https://packagist.org/packages/asuwebplatforms/webspark) runs
setup scripts from `docroot/profiles/contrib/webspark/` and manages files
at the repository root. Keeping those paths in place lets the sandbox
use the upstream installation process.

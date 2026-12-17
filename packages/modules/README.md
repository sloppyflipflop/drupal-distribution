# Reusable Drupal modules

| Module | Requirements | Scope |
| --- | --- | --- |
| [Layout Builder Clipboard](layout_builder_clipboard/) | Drupal 10.6, Layout Builder, Block Content | One private clipboard per editor with repeated independent pastes. |

## Use a module outside the sandbox

Copy the chosen module directory into the target site's custom module
directory. Review its dependencies, enable it and test on a development
site. The sandbox and its isolation module stay here.

## Add a module

Keep its source, Drupal metadata, package metadata, README and tests
together under `packages/modules/<machine_name>/`. Use the same name for its
directory and info file. Avoid dependencies on sandbox-only code.

From the repository root, replace `example` with the module's machine name
and register it with the sandbox. Commit the relative link with the source.

```sh
ln -s ../../../packages/modules/example docroot/modules/custom/example
bash sandbox/scripts/check-links
ddev drush cr
```

To export the clipboard alone from a committed checkout, run the following
from the repository root.

```sh
git archive --format=zip --output=layout_builder_clipboard.zip HEAD:packages/modules layout_builder_clipboard
```

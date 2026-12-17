# Drupal modules

[Layout Builder Clipboard](layout_builder_clipboard/) is the first module
available in Webspark Toolkit. Follow its
[installation guide](layout_builder_clipboard/README.md#installation)
to export a ZIP or enable it in the sandbox.

## Add a module to the sandbox

1. Create a directory under `packages/modules/`. Use the module's machine
   name, the short name Drupal uses in filenames. For example, a module
   named `example` needs a file named `example.info.yml`.
2. Keep the module's code, dependencies, tests and README in that directory.
3. From the repository root, replace `example` with your module's machine
   name and create a link to the source.

   ```sh
   ln -s ../../../packages/modules/example docroot/modules/custom/example
   ddev drush cr
   ddev drush pm:list --type=module --format=list | grep -Fx example
   ```

4. Check that the last command prints the module name. The module should
   now appear on the **Extend** page, where you can install it.
5. If the module belongs in everyone's sandbox, add a check for its link in
   [check-links](../../sandbox/scripts/check-links). Commit the link and
   the module source together.

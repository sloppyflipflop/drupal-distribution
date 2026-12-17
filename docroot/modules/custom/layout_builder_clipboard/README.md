# Layout Builder Clipboard

An independent Drupal module developed in a Webspark sandbox. This first
milestone covers module discovery and installation. Enabling the module
does not add editor controls or change existing layouts.

## Verify in the sandbox

From the project root, run these commands with DDEV running.

```sh
ddev drush cr
ddev drush pm:list --type=module --format=list | grep -Fx layout_builder_clipboard
ddev drush en layout_builder_clipboard -y
ddev drush pm:list --type=module --status=enabled --format=list | grep -Fx layout_builder_clipboard
```

Both list commands should print `layout_builder_clipboard`. The first checks
discovery. The second checks that the module is enabled.

## Planned behavior

Each editor can copy one block or section at a time and paste it repeatedly
within the same site. Each paste should create independent editable content
while preserving references to shared media. The module should work without
the sandbox's Playground Isolation module.

## Uninstall

```sh
ddev drush pm:uninstall layout_builder_clipboard
```

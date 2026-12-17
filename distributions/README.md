# Distributions

[Stock Webspark](webspark/) is the only distribution currently supported.
The [sandbox selection](../sandbox/distribution) points to its directory.
Composer installs the profile in the public site. The local sandbox owns its
database, development tools and isolation settings.

## Adding a custom distribution later

Create a sibling directory with its own Composer project, locked dependencies,
installation instructions, release tests and version history. Start with an
export of the stock starter. Give the project its own Composer name and
declare any required modules and themes as separate, versioned dependencies.
Publish those dependencies or bundle their source so another project can
install without this checkout. Avoid copying the sandbox database or DDEV
identity into a release.

A starter can still install the Webspark profile and apply additional
configuration. Create a new installation profile only when its installer needs
to differ. Test new distributions on a separate, empty database with their
own DDEV name. Changing the selector cannot convert an existing Drupal site.

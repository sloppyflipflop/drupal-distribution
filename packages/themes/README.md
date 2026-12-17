# Themes

The current site uses Renovation from Webspark. No custom theme is active.
Keep each new theme in its own directory under `packages/themes/` with
its info file, Composer metadata, assets, components, tests and README.
Declare a required base theme explicitly. A Renovation subtheme requires
Renovation on every destination site. For use outside Webspark, choose
dependencies available on each target site.

## Preview a theme

Replace `example` with the machine name. Run from the repository root.

```sh
bash packages/themes/link-theme example
bash sandbox/scripts/check-links
ddev exec bash sandbox/scripts/check-links
ddev drush cr
ddev drush theme:list
```

The link makes the theme discoverable. Installation and selection remain
separate decisions. Commit the link only if everyone should have that theme
available. To distribute the theme alone after committing its source, run

```sh
git archive --format=zip --output=example.zip HEAD:packages/themes example
```

Include built assets in the release and test on another site with the
declared dependencies. Keep sandbox-only settings outside the package.

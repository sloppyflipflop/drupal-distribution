# Webspark Toolkit

I use Webspark Toolkit to build, test and share Drupal projects for ASU
Webspark. You can use each project on its own or try it in the
[local sandbox](sandbox/).

## Layout Builder Clipboard

While redesigning pages in Webspark, I kept recreating the same components
from scratch. I wanted to reuse the design and still be able to change
the content on each page.

I built [Layout Builder Clipboard](packages/modules/layout_builder_clipboard/)
so you can copy a component and paste it wherever you need it on the same
site. For example, you can copy a Quote block to another page, then change
the quote and the speaker's name without affecting the original.

The module is experimental. Try it on a development site before using it
on a live site.

- [Install the module on your own site](packages/modules/layout_builder_clipboard/README.md#installation)
- [Copy and paste your first block](packages/modules/layout_builder_clipboard/README.md#copy-and-paste-a-block)
- [See what stays shared](packages/modules/layout_builder_clipboard/README.md#what-changes-when-you-edit-a-copy)

## Try the toolkit locally

The sandbox runs Webspark on your computer so you can try changes without
affecting a live site. Follow the [setup guide](sandbox/) to get started.

## Explore the repository

| If you want to… | Start here |
| --- | --- |
| Find a reusable project | [Package guide](packages/) |
| Review the clipboard code or run its tests | [Clipboard developer guide](packages/modules/layout_builder_clipboard/DEVELOPMENT.md) |
| Try a theme you're building | [Theme setup](packages/themes/) |
| See how the sandbox uses Webspark | [Distribution guide](distributions/) |
| Write documentation for a new project | [Writing guide](docs/writing.md) |

This is an independent personal project. For the official Webspark package,
see [ASU Web Platforms on Packagist](https://packagist.org/packages/asuwebplatforms/webspark).

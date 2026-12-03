# Admin assets

The package owns its Vite entry points, JavaScript, SCSS, fonts, icons, images, and build tooling. A host build or deployment runs the following commands from the host root:

```sh
npm --prefix vendor/johnnyxlemonade/admin-platform ci
npm --prefix vendor/johnnyxlemonade/admin-platform run build
```

The build creates the ignored distribution in `vendor/johnnyxlemonade/admin-platform/src/Resources/public`, including hashed assets and `.vite/manifest.json`. With a local Composer path repository, the installed package is a symlink to the package checkout, so source changes can be rebuilt and published without creating a package release.

The host then publishes the generated distribution into its public root with:

```sh
php vendor/bin/lemonade admin:assets:publish
```

The command validates and copies the existing distribution; it does not run Node or Vite. `AdminAssetConfiguration` defaults to `/assets/admin/` and the `assets/admin` directory under the host public root. A host may override both values.

Host frontend assets use a separate build. They do not replace or modify the Admin distribution.

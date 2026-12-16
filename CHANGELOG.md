# Changelog

## 2.0.1 - 2026-12-16

### Package Metadata

- Added package authors and support contacts and clarified the Composer package description.

## 2.0.0 - 2026-12-16

### Uploads and Images

- Persisted authoritative relative storage paths for file and image originals and removed the
  redundant second publication of uploaded images.
- Added replay-aware chunk append and completion handling while retaining transactional database
  mutation and after-commit cleanup.
- Updated file replacement, deletion and image resolution to use the unified storage contract.

### Frontend

- Updated Vite to `8.4.4` and Sass to `1.109.0`, and rebuilt the distributed administration assets.

### Compatibility

- Updated first-party Lemonade dependencies to `^2.0`.

## 1.2.3 - 2026-12-14

### Fixed

- Included the compiled admin asset distribution required by Composer installations.

## 1.2.2 - 2026-12-14

### Fixed

- Exposed the first layout-tab action for new and existing flat Field Builder definitions.

## 1.2.1 - 2026-12-08

### Fixed

- Fixed active layout-tab actions and native drag-and-drop lifecycle in the Field Builder.

### Changed

- Improved the layout-tab drag handle icon and spacing.

## 1.2.0 - 2026-12-07

### Added

- Added reusable AdminEditor tab layouts, nested field rendering context and sortable Field Builder
  tabs.
- Added locale-aware `DateTimeCell::fromDatabase()` formatting with separate raw and display values
  and optional minute precision.
- Added server-side editor lock replacement, navigation cleanup, heartbeat refresh and expired-lock
  pruning.

### Changed

- Dynamic permission synchronization now updates only the permission catalog and never grants new
  permissions to roles or users.
- Permission updates reject non-canonical identifiers before dependency resolution.
- Reworked Sortable, Select, Tabs, Message and PasswordToggle around the shared mount/destroy
  lifecycle, deterministic cleanup and bounded global listeners.
- Replaced the obsolete editor cleanup request with the authenticated administration navigation
  lifecycle.
- Refreshed frontend development dependencies and retained a single production asset build script.

### CI/CD Security

- Pinned external GitHub Actions to verified commit SHAs, disabled persisted checkout credentials in
  read-only workflows and added Dependabot updates for GitHub Actions.

### Development Dependencies

- Pinned PHPStan to `2.4.0`.

### Documentation

- Documented AdminEditor tab layouts and nested rendering behavior.
- Added a security policy for the current stable release and private vulnerability reporting.

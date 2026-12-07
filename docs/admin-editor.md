# AdminEditor

`AdminEditorBuilder` creates an immutable `AdminEditorDefinition` containing a form, fields, blocks, sections, tabs, optional sidebar content, and save controls. `AdminEditorRenderer` renders the definition with an `AdminEditorRenderContext` carrying current values, old input, validation errors, and create or edit mode.

Field definitions describe controls and layout only. Runtime values and errors belong to `AdminEditorRenderContext`. `AdminEditorFieldRenderer` dispatches explicitly by concrete field type; new field behavior requires a concrete immutable definition and a renderer branch.

`EditorDispatcher` accepts only declared fields, checks editor and field permissions, applies the provider validation schema, and delegates persistence to the registered editor provider. A provider may return field-specific transactional errors through `EditorValidationException`.

Full-page editors acquire an edit lock through `EditorLockManager`. Modal editors use the same editor definitions and lock contract through `EditorModalLoader`. Users additionally use record versions for optimistic locking.

Use existing field types and `CustomViewBlock` for module-specific presentation. Do not introduce a parallel editor abstraction for a single module.

`AdminEditorTabsBlock` embeds a complete set of existing `AdminEditorTab`
instances inside another editor block. It requires a stable block ID, unique tab
IDs and exactly one default tab. Root and nested tabs use the same renderer,
markup and `lemonade-tabs` lifecycle; all panels remain in the same form and DOM.

```php
new AdminEditorTabsBlock('content-sections', [
    new AdminEditorTab(
        id: 'details',
        label: 'Details',
        blocks: [$details],
        default: true,
    ),
    new AdminEditorTab(
        id: 'parameters',
        label: 'Parameters',
        blocks: [$parameters],
    ),
]);
```

CMS editors can use `SeoSection::tab()` for the complete SEO and canonical URL
tab. `SeoSection::tabForCapabilities()` independently includes SEO metadata and
canonical URL management and returns `null` when both capabilities are disabled,
so callers do not render an empty tab.

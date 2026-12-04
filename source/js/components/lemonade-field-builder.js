/*!
 * Lemonade Field Builder
 *
 * Edits field presentation and twelve-column layouts using Admin controls.
 * Persistence, validation and permissions belong to the consuming module.
 *
 * @link      https://lemonadeframework.cz/
 * @author    Honza Mudrak <honzamudrak@gmail.com>
 * @copyright Copyright (c) 2026 Honza Mudrak. All rights reserved.
 * @license   Apache-2.0 - see LICENSE
 */
import { I18n } from "../core/lemonade-i18n.js";
import { Sortable } from "./lemonade-sortable.js";
import { normalizeUrlSegment } from "./lemonade-url-segment.js";
import { mountComponents, destroyComponents } from "../lemonade-admin-components.js";
import { FieldBuilderItemEditor } from "./lemonade-field-builder-item-editor.js";

const instances = new WeakMap();
const element = (tag, className = "", text = "") => {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;
    return node;
};
const button = (text, callback, className = "btn btn-light btn-sm") => {
    const node = element("button", className, text);
    node.type = "button";
    node.addEventListener("click", callback);
    return node;
};
const key = () => `new_${crypto.randomUUID()}`;

/**
 * Edits one AdminEditor field definition and its twelve-column layout
 */
export class FieldBuilder {
    /**
     * Initializes field builder state, collaborators and event bindings
     *
     * @param {HTMLElement} root
     */
    constructor(root) {
        this.root = root;
        this.form = root.closest("form");
        this.input = this.form.elements.namedItem(root.dataset.input);
        this.labels = JSON.parse(root.dataset.labels);
        this.kinds = JSON.parse(root.dataset.kinds);
        this.icons = JSON.parse(root.dataset.icons || "{}");
        this.translationPrefix = root.dataset.translationPrefix;
        this.list = root.querySelector("[data-builder-list]");
        this.layout = root.querySelector("[data-builder-layout]");
        this.inspector = root.querySelector("[data-builder-inspector]");
        this.status = root.querySelector("[data-builder-status]");
        this.abort = new AbortController();
        this.inspectorQueue = Promise.resolve();
        this.refreshTranslations();
        this.resetState();
        this.itemEditor = new FieldBuilderItemEditor({
            root: this.root,
            labels: this.labels,
            translationPrefix: this.translationPrefix,
            createAction: (...argumentsList) => this.action(...argumentsList),
            createButton: button,
            createTextNode: (...argumentsList) => this.textNode(...argumentsList),
            onApply: () => {
                this.changed();
                this.showInspector();
            },
        });
        this.bindEvents();
        this.render();
        this.showInspector();
    }

    /**
     * Exposes the currently active modal for compatibility
     *
     * @returns {object|null}
     */
    get modal() {
        return this.itemEditor.modal;
    }

    /**
     * Restores builder state from its canonical hidden input
     *
     * @returns {void}
     */
    resetState() {
        this.state = JSON.parse(this.input.value);
        this.selected = this.state.fields.find((field) => !field.archived)?.key;
    }

    /**
     * Registers field builder events with one abortable lifecycle
     *
     * @returns {void}
     */
    bindEvents() {
        const options = { signal: this.abort.signal };
        document.addEventListener("lemonade:locale:changed", () => this.handleLocaleChange(), options);
        this.root.addEventListener("dragstart", (event) => this.handlePaletteDragStart(event), options);
        this.root.addEventListener("dragend", () => {
            this.dragKind = null;
        }, options);
        this.root.addEventListener("click", (event) => this.handleBuilderClick(event), options);
        this.layout.addEventListener("dragover", (event) => this.handleLayoutDragOver(event), options);
        this.layout.addEventListener("drop", (event) => this.handleLayoutDrop(event), options);
        this.layout.addEventListener("dragend", () => this.handleLayoutDragEnd(), options);
        this.layout.addEventListener("lemonade:sortable:change", (event) => this.sorted(event), options);
        this.layout.addEventListener("lemonade:sortable:drop-zone", (event) => this.handleLayoutDropZone(event), options);
        this.inspector.addEventListener("input", (event) => this.inspect(event), options);
        this.inspector.addEventListener("change", (event) => this.inspect(event), options);
        this.form.addEventListener("lemonade:dirty-state:discard", () => this.handleDiscard(), options);
        this.bindDefinitionCode();
    }

    /**
     * Refreshes translated presentation after an Admin locale change
     *
     * @returns {void}
     */
    handleLocaleChange() {
        this.refreshTranslations();
        this.status.textContent = "";
        this.render();
        this.showInspector();
    }

    /**
     * Starts copying a field type from the builder palette
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    handlePaletteDragStart(event) {
        const palette = event.target.closest("[data-builder-add]");
        if (!palette) {
            return;
        }
        this.dragKind = palette.dataset.builderAdd;
        event.dataTransfer.effectAllowed = "copy";
        event.dataTransfer.setData("text/plain", this.dragKind);
    }

    /**
     * Enables a copy drop effect while a palette field is active
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    handleLayoutDragOver(event) {
        if (!this.dragKind) {
            return;
        }
        event.preventDefault();
        event.dataTransfer.dropEffect = "copy";
    }

    /**
     * Adds the dragged palette field at its selected row position
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    handleLayoutDrop(event) {
        if (!this.dragKind) {
            return;
        }
        event.preventDefault();
        const position = event.target.closest("[data-position]")?.dataset.position;
        const rowIndex = position === undefined ? this.state.rows.length : Number(position);
        this.add(this.dragKind, rowIndex);
        this.dragKind = null;
    }

    /**
     * Restores canonical rendering after a native drag completes
     *
     * @returns {void}
     */
    handleLayoutDragEnd() {
        queueMicrotask(() => {
            if (!this.abort.signal.aborted) {
                this.render();
            }
        });
    }

    /**
     * Handles palette add controls through the builder root
     *
     * @param {MouseEvent} event
     * @returns {void}
     */
    handleBuilderClick(event) {
        const add = event.target.closest("[data-builder-add]");
        if (add) {
            this.add(add.dataset.builderAdd);
        }
    }

    /**
     * Moves a sorted field into a newly inserted layout row
     *
     * @param {CustomEvent} event
     * @returns {void}
     */
    handleLayoutDropZone(event) {
        const field = this.field(event.detail.itemId);
        if (!field) {
            return;
        }
        for (const row of this.state.rows) {
            row.columns = row.columns.filter((column) => column.field !== field.key);
        }
        this.state.rows.splice(Number(event.target.dataset.position), 0, {
            columns: [{ field: field.key, span: Number(field.span || 12) }],
        });
        this.changed();
    }

    /**
     * Restores persisted state after the form discards changes
     *
     * @returns {void}
     */
    handleDiscard() {
        this.itemEditor.close();
        this.resetState();
        this.render();
        this.showInspector();
    }

    /**
     * Generates a definition code until the user edits it manually
     *
     * @returns {void}
     */
    bindDefinitionCode() {
        const nameInput = this.form.elements.namedItem(this.root.dataset.nameInput);
        const codeInput = this.form.elements.namedItem(this.root.dataset.codeInput);
        if (nameInput && codeInput && !codeInput.readOnly) {
            let manual = Boolean(codeInput.value);
            const options = { signal: this.abort.signal };
            codeInput.addEventListener("input", () => {
                manual = true;
            }, options);
            nameInput.addEventListener("input", () => {
                if (!manual) {
                    codeInput.value = normalizeUrlSegment(nameInput.value, 64).replace(/-/g, "_");
                }
            }, options);
        }
    }

    /**
     * Finds a field by its stable client key
     *
     * @param {string} id
     * @returns {object|undefined}
     */
    field(id) {
        return this.state.fields.find((field) => field.key === id);
    }

    /**
     * Creates a field code that is unique in the current definition
     *
     * @param {string} kind
     * @returns {string}
     */
    uniqueFieldCode(kind) {
        const used = new Set(this.state.fields.map((field) => String(field.code || "").trim()));
        let code = kind;
        let suffix = 2;
        while (used.has(code)) {
            code = `${kind}_${suffix++}`;
        }
        return code;
    }

    /**
     * Adds one field at a selected layout row position
     *
     * @param {string} kind
     * @param {number} position
     * @returns {void}
     */
    add(kind, position = this.state.rows.length) {
        const template = this.root.querySelector(`[data-builder-inspector-template="${kind}"]`);
        const localizable = template.content.querySelector('[name="localized"]') !== null;
        const field = {
            key: key(),
            name: this.kinds[kind],
            code: this.uniqueFieldCode(kind),
            kind,
            required: 0,
            localized: localizable ? 1 : 0,
            help: "",
            default_value: "",
            span: 12,
            options: [],
            children: [],
            archived: false,
        };
        if (kind === "decimal") {
            field.decimal_places = 2;
        }
        this.state.fields.push(field);
        this.state.rows.splice(position, 0, { columns: [{ field: field.key, span: 12 }] });
        this.selected = field.key;
        this.changed();
        this.showInspector();
    }

    /**
     * Normalizes state, updates the form value and renders the layout
     *
     * @returns {void}
     */
    changed() {
        this.state.rows = this.state.rows.filter((row) => row.columns.length);
        const order = this.state.rows.flatMap((row) => row.columns.map((column) => column.field));
        const position = (field) => {
            const index = order.indexOf(field.key);
            return index < 0 ? 1000 : index;
        };
        this.state.fields.sort((first, second) => position(first) - position(second));
        this.input.value = JSON.stringify(this.state);
        this.input.dispatchEvent(new Event("input", { bubbles: true }));
        this.render();
    }

    /**
     * Applies the current shared Sortable order to builder state
     *
     * @param {CustomEvent} event
     * @returns {void}
     */
    sorted(event) {
        event.stopPropagation();
        const rows = [...this.layout.querySelectorAll("[data-builder-row]")].map((node) => {
            const original = this.state.rows[Number(node.dataset.builderRow)];
            const columns = [...node.querySelectorAll(":scope > [data-lemonade-sortable-item]")]
                .map((item) => ({
                    field: item.dataset.lemonadeSortableItem,
                    span: Number(this.field(item.dataset.lemonadeSortableItem).span || 12),
                }));
            return { ...original, columns };
        });
        if (rows.some((row) => this.rowWidth(row) > 12)) {
            this.status.textContent = this.labels.capacity;
            this.render();
            return;
        }
        this.state.rows = rows;
        this.changed();
    }

    /**
     * Selects a field for layout and inspector presentation
     *
     * @param {object} field
     * @returns {void}
     */
    select(field) {
        this.selected = field.key;
        this.render();
        this.showInspector();
    }

    /**
     * Refreshes builder labels from the current client translation catalog
     *
     * @returns {void}
     */
    refreshTranslations() {
        for (const [group, values] of [["builder", this.labels], ["kinds", this.kinds]]) {
            for (const name of Object.keys(values)) {
                const key = `${this.translationPrefix}.${group}.${name}`;
                const value = I18n.t(key);
                if (value !== key) {
                    values[name] = value;
                }
            }
        }
    }

    /**
     * Creates a text node backed by the builder translation group
     *
     * @param {string} tag
     * @param {string} label
     * @param {string} className
     * @returns {HTMLElement}
     */
    textNode(tag, label, className = "") {
        const node = element(tag, className, this.labels[label]);
        node.dataset.lemonadeI18n = `${this.translationPrefix}.builder.${label}`;
        return node;
    }

    /**
     * Creates a translated button used by field builder views
     *
     * @param {string} label
     * @param {Function} callback
     * @param {string} className
     * @param {string|null} icon
     * @returns {HTMLButtonElement}
     */
    action(label, callback, className = "btn btn-light btn-sm", icon = null) {
        const node = button("", callback, className);
        if (icon) {
            const symbol = element("i", `bi bi-${icon} me-2`);
            symbol.setAttribute("aria-hidden", "true");
            node.append(symbol);
        }
        node.append(this.textNode("span", label));
        return node;
    }

    /**
     * Creates a translated empty state with an optional palette shortcut
     *
     * @param {string} icon
     * @param {string} title
     * @param {string} description
     * @param {boolean} add
     * @returns {HTMLElement}
     */
    emptyState(icon, title, description, add = false) {
        const node = element("div", "lm-field-builder-empty");
        const symbol = element("i", `bi bi-${icon}`);
        symbol.setAttribute("aria-hidden", "true");
        node.append(symbol, this.textNode("h3", title), this.textNode("p", description));
        if (add) {
            node.append(this.action(
                "add_first",
                () => this.root.querySelector("[data-builder-add]")?.focus(),
                "btn btn-primary",
                "plus-lg",
            ));
        }
        return node;
    }

    /**
     * Moves a field through the same width constraints as pointer sorting
     *
     * @param {string} fieldKey
     * @param {number} offset
     * @returns {void}
     */
    move(fieldKey, offset) {
        const positions = this.state.rows.flatMap((row) => row.columns.map(
            (column, index) => ({ row, column, index }),
        ));
        const index = positions.findIndex((item) => item.column.field === fieldKey);
        const source = positions[index];
        const target = positions[index + offset];
        if (!source || !target) {
            return;
        }

        const crossesRows = source.row !== target.row;
        const sourceWidth = this.rowWidth(source.row) - source.column.span + target.column.span;
        const targetWidth = this.rowWidth(target.row) - target.column.span + source.column.span;
        if (crossesRows && (sourceWidth > 12 || targetWidth > 12)) {
            this.status.textContent = this.labels.capacity;
            return;
        }
        [source.row.columns[source.index], target.row.columns[target.index]] = [
            target.column,
            source.column,
        ];
        this.changed();
        this.focusHandle(fieldKey);
    }

    /**
     * Returns the occupied width of one layout row
     *
     * @param {object} row
     * @returns {number}
     */
    rowWidth(row) {
        return row.columns.reduce((total, column) => total + column.span, 0);
    }

    /**
     * Restores focus to a field's sortable handle after keyboard movement
     *
     * @param {string} fieldKey
     * @returns {void}
     */
    focusHandle(fieldKey) {
        const selector = `[data-lemonade-sortable-item="${CSS.escape(fieldKey)}"] [data-lemonade-sortable-handle]`;
        this.layout.querySelector(selector)?.focus();
    }

    /**
     * Moves a field from a shared row into its own following row
     *
     * @param {string} fieldKey
     * @returns {void}
     */
    ownRow(fieldKey) {
        const index = this.state.rows.findIndex((row) => row.columns.some((column) => column.field === fieldKey));
        if (index < 0 || this.state.rows[index].columns.length === 1) {
            return;
        }
        const row = this.state.rows[index];
        const column = row.columns.find((item) => item.field === fieldKey);
        row.columns = row.columns.filter((item) => item !== column);
        this.state.rows.splice(index + 1, 0, { columns: [column] });
        this.changed();
        this.focusHandle(fieldKey);
    }

    /**
     * Renders archived fields and the canonical sortable layout
     *
     * @returns {void}
     */
    render() {
        Sortable.destroy(this.layout);
        this.list.replaceChildren();
        this.layout.replaceChildren();
        this.renderArchivedFields();

        if (!this.state.rows.length) {
            this.layout.append(this.emptyState("window-plus", "empty_title", "empty", true));
            return;
        }

        this.layout.append(this.createLayoutDropZone(0));
        this.state.rows.forEach((row, index) => {
            this.layout.append(
                this.createLayoutRow(row, index),
                this.createLayoutDropZone(index + 1),
            );
        });
        Sortable.mount(this.layout);
    }

    /**
     * Renders archived fields in their existing restore list
     *
     * @returns {void}
     */
    renderArchivedFields() {
        const archivedFields = this.state.fields.filter((field) => field.archived);
        this.root.querySelector("[data-builder-archived]").hidden = archivedFields.length === 0;

        for (const field of archivedFields) {
            const select = button("", () => this.select(field), "lm-form-editor-field");
            const icon = element("i", `bi bi-${this.icons[field.kind] || "input-cursor-text"}`);
            icon.setAttribute("aria-hidden", "true");
            select.append(icon, element("span", "lm-form-editor-field-copy", field.name));
            this.list.append(select);
        }
    }

    /**
     * Creates one drop zone between layout rows
     *
     * @param {number} position
     * @returns {HTMLElement}
     */
    createLayoutDropZone(position) {
        const last = position === this.state.rows.length;
        const className = `lm-form-layout-drop-zone${last ? " lm-field-builder-drop-last" : ""}`;
        const zone = element("div", className);
        if (last) {
            const icon = element("i", "bi bi-box-arrow-in-down");
            icon.setAttribute("aria-hidden", "true");
            zone.append(icon);
        }
        zone.append(this.textNode("span", last ? "drop_more" : "new_row"));
        zone.dataset.lemonadeSortableDropZone = "";
        zone.dataset.lemonadeSortableGroup = this.input.id;
        zone.dataset.position = position;
        return zone;
    }

    /**
     * Creates one sortable twelve-column layout row
     *
     * @param {object} row
     * @param {number} index
     * @returns {HTMLElement}
     */
    createLayoutRow(row, index) {
        const shell = element("div", "lm-form-layout-row");
        const columns = element("div", "row g-2 lm-form-layout-row-columns");
        columns.dataset.builderRow = index;
        columns.dataset.lemonadeSortable = "";
        columns.dataset.lemonadeSortableGroup = this.input.id;

        for (const column of row.columns) {
            columns.append(this.createLayoutColumn(column));
        }
        shell.append(columns);
        return shell;
    }

    /**
     * Creates one field column with its selection and movement controls
     *
     * @param {object} column
     * @returns {HTMLElement}
     */
    createLayoutColumn(column) {
        const field = this.field(column.field);
        field.span = column.span;

        const node = element("div", `col-${column.span}`);
        node.dataset.lemonadeSortableItem = field.key;
        node.append(this.createFieldCard(field, column.span));
        return node;
    }

    /**
     * Creates the complete interactive card for one layout field
     *
     * @param {object} field
     * @param {number} span
     * @returns {HTMLElement}
     */
    createFieldCard(field, span) {
        const selected = field.key === this.selected;
        const card = element("div", `lm-form-layout-column-card${selected ? " is-selected" : ""}`);

        const handle = button("", () => this.select(field), "btn lm-field-builder-icon-button");
        handle.dataset.lemonadeSortableHandle = "";
        handle.title = this.labels.move_help;
        handle.setAttribute("aria-label", `${field.name}: ${this.labels.move_help}`);
        handle.append(element("i", "bi bi-grip-vertical"));
        handle.addEventListener("keydown", (event) => this.handleFieldMoveKeydown(event, field));

        const select = button("", () => this.select(field), "lm-field-builder-select");
        select.setAttribute("aria-pressed", String(selected));
        const icon = element("i", `bi bi-${this.icons[field.kind] || "input-cursor-text"}`);
        icon.setAttribute("aria-hidden", "true");
        const copy = element("span", "lm-form-editor-field-copy");
        copy.append(
            element("strong", "", field.name),
            element("small", "", this.kinds[field.kind]),
        );
        select.append(icon, copy);

        card.append(
            handle,
            select,
            this.createFieldWidthControl(field, span),
            this.createFieldMenu(field),
        );
        return card;
    }

    /**
     * Moves a focused field through the same constraints as pointer sorting
     *
     * @param {KeyboardEvent} event
     * @param {object} field
     * @returns {void}
     */
    handleFieldMoveKeydown(event, field) {
        if (!event.altKey || !["ArrowUp", "ArrowDown"].includes(event.key)) {
            return;
        }
        event.preventDefault();
        this.move(field.key, event.key === "ArrowUp" ? -1 : 1);
    }

    /**
     * Creates the field actions menu
     *
     * @param {object} field
     * @returns {HTMLElement}
     */
    createFieldMenu(field) {
        const menu = element("details", "lm-field-builder-menu");
        const summary = element("summary");
        summary.setAttribute("aria-label", this.labels.field_actions);
        summary.append(element("i", "bi bi-three-dots-vertical"));

        const actions = element("div");
        actions.append(
            this.action("move_up", () => this.move(field.key, -1)),
            this.action("move_down", () => this.move(field.key, 1)),
            this.action("own_row", () => this.ownRow(field.key)),
        );
        menu.append(summary, actions);
        return menu;
    }

    /**
     * Creates the field width shortcut
     *
     * @param {object} field
     * @param {number} span
     * @returns {HTMLButtonElement}
     */
    createFieldWidthControl(field, span) {
        const width = button(
            `${span} / 12`,
            () => this.focusFieldWidth(field),
            "lm-form-layout-span",
        );
        width.title = this.labels.edit_width;
        width.setAttribute("aria-label", `${field.name}: ${this.labels.edit_width}, ${span} / 12`);
        return width;
    }

    /**
     * Selects a field and focuses its width setting after the inspector mounts
     *
     * @param {object} field
     * @returns {void}
     */
    focusFieldWidth(field) {
        this.select(field);
        void this.inspectorQueue.then(() => {
            const tabs = this.inspector.querySelector("[data-lemonade-tabs]");
            tabs?.lemonadeTabs?.activate(tabs.querySelector('[data-builder-tab="display"]'));
            const control = this.inspector.querySelector('[data-builder-property="span"]');
            const target = control?.lemonadeSelect?.trigger || control;
            target?.scrollIntoView({ block: "nearest" });
            target?.focus();
        }).catch((error) => console.error("Unable to focus field width.", error));
    }

    /**
     * Populates select defaults from their current field options
     *
     * @param {HTMLSelectElement} control
     * @param {object} field
     * @returns {void}
     */
    populateOptions(control, field) {
        control.replaceChildren(new Option(this.labels.no_default, ""));
        for (const option of field.options) {
            control.add(new Option(option.name, option.code));
        }
    }

    /**
     * Queues an inspector render behind the current component lifecycle
     *
     * @returns {void}
     */
    showInspector() {
        this.inspectorQueue = this.inspectorQueue
            .then(() => this.renderInspector())
            .catch((error) => this.handleInspectorError(error));
    }

    /**
     * Replaces the inspector while preserving mounted Admin components
     *
     * @returns {Promise<void>}
     */
    async renderInspector() {
        this.inspectorBusy = true;
        try {
            this.rememberInspectorTab();
            this.unbindRichText?.();
            this.unbindRichText = null;
            await destroyComponents(this.inspector);
            if (this.abort.signal.aborted) {
                return;
            }

            this.inspector.replaceChildren();
            const field = this.field(this.selected);
            if (!field) {
                this.inspector.append(this.emptyState("gear", "choose_field", "choose_field_help"));
                return;
            }
            if (field.archived) {
                this.inspector.append(this.action("restore", () => this.restoreField(field)));
                return;
            }

            await this.renderFieldInspector(field);
        } finally {
            this.inspectorBusy = false;
        }
    }

    /**
     * Remembers the selected inspector tab across field renders
     *
     * @returns {void}
     */
    rememberInspectorTab() {
        const selectedTab = this.inspector.querySelector('[role="tab"][aria-selected="true"]');
        this.inspectorTab = selectedTab?.dataset.builderTab || this.inspectorTab;
    }

    /**
     * Restores an archived field to a full-width row
     *
     * @param {object} field
     * @returns {void}
     */
    restoreField(field) {
        field.archived = false;
        this.state.rows.push({ columns: [{ field: field.key, span: 12 }] });
        this.changed();
        this.showInspector();
    }

    /**
     * Renders and mounts settings for one active field
     *
     * @param {object} field
     * @returns {Promise<void>}
     */
    async renderFieldInspector(field) {
        const template = this.root.querySelector(`[data-builder-inspector-template="${field.kind}"]`);
        this.inspector.append(template.content.cloneNode(true));
        this.populateInspectorControls(field);
        this.populateInspectorActions(field);
        await I18n.apply(this.inspector);
        await mountComponents(this.inspector);
        this.restoreInspectorTab();
        this.bindInspectorRichText();
    }

    /**
     * Maps field state into controls cloned from the AdminEditor template
     *
     * @param {object} field
     * @returns {void}
     */
    populateInspectorControls(field) {
        for (const control of this.inspector.querySelectorAll("[name]")) {
            const property = control.name;
            control.removeAttribute("name");
            if (control.type === "hidden") {
                continue;
            }

            control.dataset.builderProperty = property;
            control.dataset.builderField = field.key;
            if (property === "default_value" && field.kind === "select") {
                this.populateOptions(control, field);
            }
            control.value = field[property] ?? "";
            if (control.type === "checkbox") {
                control.value = "1";
                control.checked = String(field[property]) === "1";
            }
            if (property === "code") {
                control.readOnly = Boolean(field.id);
            }
            if (property === "html_id") {
                control.placeholder = `field-${field.code || field.key}`;
            }
        }
    }

    /**
     * Adds field-specific and archive actions to the inspector
     *
     * @param {object} field
     * @returns {void}
     */
    populateInspectorActions(field) {
        const actions = this.inspector.querySelector("[data-builder-field-actions]");
        if (field.kind === "select") {
            actions.append(this.action(
                "options",
                () => this.editOptions(field),
                "btn btn-outline-primary btn-sm",
                "list-ul",
            ));
        }
        if (field.kind === "repeater") {
            actions.append(this.action(
                "repeater_fields",
                () => this.editRepeaterFields(field),
                "btn btn-outline-primary btn-sm",
                "list-ul",
            ));
        }
        actions.append(this.action(
            field.id ? "archive" : "remove_field",
            () => this.archiveField(field),
            "btn btn-outline-danger btn-sm",
            field.id ? "archive" : "trash",
        ));
    }

    /**
     * Archives a stored field or removes an unsaved field from state
     *
     * @param {object} field
     * @returns {void}
     */
    archiveField(field) {
        field.archived = true;
        for (const row of this.state.rows) {
            row.columns = row.columns.filter((column) => column.field !== field.key);
        }
        if (!field.id) {
            this.state.fields = this.state.fields.filter((item) => item !== field);
        }
        this.changed();
        this.showInspector();
    }

    /**
     * Restores the previously active tab after shared components mount
     *
     * @returns {void}
     */
    restoreInspectorTab() {
        const tabs = this.inspector.querySelector("[data-lemonade-tabs]");
        const activeTab = tabs?.querySelector(
            `[data-builder-tab="${this.inspectorTab || "properties"}"]`,
        );
        if (activeTab) {
            tabs.lemonadeTabs?.activate(activeTab);
        }
    }

    /**
     * Synchronizes changes emitted by the mounted rich text editor
     *
     * @returns {void}
     */
    bindInspectorRichText() {
        const control = this.inspector.querySelector('[data-builder-property="default_value"]');
        const editor = control?.lemonadeJoditRichText?.editor;
        if (!editor) {
            return;
        }

        const synchronize = () => this.inspect({ target: control });
        editor.e.on("change", synchronize);
        this.unbindRichText = () => editor.e.off("change", synchronize);
    }

    /**
     * Reports inspector lifecycle failures without reviving a destroyed builder
     *
     * @param {Error} error
     * @returns {void}
     */
    handleInspectorError(error) {
        if (!this.abort.signal.aborted) {
            this.status.textContent = this.labels.error;
        }
        console.error("Unable to mount field settings.", error);
    }

    /**
     * Applies one inspector control value to the selected field
     *
     * @param {Event|object} event
     * @returns {void}
     */
    inspect(event) {
        const control = event.target;
        const property = control.dataset.builderProperty;
        const field = this.field(this.selected);
        const belongsToField = control.dataset.builderField === field?.key;
        if (!property || !field || this.inspectorBusy || !belongsToField) {
            return;
        }
        if (property === "span" && !this.updateFieldSpan(field, control)) {
            return;
        }

        const value = control.type === "checkbox"
            ? (control.checked ? 1 : 0)
            : (control.lemonadeJoditRichText?.editor?.value ?? control.value);
        if (String(field[property] ?? "") === String(value)) {
            return;
        }

        field[property] = value;
        this.status.textContent = "";
        this.changed();
    }

    /**
     * Updates a field span when its row remains within twelve columns
     *
     * @param {object} field
     * @param {HTMLElement} control
     * @returns {boolean}
     */
    updateFieldSpan(field, control) {
        const row = this.state.rows.find(
            (item) => item.columns.some((column) => column.field === field.key),
        );
        const span = Number(control.value);
        const width = row.columns.reduce(
            (sum, column) => sum + (column.field === field.key ? span : column.span),
            0,
        );
        if (width > 12) {
            control.value = field.span;
            this.status.textContent = this.labels.capacity;
            return false;
        }

        row.columns.find((column) => column.field === field.key).span = span;
        return true;
    }

    /**
     * Opens the field option editor through its dedicated collaborator
     *
     * @param {object} field
     * @returns {void}
     */
    editOptions(field) {
        this.itemEditor.editOptions(field);
    }

    /**
     * Opens the repeatable child field editor through its dedicated collaborator
     *
     * @param {object} field
     * @returns {void}
     */
    editRepeaterFields(field) {
        this.itemEditor.editRepeaterFields(field);
    }

    /**
     * Releases modal, inspector and sortable component lifecycles
     *
     * @returns {Promise<void>}
     */
    async destroy() {
        this.abort.abort();
        this.itemEditor.destroy();
        await this.inspectorQueue;
        this.unbindRichText?.();
        await destroyComponents(this.inspector);
        Sortable.destroy(this.layout);
    }
}

/**
 * Mounts field builders under a DOM root
 *
 * @param {Document|HTMLElement} root
 * @returns {void}
 */
export function mount(root = document) {
    const nodes = [
        ...(root.matches?.("[data-lemonade-field-builder]") ? [root] : []),
        ...root.querySelectorAll("[data-lemonade-field-builder]"),
    ];
    for (const node of nodes) {
        if (!instances.has(node)) {
            instances.set(node, new FieldBuilder(node));
        }
    }
}

/**
 * Destroys field builders under a DOM root
 *
 * @param {Document|HTMLElement} root
 * @returns {Promise<void>}
 */
export async function destroy(root = document) {
    const nodes = [
        ...(root.matches?.("[data-lemonade-field-builder]") ? [root] : []),
        ...root.querySelectorAll("[data-lemonade-field-builder]"),
    ];
    for (const node of nodes) {
        await instances.get(node)?.destroy();
        instances.delete(node);
    }
}

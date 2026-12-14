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
import { Modal } from "./lemonade-modal.js";
import { Sortable } from "./lemonade-sortable.js";
import { Tabs } from "./lemonade-tabs.js";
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
        return this.tabModal || this.itemEditor.modal;
    }

    /**
     * Restores builder state from its canonical hidden input
     *
     * @returns {void}
     */
    resetState() {
        this.state = JSON.parse(this.input.value);
        this.state.tabs = Array.isArray(this.state.tabs) ? this.state.tabs : [];
        this.activeTab = this.state.tabs.some((tab) => tab.key === this.activeTab)
            ? this.activeTab
            : this.state.tabs[0]?.key;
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
        this.layout.addEventListener("lemonade:tabs:activated", (event) => this.handleLayoutTabActivated(event), options);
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
        const target = event.target.closest("[data-position]");
        const position = target === null ? null : Number(target.dataset.position);
        const tabKey = target?.dataset.tab || this.activeTab;
        this.add(this.dragKind, position, tabKey);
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
        this.insertRow({
            columns: [{ field: field.key, span: Number(field.span || 12) }],
            ...(event.target.dataset.tab ? { tab: event.target.dataset.tab } : {}),
        }, Number(event.target.dataset.position), event.target.dataset.tab);
        this.changed();
    }

    /**
     * Remembers the active layout tab selected by the shared tabs component
     *
     * @param {CustomEvent} event
     * @returns {void}
     */
    handleLayoutTabActivated(event) {
        const tabKey = event.target.dataset.builderTabPanel;
        if (tabKey) {
            this.activeTab = tabKey;
            this.layout.querySelector(".lm-field-builder-tab-actions")
                ?.replaceWith(this.createTabActions());
        }
    }

    /**
     * Restores persisted state after the form discards changes
     *
     * @returns {void}
     */
    handleDiscard() {
        this.itemEditor.close();
        this.tabModal?.close();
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
     * @param {number|null} position
     * @param {string|null} tabKey
     * @returns {void}
     */
    add(kind, position = null, tabKey = this.activeTab) {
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
        this.insertRow({ columns: [{ field: field.key, span: 12 }] }, position, tabKey);
        this.selected = field.key;
        this.changed();
        this.showInspector();
    }

    /**
     * Inserts a row at a local position in the selected tab or flat layout
     *
     * @param {object} row
     * @param {number|null} position
     * @param {string|null} tabKey
     * @returns {void}
     */
    insertRow(row, position = null, tabKey = this.activeTab) {
        if (this.state.tabs.length === 0) {
            this.state.rows.splice(position ?? this.state.rows.length, 0, row);
            return;
        }

        const selectedTab = this.state.tabs.some((tab) => tab.key === tabKey)
            ? tabKey
            : this.state.tabs[0].key;
        row.tab = selectedTab;
        const tabRows = this.state.rows
            .map((item, index) => ({ item: item, index: index }))
            .filter((entry) => entry.item.tab === selectedTab);
        if (position !== null && position < tabRows.length) {
            this.state.rows.splice(tabRows[position].index, 0, row);
            return;
        }
        if (tabRows.length > 0) {
            this.state.rows.splice(tabRows[tabRows.length - 1].index + 1, 0, row);
            return;
        }
        this.state.rows.push(row);
    }

    /**
     * Normalizes state, updates the form value and renders the layout
     *
     * @returns {void}
     */
    changed() {
        this.state.rows = this.state.rows.filter((row) => row.columns.length);
        if (this.state.tabs.length > 0) {
            const tabKeys = new Set(this.state.tabs.map((tab) => tab.key));
            const fallbackTab = this.state.tabs[0].key;
            this.state.rows.forEach((row) => {
                if (!tabKeys.has(row.tab)) {
                    row.tab = fallbackTab;
                }
            });
            this.state.rows = this.state.tabs.flatMap(
                (tab) => this.state.rows.filter((row) => row.tab === tab.key),
            );
        } else {
            this.state.rows.forEach((row) => delete row.tab);
        }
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
     * Applies the current shared Sortable order to tabs or layout rows
     *
     * @param {CustomEvent} event
     * @returns {void}
     */
    sorted(event) {
        event.stopPropagation();
        if (event.target.matches("[data-builder-tab-list]")) {
            const tabsByKey = new Map(this.state.tabs.map((tab) => [tab.key, tab]));
            const orderedTabs = event.detail.orderedIds
                .map((tabKey) => tabsByKey.get(tabKey))
                .filter((tab) => tab !== undefined);
            if (orderedTabs.length !== this.state.tabs.length) {
                this.render();
                return;
            }
            this.state.tabs = orderedTabs;
            this.changed();
            return;
        }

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
        const rows = this.state.tabs.length === 0
            ? this.state.rows
            : this.state.rows.filter((row) => row.tab === this.activeTab);
        const positions = rows.flatMap((row) => row.columns.map(
            (column, index) => ({ row: row, column: column, index: index }),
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
        this.state.rows.splice(index + 1, 0, {
            columns: [column],
            ...(row.tab ? { tab: row.tab } : {}),
        });
        this.changed();
        this.focusHandle(fieldKey);
    }

    /**
     * Renders archived fields and the canonical sortable layout
     *
     * @returns {void}
     */
    render() {
        Tabs.destroy(this.layout);
        Sortable.destroy(this.layout);
        this.list.replaceChildren();
        this.layout.replaceChildren();
        this.layout.classList.remove("lm-tabs", "lm-field-builder-layout-tabs");
        this.layout.removeAttribute("data-lemonade-tabs");
        this.renderArchivedFields();

        if (this.state.tabs.length > 0) {
            this.renderTabbedLayout();
            return;
        }

        this.layout.append(this.createTabActions());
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
     * Renders configured layout tabs and their complete in-DOM row panels
     *
     * @returns {void}
     */
    renderTabbedLayout() {
        this.layout.classList.add("lm-tabs", "lm-field-builder-layout-tabs");
        this.layout.dataset.lemonadeTabs = "";
        const tabList = element("div", "lm-tabs-list");
        tabList.setAttribute("role", "tablist");
        tabList.dataset.builderTabList = "";
        tabList.dataset.lemonadeSortable = "";
        tabList.dataset.lemonadeSortableAxis = "horizontal";
        const panels = element("div", "lm-tab-panels");

        for (const tab of this.state.tabs) {
            const active = tab.key === this.activeTab;
            const panelId = `${this.input.id}-layout-${tab.key}`;
            const buttonId = `${panelId}-button`;
            const control = element("button", `lm-tab${active ? " is-active" : ""}`);
            control.type = "button";
            control.id = buttonId;
            control.dataset.lemonadeSortableItem = tab.key;
            control.setAttribute("role", "tab");
            control.setAttribute("aria-controls", panelId);
            control.setAttribute("aria-selected", String(active));
            control.tabIndex = active ? 0 : -1;
            const handle = element("span");
            handle.dataset.lemonadeSortableHandle = "";
            handle.setAttribute("aria-hidden", "true");
            handle.append(element("i", "bi bi-arrows-move"));
            control.append(handle, document.createTextNode(tab.name));
            tabList.append(control);

            const panel = element("section", "lm-tab-panel");
            panel.id = panelId;
            panel.dataset.builderTabPanel = tab.key;
            panel.setAttribute("role", "tabpanel");
            panel.setAttribute("aria-labelledby", buttonId);
            panel.hidden = !active;
            this.renderTabRows(panel, tab);
            panels.append(panel);
        }

        this.layout.append(tabList, this.createTabActions(), panels);
        Tabs.create(this.layout);
        Sortable.mount(this.layout);
    }

    /**
     * Renders rows belonging to one layout tab while preserving global row identities
     *
     * @param {HTMLElement} panel
     * @param {object} tab
     * @returns {void}
     */
    renderTabRows(panel, tab) {
        const rows = this.state.rows
            .map((row, index) => ({ row: row, index: index }))
            .filter((entry) => entry.row.tab === tab.key);
        const layout = element("div", "lm-form-layout-rows");
        if (rows.length === 0) {
            layout.append(this.emptyState("window-plus", "tab_empty_title", "tab_empty", true));
            panel.append(layout);
            return;
        }

        layout.append(this.createLayoutDropZone(0, tab.key, false));
        rows.forEach((entry, position) => {
            layout.append(
                this.createLayoutRow(entry.row, entry.index),
                this.createLayoutDropZone(position + 1, tab.key, position === rows.length - 1),
            );
        });
        panel.append(layout);
    }

    /**
     * Creates the first-tab action or complete controls for the active layout tab
     *
     * @returns {HTMLElement}
     */
    createTabActions() {
        const actions = element("div", "lm-field-builder-tab-actions");
        const activeIndex = this.state.tabs.findIndex((tab) => tab.key === this.activeTab);
        actions.append(this.action("add_tab", () => this.editTab(), "btn btn-outline-primary btn-sm", "plus-lg"));
        if (activeIndex < 0) {
            return actions;
        }

        actions.append(
            this.action("rename_tab", () => this.editTab(this.state.tabs[activeIndex]), "btn btn-light btn-sm", "pencil"),
            this.action("move_tab_left", () => this.moveTab(activeIndex, -1), "btn btn-light btn-sm", "arrow-left"),
            this.action("move_tab_right", () => this.moveTab(activeIndex, 1), "btn btn-light btn-sm", "arrow-right"),
            this.action("remove_tab", () => this.removeTab(this.state.tabs[activeIndex]), "btn btn-outline-danger btn-sm", "trash"),
        );
        actions.children[2].disabled = activeIndex <= 0;
        actions.children[3].disabled = activeIndex < 0 || activeIndex >= this.state.tabs.length - 1;
        return actions;
    }

    /**
     * Opens the shared modal for creating or renaming one layout tab
     *
     * @param {object|null} tab
     * @returns {void}
     */
    editTab(tab = null) {
        this.tabModal?.destroy();
        const modal = Modal.create({ size: "small", centered: true });
        const content = element("div", "lm-field-builder-options");
        const heading = element("div", "lm-field-builder-modal-heading");
        const title = this.textNode("h2", tab === null ? "add_tab" : "rename_tab", "h5");
        title.dataset.lemonadeModalTitle = "";
        const close = button("", () => modal.close(), "btn lm-field-builder-icon-button");
        close.append(element("i", "bi bi-x-lg"), this.textNode("span", "cancel", "visually-hidden"));
        heading.append(title, close);

        const field = this.root.querySelector("[data-builder-tab-template]").content.cloneNode(true);
        const input = field.querySelector("input");
        input.removeAttribute("name");
        input.value = tab?.name || "";
        const error = element("p", "text-danger");
        error.setAttribute("role", "alert");
        const actions = element("div", "lm-field-builder-modal-footer");
        actions.append(
            this.action("cancel", () => modal.close()),
            this.action("apply", () => this.applyTab(modal, input, error, tab), "btn btn-primary btn-sm"),
        );
        content.append(heading, field, error, actions);

        modal.setContent(content);
        modal.element.addEventListener("close", () => {
            modal.destroy();
            if (this.tabModal === modal) {
                this.tabModal = null;
            }
        }, { once: true });
        this.tabModal = modal;
        modal.open({ initialFocus: () => input });
    }

    /**
     * Applies a valid tab name and creates the first tabbed layout when needed
     *
     * @param {Modal} modal
     * @param {HTMLInputElement} input
     * @param {HTMLElement} error
     * @param {object|null} tab
     * @returns {void}
     */
    applyTab(modal, input, error, tab) {
        const name = input.value.trim();
        if (name === "" || Array.from(name).length > 180) {
            error.textContent = this.labels.invalid_tab_name;
            input.focus();
            return;
        }

        if (tab === null) {
            const tabKey = key();
            this.state.tabs.push({ key: tabKey, name: name });
            if (this.state.tabs.length === 1) {
                this.state.rows.forEach((row) => {
                    row.tab = tabKey;
                });
            }
            this.activeTab = tabKey;
        } else {
            tab.name = name;
        }
        this.status.textContent = "";
        this.changed();
        modal.close();
    }

    /**
     * Reorders one layout tab and its rows
     *
     * @param {number} index
     * @param {number} offset
     * @returns {void}
     */
    moveTab(index, offset) {
        const target = index + offset;
        if (index < 0 || target < 0 || target >= this.state.tabs.length) {
            return;
        }
        [this.state.tabs[index], this.state.tabs[target]] = [
            this.state.tabs[target],
            this.state.tabs[index],
        ];
        this.changed();
    }

    /**
     * Removes an empty tab or returns the last tab to the flat layout
     *
     * @param {object} tab
     * @returns {void}
     */
    removeTab(tab) {
        const rows = this.state.rows.filter((row) => row.tab === tab.key);
        if (this.state.tabs.length > 1 && rows.length > 0) {
            this.status.textContent = this.labels.tab_not_empty;
            return;
        }

        if (this.state.tabs.length === 1) {
            this.state.tabs = [];
            this.state.rows.forEach((row) => delete row.tab);
            this.activeTab = null;
        } else {
            const index = this.state.tabs.indexOf(tab);
            this.state.tabs = this.state.tabs.filter((item) => item !== tab);
            this.activeTab = this.state.tabs[Math.min(index, this.state.tabs.length - 1)].key;
        }
        this.status.textContent = "";
        this.changed();
    }

    /**
     * Moves one field into its own row in another layout tab
     *
     * @param {string} fieldKey
     * @param {string} tabKey
     * @returns {void}
     */
    moveFieldToTab(fieldKey, tabKey) {
        let column = null;
        for (const row of this.state.rows) {
            const candidate = row.columns.find((item) => item.field === fieldKey);
            if (candidate) {
                column = candidate;
                row.columns = row.columns.filter((item) => item !== candidate);
                break;
            }
        }
        if (!column) {
            return;
        }

        this.activeTab = tabKey;
        this.insertRow({ columns: [column] }, null, tabKey);
        this.changed();
        this.focusHandle(fieldKey);
    }

    /**
     * Moves one complete row into another layout tab
     *
     * @param {object} row
     * @param {string} tabKey
     * @returns {void}
     */
    moveRowToTab(row, tabKey) {
        this.state.rows = this.state.rows.filter((item) => item !== row);
        this.activeTab = tabKey;
        this.insertRow(row, null, tabKey);
        this.changed();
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
     * @param {string|null} tabKey
     * @param {boolean|null} lastInLayout
     * @returns {HTMLElement}
     */
    createLayoutDropZone(position, tabKey = null, lastInLayout = null) {
        const last = lastInLayout ?? position === this.state.rows.length;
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
        if (tabKey !== null) {
            zone.dataset.tab = tabKey;
        }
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
        if (this.state.tabs.length > 1) {
            shell.append(this.createRowMenu(row));
        }
        shell.append(columns);
        return shell;
    }

    /**
     * Creates row-level actions for moving a complete row between tabs
     *
     * @param {object} row
     * @returns {HTMLElement}
     */
    createRowMenu(row) {
        const menu = element("details", "lm-field-builder-menu lm-field-builder-row-menu");
        const summary = element("summary");
        summary.setAttribute("aria-label", this.labels.row_actions);
        summary.append(element("i", "bi bi-three-dots"));
        const actions = element("div");
        this.state.tabs.filter((tab) => tab.key !== row.tab).forEach((tab) => {
            actions.append(button(
                this.labels.move_to_tab.replace("{tab}", tab.name),
                () => this.moveRowToTab(row, tab.key),
            ));
        });
        menu.append(summary, actions);
        return menu;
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
        if (this.state.tabs.length === 0) {
            actions.append(this.action("add_tab", () => this.editTab()));
        } else {
            this.state.tabs.filter((tab) => tab.key !== this.activeTab).forEach((tab) => {
                actions.append(button(
                    this.labels.move_to_tab.replace("{tab}", tab.name),
                    () => this.moveFieldToTab(field.key, tab.key),
                ));
            });
        }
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
        this.insertRow({ columns: [{ field: field.key, span: 12 }] });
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
        this.tabModal?.destroy();
        this.tabModal = null;
        this.itemEditor.destroy();
        await this.inspectorQueue;
        this.unbindRichText?.();
        await destroyComponents(this.inspector);
        Tabs.destroy(this.layout);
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

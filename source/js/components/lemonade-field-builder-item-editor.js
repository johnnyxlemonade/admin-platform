/*!
 * Lemonade Field Builder Item Editor
 *
 * Edits ordered field options and repeatable child definitions in shared Admin modals.
 *
 * @link      https://lemonadeframework.cz/
 * @author    Honza Mudrak <honzamudrak@gmail.com>
 * @copyright Copyright (c) 2026 Honza Mudrak. All rights reserved.
 * @license   Apache-2.0 - see LICENSE
 */
import { I18n } from "../core/lemonade-i18n.js";
import { Modal } from "./lemonade-modal.js";
import { Sortable } from "./lemonade-sortable.js";
import { normalizeUrlSegment } from "./lemonade-url-segment.js";

const FIELD_CODE_PATTERN = /^[a-z][a-z0-9_]{0,63}$/;
const NEW_OPTION = { code: "", name: "" };
const NEW_REPEATER_FIELD = {
    name: "",
    code: "",
    kind: "text",
    localized: 1,
    required: 0,
    row_id: null,
    span: 12,
    start_new_row: 1,
};

/**
 * Creates a DOM element for the item editor
 *
 * @param {string} tag
 * @param {string} className
 * @param {string} text
 * @returns {HTMLElement}
 */
function createElement(tag, className = "", text = "") {
    const node = document.createElement(tag);
    node.className = className;
    node.textContent = text;
    return node;
}

/**
 * Creates a unique client-side identity for a sortable item
 *
 * @returns {string}
 */
function createKey() {
    return `new_${crypto.randomUUID()}`;
}

/**
 * Owns the transient modal lifecycle for ordered field definitions
 */
export class FieldBuilderItemEditor {
    /**
     * Configures the editor with FieldBuilder presentation and state callbacks
     *
     * @param {object} options
     * @param {HTMLElement} options.root
     * @param {object} options.labels
     * @param {string} options.translationPrefix
     * @param {Function} options.createAction
     * @param {Function} options.createButton
     * @param {Function} options.createTextNode
     * @param {Function} options.onApply
     */
    constructor({ root, labels, translationPrefix, createAction, createButton, createTextNode, onApply }) {
        this.root = root;
        this.labels = labels;
        this.translationPrefix = translationPrefix;
        this.createAction = createAction;
        this.createButton = createButton;
        this.createTextNode = createTextNode;
        this.onApply = onApply;
        this.modal = null;
    }

    /**
     * Opens the ordered select option editor
     *
     * @param {object} field
     * @returns {void}
     */
    editOptions(field) {
        const editor = this.createEditor("medium", "options");
        const append = (option = NEW_OPTION) => this.appendOption(editor.list, option);

        field.options.forEach(append);
        editor.actions.append(
            this.createAction("add_option", () => append(), "btn btn-outline-primary btn-sm", "plus-lg"),
            this.createAction("cancel", () => editor.modal.close()),
            this.createAction(
                "apply",
                () => this.applyOptions(editor, field),
                "btn btn-primary btn-sm",
            ),
        );

        this.openEditor(editor);
    }

    /**
     * Adds one option to the sortable modal list
     *
     * @param {HTMLElement} list
     * @param {object} option
     * @returns {void}
     */
    appendOption(list, option) {
        const item = this.cloneTemplate("[data-builder-option-template]");
        const uid = createKey();
        item.dataset.lemonadeSortableItem = uid;
        item.optionIdentity = option.id;

        for (const input of item.querySelectorAll("input")) {
            const property = this.configureControl(item, input, uid, "optionProperty");
            input.value = option[property] || "";
            input.maxLength = property === "code" ? 64 : 180;
            if (property === "code") {
                input.readOnly = Boolean(option.id);
            }
        }

        this.bindGeneratedCode(
            item.querySelector('[data-option-property="name"]'),
            item.querySelector('[data-option-property="code"]'),
            option.code,
        );
        this.bindOrderedItem(item, list);
        list.append(item);
        this.translateItem(item, "Unable to translate field options.");
    }

    /**
     * Applies valid select options to their field
     *
     * @param {object} editor
     * @param {object} field
     * @returns {void}
     */
    applyOptions(editor, field) {
        const options = [...editor.list.children].map((item) => ({
            ...(item.optionIdentity ? { id: item.optionIdentity } : {}),
            code: this.itemProperty(item, "optionProperty", "code").value.trim(),
            name: this.itemProperty(item, "optionProperty", "name").value.trim(),
        }));

        if (!this.hasValidNamesAndCodes(options)) {
            this.showError(editor.error, "invalid_options");
            return;
        }

        field.options = options;
        if (!options.some((option) => option.code === field.default_value)) {
            field.default_value = "";
        }
        this.applyChanges(editor.modal);
    }

    /**
     * Opens the ordered repeatable child field editor
     *
     * @param {object} field
     * @returns {void}
     */
    editRepeaterFields(field) {
        const editor = this.createEditor("full", "repeater_fields");
        const updateRows = () => this.updateFirstRowControl(editor.list);
        const append = (child = NEW_REPEATER_FIELD) => {
            this.appendRepeaterField(editor.list, child, updateRows);
        };

        this.appendExistingRepeaterFields(field.children, append);
        editor.list.addEventListener("lemonade:sortable:change", updateRows);
        editor.actions.append(
            this.createAction("add_repeater_field", () => append(), "btn btn-outline-primary btn-sm", "plus-lg"),
            this.createAction("cancel", () => editor.modal.close()),
            this.createAction(
                "apply",
                () => this.applyRepeaterFields(editor, field),
                "btn btn-primary btn-sm",
            ),
        );

        this.openEditor(editor);
    }

    /**
     * Converts stored row identities to the editor's start-row controls
     *
     * @param {Array<object>} children
     * @param {Function} append
     * @returns {void}
     */
    appendExistingRepeaterFields(children, append) {
        let previousRowId;
        children.forEach((child, index) => {
            const startsNewRow = index === 0
                || child.row_id === null
                || child.row_id === undefined
                || child.row_id !== previousRowId;
            append({ ...child, start_new_row: startsNewRow ? 1 : 0 });
            previousRowId = child.row_id;
        });
    }

    /**
     * Adds one repeatable child field to the sortable modal list
     *
     * @param {HTMLElement} list
     * @param {object} child
     * @param {Function} onOrderChange
     * @returns {void}
     */
    appendRepeaterField(list, child, onOrderChange) {
        const item = this.cloneTemplate("[data-builder-repeater-field-template]");
        const uid = createKey();
        item.dataset.lemonadeSortableItem = uid;
        item.fieldIdentity = child.id;

        for (const control of item.querySelectorAll("input, select")) {
            const property = control.name;
            control.removeAttribute("name");
            if (control.matches("[data-lemonade-action-fallback]")) {
                continue;
            }

            this.configureControl(item, control, uid, "repeaterFieldProperty", property);
            if (control.type === "checkbox") {
                control.checked = String(child[property] ?? 0) === "1";
            } else {
                control.value = child[property] ?? "";
            }
            if (property === "code") {
                control.readOnly = Boolean(child.id);
            }
            if (property === "kind") {
                control.disabled = Boolean(child.id);
            }
        }

        this.bindGeneratedCode(
            item.querySelector('[data-repeater-field-property="name"]'),
            item.querySelector('[data-repeater-field-property="code"]'),
            child.code,
        );
        this.bindOrderedItem(item, list, onOrderChange);
        list.append(item);
        onOrderChange();
        this.translateItem(item, "Unable to translate repeater fields.");
    }

    /**
     * Applies valid repeatable child fields and their row layout
     *
     * @param {object} editor
     * @param {object} field
     * @returns {void}
     */
    applyRepeaterFields(editor, field) {
        const result = this.readRepeaterFields(editor.list);
        if (!this.hasValidNamesAndCodes(result.children)) {
            this.showError(editor.error, "invalid_repeater_fields");
            return;
        }
        if (!result.layoutValid) {
            this.showError(editor.error, "capacity");
            return;
        }

        field.children = result.children;
        this.applyChanges(editor.modal);
    }

    /**
     * Reads child fields and validates twelve-column row capacity
     *
     * @param {HTMLElement} list
     * @returns {{children: Array<object>, layoutValid: boolean}}
     */
    readRepeaterFields(list) {
        let rowId = -1;
        let rowWidth = 0;
        let layoutValid = true;
        const children = [...list.children].map((item, index) => {
            const property = (name) => this.itemProperty(item, "repeaterFieldProperty", name);
            const startsNewRow = index === 0 || property("start_new_row").checked;
            if (startsNewRow) {
                rowId++;
                rowWidth = 0;
            }

            const span = Number(property("span").value);
            rowWidth += span;
            if (!Number.isInteger(span) || span < 1 || span > 12 || rowWidth > 12) {
                layoutValid = false;
            }

            return {
                ...(item.fieldIdentity ? { id: item.fieldIdentity } : {}),
                name: property("name").value.trim(),
                code: property("code").value.trim(),
                kind: property("kind").value,
                localized: property("localized").checked ? 1 : 0,
                required: property("required").checked ? 1 : 0,
                row_id: rowId,
                span,
            };
        });

        return { children, layoutValid };
    }

    /**
     * Creates the common sortable modal shell
     *
     * @param {string} size
     * @param {string} titleLabel
     * @returns {object}
     */
    createEditor(size, titleLabel) {
        const modal = Modal.create({ size, scrollable: true });
        const content = createElement("div", "lm-field-builder-options");
        const heading = createElement("div", "lm-field-builder-modal-heading");
        const title = this.createTextNode("h2", titleLabel, "h5");
        const close = this.createButton("", () => modal.close(), "btn lm-field-builder-icon-button");
        close.append(
            createElement("i", "bi bi-x-lg"),
            this.createTextNode("span", "cancel", "visually-hidden"),
        );
        title.dataset.lemonadeModalTitle = "";
        heading.append(title, close);

        const list = createElement("div", "lm-form-editor-option-list");
        list.dataset.lemonadeSortable = "";
        const error = createElement("p", "text-danger");
        error.setAttribute("role", "alert");
        const actions = createElement("div", "lm-field-builder-modal-footer");
        content.append(heading, error, list, actions);

        return { modal, content, list, error, actions };
    }

    /**
     * Mounts shared behavior and opens a prepared editor modal
     *
     * @param {object} editor
     * @returns {void}
     */
    openEditor(editor) {
        editor.modal.setContent(editor.content);
        Sortable.mount(editor.list);
        editor.modal.element.addEventListener("close", () => {
            Sortable.destroy(editor.list);
            editor.modal.destroy();
            if (this.modal === editor.modal) {
                this.modal = null;
            }
        }, { once: true });
        this.modal = editor.modal;
        editor.modal.open();
    }

    /**
     * Commits modal changes through the owning FieldBuilder
     *
     * @param {Modal} modal
     * @returns {void}
     */
    applyChanges(modal) {
        this.onApply();
        modal.close();
    }

    /**
     * Clones the first item from a required field builder template
     *
     * @param {string} selector
     * @returns {HTMLElement}
     */
    cloneTemplate(selector) {
        return this.root.querySelector(selector).content.cloneNode(true).firstElementChild;
    }

    /**
     * Removes transport names and assigns one editor property to a control
     *
     * @param {HTMLElement} item
     * @param {HTMLElement} control
     * @param {string} uid
     * @param {string} datasetProperty
     * @param {string|null} property
     * @returns {string}
     */
    configureControl(item, control, uid, datasetProperty, property = null) {
        const name = property ?? control.name;
        control.removeAttribute("name");
        const oldId = control.id;
        control.id = `${oldId}-${uid}`;
        item.querySelector(`label[for="${oldId}"]`)?.setAttribute("for", control.id);
        control.dataset[datasetProperty] = name;
        return name;
    }

    /**
     * Synchronizes a generated code until the user edits it manually
     *
     * @param {HTMLInputElement} nameInput
     * @param {HTMLInputElement} codeInput
     * @param {string} initialCode
     * @returns {void}
     */
    bindGeneratedCode(nameInput, codeInput, initialCode) {
        let customCode = Boolean(initialCode);
        codeInput.addEventListener("input", () => {
            customCode = true;
        });
        nameInput.addEventListener("input", () => {
            if (!customCode) {
                codeInput.value = normalizeUrlSegment(nameInput.value, 64).replace(/-/g, "_");
            }
        });
    }

    /**
     * Binds removal, button movement and keyboard movement for one list item
     *
     * @param {HTMLElement} item
     * @param {HTMLElement} list
     * @param {Function} onOrderChange
     * @returns {void}
     */
    bindOrderedItem(item, list, onOrderChange = () => {}) {
        item.querySelector("[data-option-remove]").addEventListener("click", () => {
            item.remove();
            onOrderChange();
        });
        item.querySelector("[data-option-up]").addEventListener("click", () => {
            this.moveOrderedItem(item, list, -1);
            onOrderChange();
        });
        item.querySelector("[data-option-down]").addEventListener("click", () => {
            this.moveOrderedItem(item, list, 1);
            onOrderChange();
        });
        item.querySelector("[data-option-handle]").addEventListener("keydown", (event) => {
            if (!event.altKey || !["ArrowUp", "ArrowDown"].includes(event.key)) {
                return;
            }
            event.preventDefault();
            this.moveOrderedItem(item, list, event.key === "ArrowUp" ? -1 : 1);
            onOrderChange();
            event.target.focus();
        });
    }

    /**
     * Moves one item by a single position without changing its DOM contract
     *
     * @param {HTMLElement} item
     * @param {HTMLElement} list
     * @param {number} offset
     * @returns {void}
     */
    moveOrderedItem(item, list, offset) {
        if (offset < 0 && item.previousElementSibling) {
            list.insertBefore(item, item.previousElementSibling);
        }
        if (offset > 0 && item.nextElementSibling) {
            list.insertBefore(item.nextElementSibling, item);
        }
    }

    /**
     * Keeps the first child marked as the start of its row
     *
     * @param {HTMLElement} list
     * @returns {void}
     */
    updateFirstRowControl(list) {
        for (const [index, item] of [...list.children].entries()) {
            const control = this.itemProperty(item, "repeaterFieldProperty", "start_new_row");
            control.disabled = index === 0;
            if (index === 0) {
                control.checked = true;
            }
        }
    }

    /**
     * Finds a configured item property control
     *
     * @param {HTMLElement} item
     * @param {string} datasetProperty
     * @param {string} property
     * @returns {HTMLElement}
     */
    itemProperty(item, datasetProperty, property) {
        const attribute = datasetProperty.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`);
        return item.querySelector(`[data-${attribute}="${property}"]`);
    }

    /**
     * Validates required names, codes and code uniqueness
     *
     * @param {Array<object>} items
     * @returns {boolean}
     */
    hasValidNamesAndCodes(items) {
        if (!items.length) {
            return false;
        }
        if (items.some((item) => !item.name || !FIELD_CODE_PATTERN.test(item.code))) {
            return false;
        }
        return new Set(items.map((item) => item.code)).size === items.length;
    }

    /**
     * Shows one translated validation message
     *
     * @param {HTMLElement} error
     * @param {string} label
     * @returns {void}
     */
    showError(error, label) {
        error.textContent = this.labels[label];
        error.dataset.lemonadeI18n = `${this.translationPrefix}.builder.${label}`;
    }

    /**
     * Applies current client translations to a newly cloned item
     *
     * @param {HTMLElement} item
     * @param {string} errorMessage
     * @returns {void}
     */
    translateItem(item, errorMessage) {
        void I18n.apply(item).catch((error) => console.error(errorMessage, error));
    }

    /**
     * Closes the active editor while preserving its shared modal lifecycle
     *
     * @returns {void}
     */
    close() {
        this.modal?.close();
    }

    /**
     * Destroys the active editor owned by the FieldBuilder
     *
     * @returns {void}
     */
    destroy() {
        const list = this.modal?.content().querySelector("[data-lemonade-sortable]");
        if (list) {
            Sortable.destroy(list);
        }
        this.modal?.destroy();
        this.modal = null;
    }
}

/*!
 * Lemonade Sortable
 *
 * Provides shared sortable list interactions.
 *
 * @link      https://lemonadeframework.cz/
 * @author    Honza Mudrak <honzamudrak@gmail.com>
 * @copyright Copyright (c) 2026 Honza Mudrak. All rights reserved.
 * @license   Apache-2.0 - see LICENSE
 */

export class Sortable {
    /**
     * Binds one sortable list to the shared drag lifecycle
     *
     * @param {HTMLElement} element
     */
    constructor(element) {
        this.element = element;
        this.abort = new AbortController();
        this.bind();
    }

    /**
     * Returns direct sortable items without including nested lists
     *
     * @returns {HTMLElement[]}
     */
    getItems() {
        return Array.from(this.element.querySelectorAll(":scope > [data-lemonade-sortable-item]"));
    }

    /**
     * Resolves a direct item owned by this list
     *
     * @param {EventTarget|null} target
     * @returns {HTMLElement|null}
     */
    getItem(target) {
        const item = target instanceof Element
            ? target.closest("[data-lemonade-sortable-item]")
            : null;

        return item?.parentElement === this.element ? item : null;
    }

    /**
     * Resolves a drag handle under the event target
     *
     * @param {EventTarget|null} target
     * @returns {HTMLElement|null}
     */
    getHandle(target) {
        return target instanceof Element
            ? target.closest("[data-lemonade-sortable-handle]")
            : null;
    }

    /**
     * Returns the compatibility group used for cross-list movement
     *
     * @returns {string}
     */
    group() {
        return this.element.dataset.lemonadeSortableGroup || "";
    }

    /**
     * Reports whether this list may receive an item from the source
     *
     * @param {Sortable} source
     * @returns {boolean}
     */
    isCompatible(source) {
        return source === this || (source.group() !== "" && source.group() === this.group());
    }

    /**
     * Prevents parent sortable lists from handling nested list events
     *
     * @param {Event} event
     * @returns {boolean}
     */
    ownsEvent(event) {
        return event.target instanceof Element
            && event.target.closest("[data-lemonade-sortable]") === this.element;
    }

    /**
     * Binds pointer arming and list drag events
     *
     * @returns {void}
     */
    bind() {
        this.bindPointerEvents();
        this.bindDragEvents();
    }

    /**
     * Arms an item only when interaction starts on its handle
     *
     * @returns {void}
     */
    bindPointerEvents() {
        this.element.addEventListener("pointerdown", (event) => {
            if (!this.ownsEvent(event) || this.getHandle(event.target) === null) {
                return;
            }

            const item = this.getItem(event.target);
            if (item !== null) {
                Sortable.arm(this, item);
            }
        }, { signal: this.abort.signal });
    }

    /**
     * Binds native drag events owned by one list
     *
     * @returns {void}
     */
    bindDragEvents() {
        this.element.addEventListener("dragstart", (event) => {
            this.handleDragStart(event);
        }, { signal: this.abort.signal });
        this.element.addEventListener("dragover", (event) => {
            this.handleDragOver(event);
        }, { signal: this.abort.signal });
        this.element.addEventListener("drop", (event) => {
            this.handleDrop(event);
        }, { signal: this.abort.signal });
    }

    /**
     * Starts one shared drag operation from the armed item
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    handleDragStart(event) {
        if (!this.ownsEvent(event)) {
            return;
        }

        const item = this.getItem(event.target);
        const active = item === null ? null : Sortable.start(this, item);
        if (active === null) {
            event.preventDefault();
            return;
        }

        if (event.dataTransfer !== null) {
            event.dataTransfer.effectAllowed = "move";
            event.dataTransfer.setData("text/plain", active.id);
        }
    }

    /**
     * Moves the active item around a compatible direct-item list
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    handleDragOver(event) {
        const active = Sortable.active;
        if (!this.ownsEvent(event) || active === null || !this.isCompatible(active.source)) {
            return;
        }

        event.preventDefault();
        active.destination = this;
        Sortable.setDropZone(null);

        const target = this.getItem(event.target);
        if (target === null) {
            this.element.append(active.item);
            Sortable.setDropTarget(null);
            return;
        }
        if (target === active.item) {
            Sortable.setDropTarget(null);
            return;
        }

        this.element.insertBefore(
            active.item,
            this.isBeforeTarget(event, target) ? target : target.nextSibling,
        );
        Sortable.setDropTarget(target);
    }

    /**
     * Completes movement inside a compatible sortable list
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    handleDrop(event) {
        const active = Sortable.active;
        if (!this.ownsEvent(event) || active === null || !this.isCompatible(active.source)) {
            return;
        }

        event.preventDefault();
        const source = active.source;
        Sortable.complete();
        this.emitChange(source);
    }

    /**
     * Compares the pointer with the target midpoint on the configured axis
     *
     * @param {DragEvent} event
     * @param {HTMLElement} target
     * @returns {boolean}
     */
    isBeforeTarget(event, target) {
        const bounds = target.getBoundingClientRect();
        if (this.element.dataset.lemonadeSortableAxis === "horizontal") {
            return event.clientX < bounds.left + (bounds.width / 2);
        }

        return event.clientY < bounds.top + (bounds.height / 2);
    }

    /**
     * Emits the existing ordering payload for source and destination lists
     *
     * @param {Sortable} source
     * @returns {void}
     */
    emitChange(source) {
        this.element.dispatchEvent(new CustomEvent("lemonade:sortable:change", {
            bubbles: true,
            detail: {
                orderedIds: this.getItemIds(),
                sourceElement: source.element,
                sourceOrderedIds: source.getItemIds(),
                group: this.group(),
            },
        }));
    }

    /**
     * Returns stable identifiers of direct items in DOM order
     *
     * @returns {Array<string|null>}
     */
    getItemIds() {
        return this.getItems().map((item) => item.getAttribute("data-lemonade-sortable-item"));
    }

    /**
     * Releases the list and cancels an operation that still references it
     *
     * @returns {void}
     */
    destroy() {
        this.abort.abort();
        if (Sortable.armed?.source === this) {
            Sortable.clearArmed();
        }
        if (Sortable.active?.source === this || Sortable.active?.destination === this) {
            Sortable.cancel();
        }
        this.element.classList.remove("is-sorting");
    }

    /**
     * Finds sortable list roots in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {HTMLElement[]}
     */
    static elements(root) {
        const elements = [];
        if (root.matches?.("[data-lemonade-sortable]")) {
            elements.push(root);
        }
        elements.push(...root.querySelectorAll("[data-lemonade-sortable]"));

        return elements;
    }

    /**
     * Mounts sortable lists and the single shared document lifecycle
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static mount(root = document) {
        for (const element of this.elements(root)) {
            if (element.lemonadeSortable) {
                continue;
            }

            element.lemonadeSortable = new Sortable(element);
            this.mountedCount++;
        }

        if (this.mountedCount > 0) {
            this.bindGlobalEvents();
        }
    }

    /**
     * Destroys sortable lists in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static destroy(root = document) {
        for (const element of this.elements(root)) {
            if (!element.lemonadeSortable) {
                continue;
            }

            element.lemonadeSortable.destroy();
            delete element.lemonadeSortable;
            this.mountedCount--;
        }

        if (this.mountedCount === 0) {
            this.unbindGlobalEvents();
        }
    }

    /**
     * Arms one item and clears any previous incomplete pointer interaction
     *
     * @param {Sortable} source
     * @param {HTMLElement} item
     * @returns {void}
     */
    static arm(source, item) {
        this.clearArmed();
        this.armed = { source, item };
        item.draggable = true;
    }

    /**
     * Clears an item armed by pointerdown before native dragging starts
     *
     * @returns {void}
     */
    static clearArmed() {
        if (this.armed === null) {
            return;
        }

        this.armed.item.draggable = false;
        this.armed = null;
    }

    /**
     * Creates the canonical active operation from the armed source item
     *
     * @param {Sortable} source
     * @param {HTMLElement} item
     * @returns {object|null}
     */
    static start(source, item) {
        if (this.armed?.source !== source || this.armed.item !== item) {
            return null;
        }
        if (this.active !== null) {
            this.cancel();
        }

        this.armed = null;
        this.active = {
            source,
            destination: source,
            item,
            id: item.getAttribute("data-lemonade-sortable-item") || "",
            originNextSibling: item.nextElementSibling,
            dropTarget: null,
            dropZone: null,
        };
        item.classList.add("is-dragging");
        source.element.classList.add("is-sorting");

        return this.active;
    }

    /**
     * Highlights only the current direct item insertion target
     *
     * @param {HTMLElement|null} target
     * @returns {void}
     */
    static setDropTarget(target) {
        if (this.active === null || this.active.dropTarget === target) {
            return;
        }

        this.active.dropTarget?.classList.remove("is-drop-target");
        this.active.dropTarget = target;
        target?.classList.add("is-drop-target");
    }

    /**
     * Highlights only the current compatible external drop zone
     *
     * @param {HTMLElement|null} zone
     * @returns {void}
     */
    static setDropZone(zone) {
        if (this.active === null || this.active.dropZone === zone) {
            return;
        }

        this.active.dropZone?.classList.remove("is-drop-target");
        this.active.dropZone = zone;
        zone?.classList.add("is-drop-target");
    }

    /**
     * Completes and keeps the current DOM order
     *
     * @returns {object|null}
     */
    static complete() {
        return this.finish(false);
    }

    /**
     * Cancels and restores the item to its original source position
     *
     * @returns {object|null}
     */
    static cancel() {
        return this.finish(true);
    }

    /**
     * Cleans shared drag state and optionally restores the original position
     *
     * @param {boolean} restore
     * @returns {object|null}
     */
    static finish(restore) {
        const active = this.active;
        if (active === null) {
            this.clearArmed();
            return null;
        }

        if (restore) {
            const nextSibling = active.originNextSibling;
            if (nextSibling?.parentElement === active.source.element) {
                active.source.element.insertBefore(active.item, nextSibling);
            } else {
                active.source.element.append(active.item);
            }
        }

        this.setDropTarget(null);
        this.setDropZone(null);
        active.item.classList.remove("is-dragging");
        active.item.draggable = false;
        active.source.element.classList.remove("is-sorting");
        this.active = null;
        this.clearArmed();

        return active;
    }

    /**
     * Registers shared interruption and drop-zone listeners once
     *
     * @returns {void}
     */
    static bindGlobalEvents() {
        if (this.globalAbort !== null) {
            return;
        }

        this.globalAbort = new AbortController();
        const options = { signal: this.globalAbort.signal };
        document.addEventListener("pointerup", () => this.clearArmed(), options);
        document.addEventListener("pointercancel", () => this.clearArmed(), options);
        document.addEventListener("dragend", () => this.cancel(), options);
        document.addEventListener("dragover", (event) => this.handleDropZoneDragOver(event), options);
        document.addEventListener("drop", (event) => this.handleDropZoneDrop(event), options);
        window.addEventListener("blur", () => this.cancel(), options);
    }

    /**
     * Removes shared listeners after the final sortable list is destroyed
     *
     * @returns {void}
     */
    static unbindGlobalEvents() {
        this.cancel();
        this.clearArmed();
        this.globalAbort?.abort();
        this.globalAbort = null;
    }

    /**
     * Highlights a compatible external drop zone
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    static handleDropZoneDragOver(event) {
        const zone = event.target instanceof Element
            ? event.target.closest("[data-lemonade-sortable-drop-zone]")
            : null;
        if (!this.isCompatibleDropZone(zone)) {
            this.setDropZone(null);
            return;
        }

        event.preventDefault();
        this.setDropTarget(null);
        this.setDropZone(zone);
    }

    /**
     * Completes movement through an external drop zone
     *
     * @param {DragEvent} event
     * @returns {void}
     */
    static handleDropZoneDrop(event) {
        const active = this.active;
        const zone = event.target instanceof Element
            ? event.target.closest("[data-lemonade-sortable-drop-zone]")
            : null;
        if (active === null || !this.isCompatibleDropZone(zone)) {
            return;
        }

        event.preventDefault();
        const source = active.source;
        const targetSelector = zone.dataset.lemonadeSortableDropZoneTarget;
        const targetElement = targetSelector ? document.querySelector(targetSelector) : null;
        const target = targetElement?.lemonadeSortable;

        if (target && target.isCompatible(source)) {
            target.element.append(active.item);
            active.destination = target;
            this.complete();
            target.emitChange(source);
            return;
        }

        const detail = {
            itemId: active.id,
            sourceElement: source.element,
            sourceOrderedIds: source.getItemIds(),
            group: source.group(),
        };
        this.complete();
        zone.dispatchEvent(new CustomEvent("lemonade:sortable:drop-zone", {
            bubbles: true,
            detail,
        }));
    }

    /**
     * Reports whether a drop zone accepts the current source group
     *
     * @param {HTMLElement|null} zone
     * @returns {boolean}
     */
    static isCompatibleDropZone(zone) {
        return zone !== null
            && this.active !== null
            && zone.dataset.lemonadeSortableGroup === this.active.source.group();
    }
}

Sortable.active = null;
Sortable.armed = null;
Sortable.globalAbort = null;
Sortable.mountedCount = 0;

export function mount(root = document) {
    Sortable.mount(root);
}

export function destroy(root = document) {
    Sortable.destroy(root);
}

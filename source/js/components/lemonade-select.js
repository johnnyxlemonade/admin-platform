/*!
 * Lemonade Select
 *
 * Enhances declarative select controls with local and remote options.
 *
 * @link      https://lemonadeframework.cz/
 * @author    Honza Mudrak <honzamudrak@gmail.com>
 * @copyright Copyright (c) 2026 Honza Mudrak. All rights reserved.
 * @license   Apache-2.0 - see LICENSE
 */
import { BootstrapIcons } from "../core/lemonade-bootstrap-icons.js";
import { DomHelper } from "../core/lemonade-dom-helper.js";
import { EventHelper } from "../core/lemonade-event-helper.js";
import { HttpHelper } from "../core/lemonade-http-helper.js";
import { I18n } from "../core/lemonade-i18n.js";

export class Select {
    /**
     * Prepares one native select for progressive enhancement
     *
     * @param {HTMLSelectElement} element
     */
    constructor(element) {
        this.element = element;
        this.configure();
        this.page = 1;
        this.query = "";
        this.loaded = this.sourceType !== "async";
        this.localOptions = this.readLocalOptions();
        this.remoteOptions = [];
        this.resultOptions = this.localOptions;
        this.stateKey = this.resultOptions.length === 0 ? "admin.select.no_options" : "";
        this.searchController = null;
        this.resolveController = null;
        this.searchRequestId = 0;
        this.resolveRequestId = 0;
        this.resolvedValue = null;
        this.searchDebounce = null;
        this.listenerRemovers = [];
        this.openListenerRemovers = [];
        this.destroyed = false;
    }

    /**
     * Reads declarative behavior and floating-root configuration
     *
     * @returns {void}
     */
    configure() {
        this.sourceType = this.element.getAttribute("data-lemonade-option-source") || "static";
        this.source = this.element.getAttribute("data-lemonade-source");
        this.searchParam = this.element.getAttribute("data-lemonade-search-param") || "q";
        this.minLength = Number(this.element.getAttribute("data-lemonade-min-length") || 0);
        this.searchable = this.sourceType === "async" || this.element.hasAttribute("data-lemonade-searchable");
        this.allowCreate = this.element.multiple && this.element.hasAttribute("data-lemonade-allow-create");
        this.ordered = this.element.multiple && this.element.hasAttribute("data-lemonade-ordered");
        this.clearable = !this.element.multiple && this.element.hasAttribute("data-lemonade-clearable");
        this.emptyOptionLabel = this.findEmptyOptionLabel();
        this.createLabelKey = this.element.getAttribute("data-lemonade-create-label-key") || "admin.select.create";
        this.noResultsKey = this.element.getAttribute("data-lemonade-no-results-key") || "admin.select.no_results";
        this.floatingRoot = this.element.closest("[data-lemonade-select-floating-root]");
        this.dropdownContainer = this.floatingRoot
            || this.element.closest("[data-lemonade-modal-root]")?.querySelector("[data-lemonade-modal-floating-root]")
            || document.body;
        this.localPositioning = this.floatingRoot?.getAttribute("data-lemonade-select-floating-root") === "local";
    }

    /**
     * Builds the enhanced control and starts its event lifecycle
     *
     * @returns {void}
     */
    init() {
        this.buildDom();
        this.bindEvents();
        this.render();

        if (this.sourceType === "async" && this.element.hasAttribute("data-lemonade-filter")) {
            void this.resolveSelectedValue();
        }
    }

    /**
     * Builds stable wrapper, trigger and floating dropdown nodes
     *
     * @returns {void}
     */
    buildDom() {
        this.element.classList.add("lm-select-native");
        this.root = document.createElement("div");
        this.root.className = "lm-select";
        this.element.before(this.root);
        this.root.append(this.element);

        this.trigger = document.createElement("div");
        this.trigger.className = "form-select lm-select-trigger";
        this.trigger.setAttribute("role", "combobox");
        this.trigger.setAttribute("aria-haspopup", "listbox");
        this.trigger.setAttribute("aria-expanded", "false");
        this.trigger.tabIndex = 0;
        this.root.append(this.trigger);

        this.dropdown = document.createElement("div");
        this.dropdown.className = "lm-select-dropdown lm-select-dropdown--floating";
        this.dropdown.classList.toggle("lm-select-dropdown--local", this.localPositioning);
        this.dropdown.hidden = true;

        if (this.searchable) {
            this.searchInput = document.createElement("input");
            this.searchInput.type = "search";
            this.searchInput.className = "form-control lm-select-search";
            const key = this.element.getAttribute("data-lemonade-search-placeholder-key") || "admin.select.search";
            this.searchInput.setAttribute("placeholder", I18n.t(key));
            this.searchInput.setAttribute("data-lemonade-i18n-placeholder", key);
            this.dropdown.append(this.searchInput);
        }

        this.results = document.createElement("div");
        this.results.className = "lm-select-results";
        this.results.setAttribute("role", "listbox");
        if (this.element.id !== "") {
            this.results.id = `${this.element.id}-lemonade-results`;
            this.trigger.setAttribute("aria-controls", this.results.id);
        }
        if (this.element.multiple) {
            this.results.setAttribute("aria-multiselectable", "true");
        }
        this.dropdown.append(this.results);

        this.more = document.createElement("button");
        this.more.type = "button";
        this.more.className = "btn btn-light btn-sm lm-select-more";
        this.more.textContent = I18n.t("admin.datagrid.next");
        this.more.setAttribute("data-lemonade-i18n", "admin.datagrid.next");
        this.more.hidden = true;
        this.dropdown.append(this.more);
    }

    /**
     * Registers stable control listeners and delegated result actions
     *
     * @returns {void}
     */
    bindEvents() {
        this.listenerRemovers.push(
            EventHelper.on(this.trigger, "click", (event) => this.handleTriggerClick(event)),
            EventHelper.on(this.trigger, "keydown", (event) => this.handleTriggerKeydown(event)),
            EventHelper.delegate(this.results, "click", "[data-lemonade-select-option]", (event, item) => {
                event.preventDefault();
                this.handleResult(item);
            }),
            EventHelper.on(this.more, "click", () => this.nextPage()),
            EventHelper.on(this.element, "change", () => this.render()),
            EventHelper.on(document, "lemonade:locale:changed", () => this.handleLocaleChange()),
        );

        if (this.searchInput) {
            this.searchDebounce = EventHelper.debounce(() => this.startSearch(), 250);
            this.listenerRemovers.push(
                EventHelper.on(this.searchInput, "input", this.searchDebounce),
                EventHelper.on(this.searchInput, "keydown", (event) => this.handleSearchKeydown(event)),
            );
        }
    }

    /**
     * Handles trigger actions without listeners created during render
     *
     * @param {MouseEvent} event
     * @returns {void}
     */
    handleTriggerClick(event) {
        const target = event.target instanceof Element ? event.target : null;
        const move = target?.closest("[data-lemonade-select-move]");
        const remove = target?.closest("[data-lemonade-select-remove]");

        if (move) {
            event.preventDefault();
            event.stopPropagation();
            const option = this.optionAt(move.dataset.lemonadeSelectOptionIndex);
            const direction = Number(move.dataset.lemonadeSelectMove);
            if (option !== null && (direction === -1 || direction === 1)) {
                this.moveSelectedOption(option, direction);
            }
            return;
        }

        if (remove) {
            event.preventDefault();
            event.stopPropagation();
            const option = this.optionAt(remove.dataset.lemonadeSelectOptionIndex);
            if (option !== null) {
                option.selected = false;
                this.dispatchChange();
            }
            return;
        }

        event.preventDefault();
        this.toggle();
    }

    /**
     * Opens from the keyboard and closes with Escape
     *
     * @param {KeyboardEvent} event
     * @returns {void}
     */
    handleTriggerKeydown(event) {
        if (event.target !== this.trigger) {
            return;
        }
        if (["ArrowDown", "Enter", " "].includes(event.key)) {
            event.preventDefault();
            this.open();
        } else if (event.key === "Escape") {
            this.close();
        }
    }

    /**
     * Selects the first result or creates the current search term
     *
     * @param {KeyboardEvent} event
     * @returns {void}
     */
    handleSearchKeydown(event) {
        if (event.key === "Escape") {
            event.preventDefault();
            this.close();
            this.trigger.focus();
            return;
        }
        if (event.key !== "Enter") {
            return;
        }

        event.preventDefault();
        const firstResult = this.results.querySelector("[data-lemonade-select-option]");
        if (firstResult !== null) {
            this.handleResult(firstResult);
        } else if (this.canCreateValue()) {
            this.createValue();
        }
    }

    /**
     * Handles one delegated result or create action
     *
     * @param {HTMLElement} item
     * @returns {void}
     */
    handleResult(item) {
        if (item.hasAttribute("data-lemonade-select-create")) {
            this.createValue();
            return;
        }

        const option = this.nativeOptionsByValue.get(item.dataset.lemonadeSelectValue);
        if (option !== undefined) {
            this.selectOption(option);
        }
    }

    /**
     * Toggles the floating result list
     *
     * @returns {void}
     */
    toggle() {
        if (this.dropdown.hidden) {
            this.open();
        } else {
            this.close();
        }
    }

    /**
     * Opens and positions the result list with temporary global listeners
     *
     * @returns {void}
     */
    open() {
        if (this.destroyed || this.element.disabled || !this.dropdown.hidden) {
            return;
        }

        this.mountDropdown();
        this.dropdown.hidden = false;
        this.root.classList.add("is-open");
        this.trigger.setAttribute("aria-expanded", "true");
        this.bindOpenEvents();
        this.positionDropdown();

        this.searchInput?.focus();
        if (this.sourceType === "async" && !this.loaded) {
            this.startSearch();
        }
    }

    /**
     * Closes the result list and removes temporary global listeners
     *
     * @returns {void}
     */
    close() {
        if (this.destroyed || this.dropdown.hidden) {
            return;
        }

        this.unbindOpenEvents();
        this.dropdown.hidden = true;
        this.dropdown.remove();
        this.root.classList.remove("is-open");
        this.trigger.setAttribute("aria-expanded", "false");
    }

    /**
     * Registers viewport and outside-click listeners only while open
     *
     * @returns {void}
     */
    bindOpenEvents() {
        if (this.openListenerRemovers.length > 0) {
            return;
        }

        const reposition = EventHelper.animationFrame(() => this.positionDropdown());
        this.openListenerRemovers.push(
            EventHelper.on(document, "click", (event) => {
                if (!this.root.contains(event.target) && !this.dropdown.contains(event.target)) {
                    this.close();
                }
            }),
            EventHelper.on(window, "resize", reposition),
            EventHelper.on(document, "scroll", reposition, { capture: true }),
            reposition.cancel,
        );
    }

    /**
     * Removes listeners associated with an open dropdown
     *
     * @returns {void}
     */
    unbindOpenEvents() {
        this.openListenerRemovers.forEach((remove) => remove());
        this.openListenerRemovers = [];
    }

    /**
     * Mounts the dropdown into its modal, local or document root
     *
     * @returns {void}
     */
    mountDropdown() {
        if (this.dropdown.parentNode !== this.dropdownContainer) {
            this.dropdownContainer.append(this.dropdown);
        }
    }

    /**
     * Positions the floating dropdown around the trigger
     *
     * @returns {void}
     */
    positionDropdown() {
        if (this.dropdown.hidden || !this.trigger.isConnected) {
            return;
        }

        const gap = 4;
        const margin = 4;
        const triggerRect = this.trigger.getBoundingClientRect();
        const viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        const viewportWidth = window.innerWidth || document.documentElement.clientWidth;
        const dropdownHeight = this.dropdown.offsetHeight;
        const spaceBelow = viewportHeight - triggerRect.bottom - margin;
        const spaceAbove = triggerRect.top - margin;
        const openUpward = spaceBelow < dropdownHeight && spaceAbove > spaceBelow;
        const left = Math.max(margin, Math.min(triggerRect.left, viewportWidth - triggerRect.width - margin));
        const top = openUpward
            ? Math.max(margin, triggerRect.top - dropdownHeight - gap)
            : triggerRect.bottom + gap;
        const rootRect = this.localPositioning ? this.dropdownContainer.getBoundingClientRect() : null;
        const rootLeft = rootRect ? rootRect.left + this.dropdownContainer.clientLeft : 0;
        const rootTop = rootRect ? rootRect.top + this.dropdownContainer.clientTop : 0;

        this.dropdown.style.left = `${left - rootLeft}px`;
        this.dropdown.style.top = `${top - rootTop}px`;
        this.dropdown.style.width = `${triggerRect.width}px`;
        this.dropdown.classList.toggle("is-open-upward", openUpward);
    }

    /**
     * Refreshes translated local options or remote presentation
     *
     * @returns {void}
     */
    handleLocaleChange() {
        this.emptyOptionLabel = this.findEmptyOptionLabel();
        if (this.sourceType === "static") {
            this.localOptions = this.readLocalOptions();
            this.filterLocalOptions(this.query);
            return;
        }
        this.render();
    }

    /**
     * Returns the native empty-option label when present
     *
     * @returns {string|null}
     */
    findEmptyOptionLabel() {
        return Array.from(this.element.options).find((option) => option.value === "")?.text || null;
    }

    /**
     * Reads static native options as renderable values
     *
     * @returns {Array<{value: string, label: string}>}
     */
    readLocalOptions() {
        return Array.from(this.element.options, (option) => ({ value: option.value, label: option.text }));
    }

    /**
     * Starts local filtering or a fresh remote search
     *
     * @returns {void}
     */
    startSearch() {
        if (this.destroyed || !this.searchInput) {
            return;
        }

        this.query = this.searchInput.value.trim();
        if (this.sourceType === "static") {
            this.filterLocalOptions(this.query);
            return;
        }
        if (this.query.length < this.minLength) {
            this.abortSearch();
            this.page = 1;
            this.loaded = false;
            this.remoteOptions = [];
            this.resultOptions = [];
            this.stateKey = this.noResultsKey;
            this.more.hidden = true;
            this.more.disabled = false;
            this.render();
            return;
        }

        void this.loadPage(1, this.query);
    }

    /**
     * Filters local options with accent-insensitive matching
     *
     * @param {string} query
     * @returns {void}
     */
    filterLocalOptions(query) {
        const normalizedQuery = Select.normalizeSearchText(query);
        this.resultOptions = this.localOptions.filter((option) => (
            Select.normalizeSearchText(option.value).includes(normalizedQuery)
            || Select.normalizeSearchText(option.label).includes(normalizedQuery)
        ));
        this.stateKey = this.emptyStateKey(query);
        this.more.hidden = true;
        this.render();
    }

    /**
     * Normalizes text for accent-insensitive option matching
     *
     * @param {unknown} value
     * @returns {string}
     */
    static normalizeSearchText(value) {
        return String(value || "").trim().toLocaleLowerCase().normalize("NFD").replace(/\p{M}+/gu, "");
    }

    /**
     * Loads one remote result page and rejects stale responses
     *
     * @param {number} page
     * @param {string} query
     * @returns {Promise<void>}
     */
    async loadPage(page, query) {
        if (!this.source || query.length < this.minLength) {
            return;
        }

        this.abortSearch();
        const controller = new AbortController();
        const requestId = ++this.searchRequestId;
        this.searchController = controller;
        this.stateKey = page === 1 ? "admin.select.loading" : "";
        if (page === 1) {
            this.resultOptions = [];
        }
        this.more.hidden = true;
        this.more.disabled = true;
        this.render();

        try {
            const url = new URL(this.source, window.location.origin);
            url.searchParams.set(this.searchParam, query);
            url.searchParams.set("page", String(page));
            const response = await HttpHelper.get(url.toString(), { signal: controller.signal });
            if (this.destroyed || requestId !== this.searchRequestId || query !== this.query) {
                return;
            }

            const pageOptions = this.normalizeRemoteOptions(response.items);
            const options = page === 1 ? pageOptions : this.mergeOptions(this.remoteOptions, pageOptions);
            this.page = page;
            this.loaded = true;
            this.setOptions(options, query === "" ? "admin.select.no_options" : this.noResultsKey);
            this.more.hidden = !response.pagination?.hasMore;
        } catch (error) {
            if (error.name !== "AbortError" && requestId === this.searchRequestId) {
                this.stateKey = "admin.select.error";
                this.more.hidden = true;
                this.render();
            }
        } finally {
            if (this.searchController === controller) {
                this.searchController = null;
                this.more.disabled = false;
            }
        }
    }

    /**
     * Normalizes remote options to native select string values
     *
     * @param {unknown} items
     * @returns {Array<{value: string, label: string}>}
     */
    normalizeRemoteOptions(items) {
        if (!Array.isArray(items)) {
            return [];
        }

        return items
            .filter((item) => item && item.value !== undefined)
            .map((item) => ({ value: String(item.value), label: String(item.label ?? item.value) }));
    }

    /**
     * Appends a remote page without duplicate values
     *
     * @param {Array<{value: string, label: string}>} current
     * @param {Array<{value: string, label: string}>} next
     * @returns {Array<{value: string, label: string}>}
     */
    mergeOptions(current, next) {
        const options = new Map(current.map((option) => [option.value, option]));
        next.forEach((option) => options.set(option.value, option));
        return Array.from(options.values());
    }

    /**
     * Loads the next remote result page
     *
     * @returns {void}
     */
    nextPage() {
        if (!this.more.disabled) {
            void this.loadPage(this.page + 1, this.query);
        }
    }

    /**
     * Replaces remote options while keeping selected values and order
     *
     * @param {Array<{value: string, label: string}>} items
     * @param {string} emptyStateKey
     * @returns {void}
     */
    setOptions(items, emptyStateKey) {
        const selected = this.selectedOptions();
        const selectedByValue = new Map(selected.map((option) => [option.value, option]));
        const availableValues = new Set(items.map((item) => item.value));
        this.remoteOptions = items;
        this.resultOptions = items;
        this.element.replaceChildren(...(this.ordered ? selected : []));

        if (this.clearable) {
            const emptyLabel = this.emptyOptionLabel || I18n.t("records.fields.empty_value");
            const emptySelected = selected.length === 0 || selected[0].value === "";
            this.element.append(new Option(emptyLabel, "", false, emptySelected));
            this.resultOptions = [{ value: "", label: emptyLabel }, ...items];
        }

        for (const item of items) {
            const chosen = selectedByValue.get(item.value);
            if (chosen && this.ordered) {
                chosen.text = item.label;
                continue;
            }
            this.element.append(new Option(item.label, item.value, false, Boolean(chosen)));
        }

        if (!this.ordered) {
            for (const option of selected) {
                if (!availableValues.has(option.value) && (!this.clearable || option.value !== "")) {
                    this.element.append(option);
                }
            }
        }

        this.stateKey = this.resultOptions.length === 0 && !this.canCreateValue() ? emptyStateKey : "";
        this.render();
    }

    /**
     * Returns selected native options in submission order
     *
     * @returns {HTMLOptionElement[]}
     */
    selectedOptions() {
        return Array.from(this.element.selectedOptions);
    }

    /**
     * Resolves a selected filter label independently from search requests
     *
     * @returns {Promise<void>}
     */
    async resolveSelectedValue() {
        if (this.sourceType !== "async" || !this.source) {
            return;
        }

        const value = this.element.value;
        if (!value) {
            this.abortResolve();
            this.resolvedValue = null;
            return;
        }
        if (this.resolvedValue === value) {
            return;
        }

        this.abortResolve();
        const controller = new AbortController();
        const requestId = ++this.resolveRequestId;
        this.resolveController = controller;
        const url = new URL(this.source, window.location.origin);
        url.searchParams.set("selected", value);
        url.searchParams.set("page", "1");

        try {
            const response = await HttpHelper.get(url.toString(), { signal: controller.signal });
            if (this.destroyed || requestId !== this.resolveRequestId || this.element.value !== value) {
                return;
            }

            const item = this.normalizeRemoteOptions(response.items).find((candidate) => candidate.value === value);
            const option = Array.from(this.element.options).find((candidate) => candidate.value === value);
            if (!item || !option) {
                return;
            }

            option.text = item.label;
            this.resolvedValue = value;
            this.render();
            this.element.dispatchEvent(new CustomEvent("lemonade:select:label-resolved", { bubbles: true }));
        } catch (error) {
            if (error.name !== "AbortError") {
                this.resolvedValue = null;
            }
        } finally {
            if (this.resolveController === controller) {
                this.resolveController = null;
            }
        }
    }

    /**
     * Aborts and invalidates the current search request
     *
     * @returns {void}
     */
    abortSearch() {
        this.searchRequestId++;
        this.searchController?.abort();
        this.searchController = null;
    }

    /**
     * Aborts and invalidates the selected-value request
     *
     * @returns {void}
     */
    abortResolve() {
        this.resolveRequestId++;
        this.resolveController?.abort();
        this.resolveController = null;
    }

    /**
     * Returns the empty-result state for the current query
     *
     * @param {string} query
     * @returns {string}
     */
    emptyStateKey(query) {
        if (this.resultOptions.length !== 0 || this.canCreateValue()) {
            return "";
        }
        return query === "" ? "admin.select.no_options" : this.noResultsKey;
    }

    /**
     * Reports whether a normalized option value or label exists
     *
     * @param {string} value
     * @returns {boolean}
     */
    hasNormalizedOption(value) {
        const normalized = Select.normalizeSearchText(value);
        return Array.from(this.element.options).some((option) => (
            Select.normalizeSearchText(option.value) === normalized
            || Select.normalizeSearchText(option.text) === normalized
        ));
    }

    /**
     * Reports whether another selected option uses the normalized value
     *
     * @param {string} value
     * @param {HTMLOptionElement|null} except
     * @returns {boolean}
     */
    hasSelectedNormalizedValue(value, except) {
        const normalized = Select.normalizeSearchText(value);
        return this.selectedOptions().some((option) => (
            option !== except && Select.normalizeSearchText(option.value) === normalized
        ));
    }

    /**
     * Reports whether the query may become a custom option
     *
     * @returns {boolean}
     */
    canCreateValue() {
        return this.allowCreate && this.query !== "" && !this.hasNormalizedOption(this.query);
    }

    /**
     * Adds the query as a selected native option
     *
     * @returns {void}
     */
    createValue() {
        const value = this.query.trim();
        if (!this.canCreateValue() || this.hasSelectedNormalizedValue(value, null)) {
            return;
        }

        this.element.append(new Option(value, value, false, true));
        this.localOptions.push({ value, label: value });
        this.searchInput.value = "";
        this.query = "";
        if (this.sourceType === "static") {
            this.resultOptions = this.localOptions;
        } else {
            this.remoteOptions = this.mergeOptions(this.remoteOptions, [{ value, label: value }]);
            this.resultOptions = this.remoteOptions;
        }
        this.stateKey = "";
        this.dispatchChange();
    }

    /**
     * Applies one result to the native select source of truth
     *
     * @param {HTMLOptionElement} option
     * @returns {void}
     */
    selectOption(option) {
        if (this.element.multiple) {
            if (!option.selected && this.hasSelectedNormalizedValue(option.value, option)) {
                return;
            }
            if (!option.selected && (this.allowCreate || this.ordered)) {
                this.element.append(option);
            }
            option.selected = !option.selected;
        } else {
            Array.from(this.element.options).forEach((candidate) => {
                candidate.selected = candidate === option;
            });
            this.close();
        }
        this.dispatchChange();
    }

    /**
     * Moves one selected option in native submission order
     *
     * @param {HTMLOptionElement} option
     * @param {-1|1} direction
     * @returns {void}
     */
    moveSelectedOption(option, direction) {
        const selected = this.selectedOptions();
        const position = selected.indexOf(option);
        const neighbor = selected[position + direction];
        if (!neighbor) {
            return;
        }

        if (direction < 0) {
            this.element.insertBefore(option, neighbor);
        } else {
            this.element.insertBefore(neighbor, option);
        }
        this.dispatchChange();
    }

    /**
     * Emits native change and renders its resulting state
     *
     * @returns {void}
     */
    dispatchChange() {
        this.element.dispatchEvent(new Event("change", { bubbles: true }));
    }

    /**
     * Returns a native option by its current render index
     *
     * @param {string|undefined} index
     * @returns {HTMLOptionElement|null}
     */
    optionAt(index) {
        const option = this.nativeOptions?.[Number(index)];
        return option instanceof HTMLOptionElement ? option : null;
    }

    /**
     * Renders from one native-option snapshot
     *
     * @returns {void}
     */
    render() {
        if (this.destroyed) {
            return;
        }

        this.nativeOptions = Array.from(this.element.options);
        this.nativeOptionsByValue = new Map(this.nativeOptions.map((option) => [option.value, option]));
        const selected = this.nativeOptions.filter((option) => option.selected);
        this.syncControlState();
        this.renderTrigger(selected);
        this.renderResults();
        this.positionDropdown();
    }

    /**
     * Synchronizes disabled, invalid and ARIA state
     *
     * @returns {void}
     */
    syncControlState() {
        const disabled = this.element.disabled;
        this.root.classList.toggle("is-disabled", disabled);
        this.root.classList.toggle("is-invalid", this.element.classList.contains("is-invalid"));
        this.trigger.setAttribute("aria-disabled", String(disabled));
        this.trigger.tabIndex = disabled ? -1 : 0;
    }

    /**
     * Renders selected values and ordering controls
     *
     * @param {HTMLOptionElement[]} selected
     * @returns {void}
     */
    renderTrigger(selected) {
        this.trigger.replaceChildren();
        if (selected.length === 0) {
            const placeholder = document.createElement("span");
            const key = this.element.getAttribute("data-lemonade-select-placeholder-key") || "admin.select.search";
            placeholder.textContent = I18n.t(key);
            placeholder.setAttribute("data-lemonade-i18n", key);
            this.trigger.append(placeholder);
        } else if (!this.element.multiple) {
            const value = document.createElement("span");
            value.className = "lm-select-value";
            value.textContent = selected[0].text;
            this.trigger.append(value);
        } else {
            selected.forEach((option, position) => {
                this.trigger.append(this.createToken(option, position, selected.length));
            });
        }

        const indicator = document.createElement("i");
        indicator.className = BootstrapIcons.className("chevron-down");
        indicator.classList.add("lm-select-indicator");
        indicator.setAttribute("aria-hidden", "true");
        this.trigger.append(indicator);
    }

    /**
     * Builds one selected-value token with ordering controls
     *
     * @param {HTMLOptionElement} option
     * @param {number} position
     * @param {number} selectedCount
     * @returns {HTMLElement}
     */
    createToken(option, position, selectedCount) {
        const optionIndex = this.nativeOptions.indexOf(option);
        const token = document.createElement("span");
        token.className = "lm-select-token";
        const label = document.createElement("span");
        label.className = "lm-select-token-label";
        label.textContent = option.text;
        token.append(label);

        if (this.ordered) {
            const moves = [
                { symbol: "↑", direction: -1, label: "records.relations.move_earlier" },
                { symbol: "↓", direction: 1, label: "records.relations.move_later" },
            ];
            for (const move of moves) {
                const button = document.createElement("button");
                button.type = "button";
                button.className = "lm-select-token-move";
                button.textContent = move.symbol;
                button.disabled = position + move.direction < 0 || position + move.direction >= selectedCount;
                button.setAttribute("aria-label", I18n.t(move.label));
                button.dataset.lemonadeSelectMove = String(move.direction);
                button.dataset.lemonadeSelectOptionIndex = String(optionIndex);
                token.append(button);
            }
        }

        const remove = document.createElement("button");
        remove.type = "button";
        remove.className = "lm-select-token-remove";
        remove.textContent = "×";
        remove.setAttribute("aria-label", `${I18n.t("admin.common.delete")}: ${option.text}`);
        remove.dataset.lemonadeSelectRemove = "";
        remove.dataset.lemonadeSelectOptionIndex = String(optionIndex);
        token.append(remove);
        return token;
    }

    /**
     * Renders result buttons using the prepared native option map
     *
     * @returns {void}
     */
    renderResults() {
        this.results.replaceChildren();
        if (this.stateKey) {
            const state = document.createElement("span");
            state.className = "lm-select-state";
            state.textContent = I18n.t(this.stateKey);
            state.setAttribute("data-lemonade-i18n", this.stateKey);
            this.results.append(state);
        }

        for (const result of this.resultOptions) {
            const option = this.nativeOptionsByValue.get(result.value);
            if (option === undefined) {
                continue;
            }
            const item = document.createElement("button");
            item.type = "button";
            item.className = `lm-select-option${option.selected ? " is-selected" : ""}`;
            item.setAttribute("role", "option");
            item.setAttribute("aria-selected", String(option.selected));
            item.setAttribute("data-lemonade-select-option", "");
            item.dataset.lemonadeSelectValue = result.value;
            item.textContent = result.label;
            this.results.append(item);
        }

        if (this.canCreateValue()) {
            const create = document.createElement("button");
            create.type = "button";
            create.className = "lm-select-option lm-select-option-create";
            create.textContent = I18n.t(this.createLabelKey, { name: this.query });
            create.setAttribute("data-lemonade-select-option", "");
            create.setAttribute("data-lemonade-select-create", "");
            create.setAttribute("data-lemonade-i18n", this.createLabelKey);
            create.setAttribute("data-lemonade-i18n-param-name", this.query);
            this.results.append(create);
        }
    }

    /**
     * Restores the native select and cancels pending work
     *
     * @returns {void}
     */
    destroy() {
        if (this.destroyed) {
            return;
        }

        this.destroyed = true;
        this.abortSearch();
        this.abortResolve();
        this.searchDebounce?.cancel();
        this.unbindOpenEvents();
        this.listenerRemovers.forEach((remove) => remove());
        this.listenerRemovers = [];
        this.dropdown.remove();
        this.element.classList.remove("lm-select-native");
        if (this.root.parentNode !== null) {
            this.root.replaceWith(this.element);
        } else {
            this.element.remove();
        }
        delete this.element.lemonadeSelect;
    }

    /**
     * Finds select elements in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {HTMLSelectElement[]}
     */
    static elements(root) {
        const elements = [];
        if (root.matches?.("select.form-select")) {
            elements.push(root);
        }
        elements.push(...DomHelper.queryAll("select.form-select", root));
        return elements;
    }

    /**
     * Mounts uninitialized selects in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static mount(root = document) {
        for (const element of this.elements(root)) {
            if (element.lemonadeSelect) {
                continue;
            }
            element.lemonadeSelect = new Select(element);
            element.lemonadeSelect.init();
        }
    }

    /**
     * Destroys enhanced selects in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static destroy(root = document) {
        for (const element of this.elements(root)) {
            element.lemonadeSelect?.destroy();
        }
    }
}

export function mount(root = document) {
    Select.mount(root);
}

export function destroy(root = document) {
    Select.destroy(root);
}

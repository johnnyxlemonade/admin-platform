/*!
 * Lemonade Tabs
 *
 * Coordinates accessible Admin tab panels without Bootstrap runtime dependencies.
 *
 * @link      https://lemonadeframework.cz/
 * @author    Honza Mudrak <honzamudrak@gmail.com>
 * @copyright Copyright (c) 2026 Honza Mudrak. All rights reserved.
 * @license   Apache-2.0 - see LICENSE
 */
import { BootstrapIcons } from "../core/lemonade-bootstrap-icons.js";
import { DomHelper } from "../core/lemonade-dom-helper.js";
import { EventHelper } from "../core/lemonade-event-helper.js";
import { I18n } from "../core/lemonade-i18n.js";
import { Dropdown } from "./lemonade-dropdown.js";

export class Tabs {
    /**
     * Prepares one scoped tab component
     *
     * @param {HTMLElement} root
     */
    constructor(root) {
        this.root = root;
        this.tabs = [];
        this.panels = new Map();
        this.currentTab = null;
        this.tabList = null;
        this.navigation = null;
        this.primaryTabs = null;
        this.overflow = null;
        this.overflowMenu = null;
        this.overflowFrame = null;
        this.overflowSignature = null;
        this.resizeObserver = null;
        this.dropdown = null;
        this.listenerRemovers = [];
        this.destroyed = false;
    }

    /**
     * Resolves owned tab-panel pairs and starts the component lifecycle
     *
     * @returns {boolean}
     */
    init() {
        this.collectTabs();
        if (this.tabs.length === 0) {
            return false;
        }

        this.currentTab = this.tabs.find((tab) => tab.getAttribute("aria-selected") === "true") || this.tabs[0];
        for (const tab of this.tabs) {
            this.listenerRemovers.push(
                EventHelper.on(tab, "click", (event) => this.handleTabClick(event)),
                EventHelper.on(tab, "keydown", (event) => this.handleTabKeydown(event)),
            );
        }
        this.activate(this.currentTab);
        this.setupOverflow();
        return true;
    }

    /**
     * Builds stable tab-to-panel relationships for this root only
     *
     * @returns {void}
     */
    collectTabs() {
        const candidates = this.root.querySelectorAll('[role="tab"]');
        for (const tab of candidates) {
            if (tab.closest("[data-lemonade-tabs]") !== this.root) {
                continue;
            }

            const panelId = tab.getAttribute("aria-controls");
            const panel = panelId ? this.root.ownerDocument.getElementById(panelId) : null;
            if (panel === null || panel.closest("[data-lemonade-tabs]") !== this.root) {
                continue;
            }

            this.tabs.push(tab);
            this.panels.set(tab, panel);
        }
    }

    /**
     * Activates one owned tab and emits the existing panel event
     *
     * @param {HTMLElement|string} tabOrId
     * @param {{focus?: boolean}} options
     * @returns {HTMLElement|null}
     */
    activate(tabOrId, { focus = false } = {}) {
        if (this.destroyed) {
            return null;
        }

        const activeTab = this.resolveTab(tabOrId);
        if (activeTab === null) {
            return null;
        }

        this.currentTab = activeTab;
        for (const tab of this.tabs) {
            const isActive = tab === activeTab;
            tab.classList.toggle("is-active", isActive);
            tab.setAttribute("aria-selected", String(isActive));
            tab.tabIndex = tab.parentElement === this.overflowMenu || isActive ? 0 : -1;
            this.panels.get(tab).hidden = !isActive;
        }

        this.panels.get(activeTab).dispatchEvent(new CustomEvent("lemonade:tabs:activated", {
            bubbles: true,
            detail: { tab: activeTab },
        }));

        if (focus) {
            activeTab.focus();
        }
        this.scheduleOverflow();
        return activeTab;
    }

    /**
     * Returns the active tab held by component state
     *
     * @returns {HTMLElement|null}
     */
    activeTab() {
        return this.currentTab;
    }

    /**
     * Creates overflow navigation with the existing Dropdown component
     *
     * @returns {void}
     */
    setupOverflow() {
        if (!this.root.hasAttribute("data-lemonade-tabs-overflow")) {
            return;
        }

        this.tabList = this.tabs[0].closest('[role="tablist"]');
        if (this.tabList === null || this.tabList.parentElement !== this.root) {
            this.tabList = null;
            return;
        }

        this.navigation = document.createElement("div");
        this.navigation.className = "lm-tabs-navigation";
        this.primaryTabs = document.createElement("div");
        this.primaryTabs.className = "lm-tabs-primary";
        this.tabList.before(this.navigation);
        this.navigation.append(this.primaryTabs);
        this.primaryTabs.append(this.tabList);

        this.overflow = document.createElement("div");
        this.overflow.className = "lm-tabs-overflow";
        this.overflow.hidden = true;

        const trigger = document.createElement("button");
        trigger.className = "lm-tabs-overflow-trigger";
        trigger.type = "button";
        trigger.setAttribute("data-lemonade-dropdown-trigger", "");
        trigger.setAttribute("aria-expanded", "false");

        const label = document.createElement("span");
        const labelKey = "admin.editor.more_sections";
        const translatedLabel = I18n.t(labelKey);
        label.textContent = translatedLabel === labelKey ? "More" : translatedLabel;
        label.setAttribute("data-lemonade-i18n", labelKey);
        trigger.append(label);

        const icon = document.createElement("i");
        BootstrapIcons.set(icon, "chevron-down");
        icon.setAttribute("aria-hidden", "true");
        trigger.append(icon);

        this.overflowMenu = document.createElement("div");
        this.overflowMenu.className = "lm-dropdown-menu lm-tabs-overflow-menu";
        this.overflowMenu.setAttribute("data-lemonade-dropdown-panel", "");
        this.overflowMenu.setAttribute("role", "tablist");
        this.overflowMenu.setAttribute("aria-label", label.textContent);
        this.overflowMenu.setAttribute("data-lemonade-i18n-aria-label", labelKey);
        this.overflowMenu.hidden = true;
        this.overflow.append(trigger, this.overflowMenu);
        this.navigation.append(this.overflow);
        this.dropdown = Dropdown.create(this.overflow, { placement: "bottom-end" });

        if ("ResizeObserver" in window) {
            this.resizeObserver = new ResizeObserver(() => this.scheduleOverflow());
            this.resizeObserver.observe(this.navigation);
        }
        this.listenerRemovers.push(
            EventHelper.on(document, "lemonade:locale:changed", () => this.scheduleOverflow(true)),
        );
        this.scheduleOverflow(true);
    }

    /**
     * Schedules one overflow calculation for the current animation frame
     *
     * @param {boolean} force
     * @returns {void}
     */
    scheduleOverflow(force = false) {
        if (this.navigation === null) {
            return;
        }
        if (force) {
            this.overflowSignature = null;
        }
        if (this.overflowFrame !== null) {
            return;
        }

        this.overflowFrame = window.requestAnimationFrame(() => {
            this.overflowFrame = null;
            this.updateOverflow();
        });
    }

    /**
     * Applies overflow only when the desired tab distribution changes
     *
     * @returns {void}
     */
    updateOverflow() {
        if (this.navigation === null || this.tabList === null || this.overflowMenu === null) {
            return;
        }

        const availableWidth = this.navigation.clientWidth;
        if (availableWidth === 0) {
            return;
        }

        const tabWidths = this.measureTabWidths();
        const tabGap = Number.parseFloat(window.getComputedStyle(this.tabList).columnGap) || 0;
        const totalWidth = this.tabsWidth(this.tabs, tabWidths, tabGap);
        const overflowTabs = new Set();

        if (totalWidth > availableWidth) {
            const navigationGap = Number.parseFloat(window.getComputedStyle(this.navigation).columnGap) || 0;
            const primaryWidth = Math.max(0, availableWidth - this.measureOverflowWidth() - navigationGap);
            const primary = [...this.tabs];

            while (primary.length > 1 && this.tabsWidth(primary, tabWidths, tabGap) > primaryWidth) {
                const index = this.lastMovableTabIndex(primary);
                if (index < 0) {
                    break;
                }
                overflowTabs.add(primary[index]);
                primary.splice(index, 1);
            }
        }

        const signature = this.tabs.filter((tab) => overflowTabs.has(tab)).map((tab) => tab.id).join("|");
        if (signature === this.overflowSignature) {
            return;
        }

        this.overflowSignature = signature;
        this.applyOverflow(overflowTabs);
    }

    /**
     * Measures primary-tab widths without moving the live controls
     *
     * @returns {Map<HTMLElement, number>}
     */
    measureTabWidths() {
        const measurement = this.tabList.cloneNode(false);
        measurement.removeAttribute("role");
        measurement.style.position = "absolute";
        measurement.style.visibility = "hidden";
        measurement.style.width = "max-content";
        measurement.style.minWidth = "0";
        measurement.style.pointerEvents = "none";

        const clones = this.tabs.map((tab) => {
            const clone = tab.cloneNode(true);
            clone.removeAttribute("id");
            clone.classList.add("lm-tab");
            clone.classList.remove("lm-dropdown-item");
            measurement.append(clone);
            return clone;
        });
        this.primaryTabs.append(measurement);

        const widths = new Map();
        this.tabs.forEach((tab, index) => widths.set(tab, clones[index].getBoundingClientRect().width));
        measurement.remove();
        return widths;
    }

    /**
     * Measures the localized overflow trigger without changing live visibility
     *
     * @returns {number}
     */
    measureOverflowWidth() {
        const measurement = this.overflow.cloneNode(true);
        measurement.hidden = false;
        measurement.style.position = "absolute";
        measurement.style.visibility = "hidden";
        measurement.style.pointerEvents = "none";
        this.navigation.append(measurement);
        const width = measurement.getBoundingClientRect().width;
        measurement.remove();
        return width;
    }

    /**
     * Calculates combined tab width for one candidate distribution
     *
     * @param {HTMLElement[]} tabs
     * @param {Map<HTMLElement, number>} widths
     * @param {number} gap
     * @returns {number}
     */
    tabsWidth(tabs, widths, gap) {
        const controlsWidth = tabs.reduce((total, tab) => total + (widths.get(tab) || 0), 0);
        return controlsWidth + Math.max(0, tabs.length - 1) * gap;
    }

    /**
     * Finds the last non-active tab that may move into overflow
     *
     * @param {HTMLElement[]} tabs
     * @returns {number}
     */
    lastMovableTabIndex(tabs) {
        for (let index = tabs.length - 1; index >= 0; index--) {
            if (tabs[index] !== this.currentTab) {
                return index;
            }
        }
        return -1;
    }

    /**
     * Moves controls only after the desired overflow set changed
     *
     * @param {Set<HTMLElement>} overflowTabs
     * @returns {void}
     */
    applyOverflow(overflowTabs) {
        for (const tab of this.tabs) {
            const inOverflow = overflowTabs.has(tab);
            tab.classList.toggle("lm-tab", !inOverflow);
            tab.classList.toggle("lm-dropdown-item", inOverflow);
            tab.tabIndex = inOverflow || tab === this.currentTab ? 0 : -1;
            (inOverflow ? this.overflowMenu : this.tabList).append(tab);
        }
        this.overflow.hidden = overflowTabs.size === 0;
        if (overflowTabs.size === 0) {
            this.dropdown?.close("layout");
        }
    }

    /**
     * Resolves an owned tab element or stable tab identifier
     *
     * @param {HTMLElement|string} tabOrId
     * @returns {HTMLElement|null}
     */
    resolveTab(tabOrId) {
        if (this.tabs.includes(tabOrId)) {
            return tabOrId;
        }
        return this.tabs.find((tab) => (
            tab.id === tabOrId || tab.getAttribute("aria-controls") === tabOrId
        )) || null;
    }

    /**
     * Activates a clicked tab
     *
     * @param {MouseEvent} event
     * @returns {void}
     */
    handleTabClick(event) {
        event.preventDefault();
        this.activate(event.currentTarget);
    }

    /**
     * Moves focus and activation with standard tab-list keys
     *
     * @param {KeyboardEvent} event
     * @returns {void}
     */
    handleTabKeydown(event) {
        const currentIndex = this.tabs.indexOf(event.currentTarget);
        let nextIndex = null;

        if (event.key === "ArrowLeft") {
            nextIndex = currentIndex === 0 ? this.tabs.length - 1 : currentIndex - 1;
        } else if (event.key === "ArrowRight") {
            nextIndex = currentIndex === this.tabs.length - 1 ? 0 : currentIndex + 1;
        } else if (event.key === "Home") {
            nextIndex = 0;
        } else if (event.key === "End") {
            nextIndex = this.tabs.length - 1;
        }

        if (nextIndex === null) {
            return;
        }
        event.preventDefault();
        this.activate(this.tabs[nextIndex], { focus: true });
    }

    /**
     * Restores original tab-list structure and removes all lifecycle state
     *
     * @returns {void}
     */
    destroy() {
        if (this.destroyed) {
            return;
        }

        this.listenerRemovers.forEach((remove) => remove());
        this.listenerRemovers = [];
        this.resizeObserver?.disconnect();
        this.dropdown?.destroy();
        if (this.overflowFrame !== null) {
            window.cancelAnimationFrame(this.overflowFrame);
            this.overflowFrame = null;
        }
        this.restoreTabList();
        this.tabs = [];
        this.panels.clear();
        this.currentTab = null;
        this.destroyed = true;
        delete this.root.lemonadeTabs;
    }

    /**
     * Restores all tabs to their original list and order
     *
     * @returns {void}
     */
    restoreTabList() {
        if (this.tabList === null || this.navigation === null) {
            return;
        }

        for (const tab of this.tabs) {
            tab.classList.add("lm-tab");
            tab.classList.remove("lm-dropdown-item");
            tab.tabIndex = tab === this.currentTab ? 0 : -1;
            this.tabList.append(tab);
        }
        this.navigation.before(this.tabList);
        this.navigation.remove();
        this.tabList = null;
        this.navigation = null;
        this.primaryTabs = null;
        this.overflow = null;
        this.overflowMenu = null;
        this.dropdown = null;
    }

    /**
     * Creates one idempotent tab component
     *
     * @param {HTMLElement} root
     * @returns {Tabs|null}
     */
    static create(root) {
        root.lemonadeTabs?.destroy();
        const tabs = new Tabs(root);
        if (!tabs.init()) {
            return null;
        }
        root.lemonadeTabs = tabs;
        return tabs;
    }

    /**
     * Finds tab roots in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {HTMLElement[]}
     */
    static elements(root) {
        const elements = [];
        if (root.matches?.("[data-lemonade-tabs]")) {
            elements.push(root);
        }
        elements.push(...DomHelper.queryAll("[data-lemonade-tabs]", root));
        return elements;
    }

    /**
     * Mounts tab roots in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static mount(root = document) {
        for (const element of this.elements(root)) {
            if (!element.lemonadeTabs) {
                Tabs.create(element);
            }
        }
    }

    /**
     * Destroys tab roots in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static destroy(root = document) {
        for (const element of this.elements(root)) {
            element.lemonadeTabs?.destroy();
        }
    }
}

export function mount(root = document) {
    Tabs.mount(root);
}

export function destroy(root = document) {
    Tabs.destroy(root);
}

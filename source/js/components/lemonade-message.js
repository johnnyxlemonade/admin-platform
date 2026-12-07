/*!
 * Lemonade Message
 *
 * Displays transient admin feedback messages.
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

export class Message {
    /**
     * Initializes the page-wide delegated message lifecycle once
     *
     * @returns {void}
     */
    static init() {
        if (this.initialized) {
            return;
        }

        this.initialized = true;
        this.ensureContainer();
        this.bindEvents();
        this.consumeFlashMessages();
    }

    /**
     * Creates and schedules one message in its resolved container
     *
     * @param {object} options
     * @returns {HTMLElement|null}
     */
    static show(options) {
        this.init();
        const settings = this.normalizeOptions(options);
        const text = this.resolveText(settings);
        if (text === "") {
            return null;
        }

        const container = this.resolveContainer(settings.target);
        this.enforceStackLimit(container);
        const record = this.buildRecord(container, settings, text);
        container.prepend(record.element);
        this.records.push(record);
        this.observeContainers();

        if (settings.timeout > 0) {
            record.timeoutId = window.setTimeout(() => this.dismiss(record), settings.timeout);
        }
        return record.element;
    }

    /**
     * Normalizes the public options into one current contract
     *
     * @param {unknown} options
     * @returns {object}
     */
    static normalizeOptions(options) {
        const input = options && typeof options === "object" ? options : {};
        const timeout = input.timeout === undefined ? 5000 : Number(input.timeout);

        return {
            type: this.normalizeType(input.type),
            message: typeof input.message === "string" ? input.message : "",
            key: typeof input.key === "string" ? input.key : "",
            params: input.params && typeof input.params === "object" ? input.params : {},
            timeout: Number.isFinite(timeout) && timeout > 0 ? timeout : 0,
            target: input.target instanceof HTMLElement ? input.target : null,
        };
    }

    /**
     * Builds one message DOM tree and its timer record
     *
     * @param {HTMLElement} container
     * @param {object} settings
     * @param {string} text
     * @returns {object}
     */
    static buildRecord(container, settings, text) {
        const element = document.createElement("div");
        element.className = `lm-message lm-message--${settings.type}`;
        element.setAttribute("role", ["warning", "error"].includes(settings.type) ? "alert" : "status");

        const icon = document.createElement("i");
        BootstrapIcons.set(icon, this.getIcon(settings.type));
        icon.classList.add("lm-message-icon");
        icon.setAttribute("aria-hidden", "true");

        const copy = document.createElement("span");
        copy.className = "lm-message-copy";
        copy.textContent = text;

        const close = document.createElement("button");
        close.className = "lm-message-close";
        close.type = "button";
        close.setAttribute("data-lemonade-message-close", "");
        this.syncCloseLabel(close);
        const closeIcon = document.createElement("i");
        BootstrapIcons.set(closeIcon, "x-lg");
        closeIcon.setAttribute("aria-hidden", "true");
        close.append(closeIcon);
        element.append(icon, copy, close);

        let progress = null;
        if (settings.timeout > 0) {
            progress = document.createElement("span");
            progress.className = "lm-message-progress";
            const progressBar = document.createElement("span");
            progressBar.className = "lm-message-progress-bar";
            progress.append(progressBar);
            element.style.setProperty("--lm-message-timeout", `${settings.timeout}ms`);
            element.append(progress);
        }

        return {
            container,
            element,
            copy,
            close,
            progress,
            settings,
            timeoutId: null,
            removeTimeoutId: null,
        };
    }

    /**
     * Displays a success message
     *
     * @param {string} message
     * @param {number} timeout
     * @returns {HTMLElement|null}
     */
    static success(message, timeout = 5000) {
        return this.show({ type: "success", message, timeout });
    }

    /**
     * Displays an informational message
     *
     * @param {string} message
     * @param {number} timeout
     * @returns {HTMLElement|null}
     */
    static info(message, timeout = 5000) {
        return this.show({ type: "info", message, timeout });
    }

    /**
     * Displays a warning message
     *
     * @param {string} message
     * @param {number} timeout
     * @returns {HTMLElement|null}
     */
    static warning(message, timeout = 5000) {
        return this.show({ type: "warning", message, timeout });
    }

    /**
     * Displays an error message
     *
     * @param {string} message
     * @param {number} timeout
     * @returns {HTMLElement|null}
     */
    static error(message, timeout = 5000) {
        return this.show({ type: "error", message, timeout });
    }

    /**
     * Removes all records or records from one local target
     *
     * @param {HTMLElement|null} target
     * @returns {void}
     */
    static clear(target = null) {
        const container = target === null ? null : this.findContainer(target);
        if (target !== null && container === null) {
            return;
        }

        this.records
            .filter((record) => container === null || record.container === container)
            .forEach((record) => this.remove(record));
    }

    /**
     * Resolves the global or target-local message container
     *
     * @param {HTMLElement|null} target
     * @returns {HTMLElement}
     */
    static resolveContainer(target) {
        if (target !== null) {
            return this.containerFor(target);
        }
        if (!this.container?.isConnected) {
            this.ensureContainer();
        }
        return this.container;
    }

    /**
     * Ensures the global document message container exists
     *
     * @returns {void}
     */
    static ensureContainer() {
        this.container = this.containerFor(document.body);
    }

    /**
     * Returns or creates the direct message container of one target
     *
     * @param {HTMLElement} target
     * @returns {HTMLElement}
     */
    static containerFor(target) {
        const existing = this.findContainer(target);
        if (existing !== null) {
            existing.classList.add("lm-message-container");
            return existing;
        }

        const container = document.createElement("div");
        container.className = "lm-message-container";
        container.setAttribute("data-lemonade-message-container", "");
        target.append(container);
        return container;
    }

    /**
     * Finds a target container without scanning unrelated descendants
     *
     * @param {HTMLElement} target
     * @returns {HTMLElement|null}
     */
    static findContainer(target) {
        if (target.matches?.("[data-lemonade-message-container]")) {
            return target;
        }
        return DomHelper.queryAll(":scope > [data-lemonade-message-container]", target)[0] || null;
    }

    /**
     * Registers one delegated click listener and locale listener
     *
     * @returns {void}
     */
    static bindEvents() {
        this.listenerRemovers.push(
            EventHelper.on(document, "click", (event) => this.handleDocumentClick(event)),
            EventHelper.on(document, "lemonade:locale:changed", () => {
                this.records.forEach((record) => this.renderRecord(record));
            }),
        );
    }

    /**
     * Handles close, clear and declarative message triggers centrally
     *
     * @param {MouseEvent} event
     * @returns {void}
     */
    static handleDocumentClick(event) {
        const target = event.target instanceof Element ? event.target : null;
        const close = target?.closest("[data-lemonade-message-close]");
        if (close !== null && close !== undefined) {
            if (close.closest("[data-lemonade-message-container]") === null) {
                return;
            }
            const element = close.closest(".lm-message");
            const record = this.records.find((candidate) => candidate.element === element);
            if (record) {
                this.dismiss(record);
            } else {
                element?.remove();
            }
            return;
        }

        const clear = target?.closest("[data-lemonade-message-clear]");
        if (clear !== null && clear !== undefined) {
            event.preventDefault();
            this.clear();
            return;
        }

        const trigger = target?.closest("[data-lemonade-message-trigger]");
        if (trigger !== null && trigger !== undefined) {
            event.preventDefault();
            this.show(this.getOptionsFromElement(trigger));
        }
    }

    /**
     * Converts server-rendered flash nodes into managed messages
     *
     * @returns {void}
     */
    static consumeFlashMessages() {
        for (const element of DomHelper.queryAll("[data-lemonade-message]", document)) {
            this.show(this.getOptionsFromElement(element));
            element.remove();
        }
    }

    /**
     * Reads the public message data attributes from one element
     *
     * @param {HTMLElement} element
     * @returns {object}
     */
    static getOptionsFromElement(element) {
        return {
            type: element.getAttribute("data-lemonade-message-type") || "info",
            message: element.getAttribute("data-lemonade-message-text") || "",
            key: element.getAttribute("data-lemonade-message-key") || "",
            params: this.parseParams(element.getAttribute("data-lemonade-message-params")),
            timeout: element.hasAttribute("data-lemonade-message-timeout")
                ? Number(element.getAttribute("data-lemonade-message-timeout"))
                : 5000,
        };
    }

    /**
     * Resolves translated or literal message copy
     *
     * @param {object} settings
     * @returns {string}
     */
    static resolveText(settings) {
        if (settings.key !== "") {
            return this.translate(settings.key, settings.message, settings.params);
        }
        return settings.message;
    }

    /**
     * Refreshes translated copy without searching the message DOM again
     *
     * @param {object} record
     * @returns {void}
     */
    static renderRecord(record) {
        const text = this.resolveText(record.settings);
        if (text !== "") {
            record.copy.textContent = text;
        }
        this.syncCloseLabel(record.close);
    }

    /**
     * Applies the current translated close label
     *
     * @param {HTMLButtonElement} close
     * @returns {void}
     */
    static syncCloseLabel(close) {
        const label = this.translate("admin.message.close", "Close");
        close.setAttribute("aria-label", label);
        close.title = label;
    }

    /**
     * Starts the leaving transition and schedules final removal
     *
     * @param {object} record
     * @returns {void}
     */
    static dismiss(record) {
        if (!record || record.element.classList.contains("is-leaving")) {
            return;
        }

        this.clearTimer(record, "timeoutId");
        record.progress?.remove();
        record.progress = null;
        record.element.classList.add("is-leaving");
        record.removeTimeoutId = window.setTimeout(() => this.remove(record), 160);
    }

    /**
     * Removes one record and clears all of its timers
     *
     * @param {object} record
     * @returns {void}
     */
    static remove(record) {
        const index = this.records.indexOf(record);
        if (index < 0) {
            return;
        }

        this.clearTimer(record, "timeoutId");
        this.clearTimer(record, "removeTimeoutId");
        record.element.remove();
        this.records.splice(index, 1);
        if (this.records.length === 0) {
            this.containerObserver?.disconnect();
            this.containerObserver = null;
        }
    }

    /**
     * Clears one timer property on a message record
     *
     * @param {object} record
     * @param {string} property
     * @returns {void}
     */
    static clearTimer(record, property) {
        if (record[property] !== null) {
            window.clearTimeout(record[property]);
            record[property] = null;
        }
    }

    /**
     * Enforces the three-message limit independently per container
     *
     * @param {HTMLElement} container
     * @returns {void}
     */
    static enforceStackLimit(container) {
        const records = this.records.filter((record) => record.container === container);
        while (records.length >= 3) {
            this.remove(records.shift());
        }
    }

    /**
     * Cleans records when a modal or another local target leaves the DOM
     *
     * @returns {void}
     */
    static observeContainers() {
        if (this.containerObserver !== null || this.records.length === 0) {
            return;
        }

        this.containerObserver = new MutationObserver(() => {
            this.records
                .filter((record) => !record.container.isConnected || !record.element.isConnected)
                .forEach((record) => this.remove(record));
        });
        this.containerObserver.observe(document.body, { childList: true, subtree: true });
    }

    /**
     * Normalizes supported presentation types
     *
     * @param {unknown} type
     * @returns {string}
     */
    static normalizeType(type) {
        return ["success", "info", "warning", "error"].includes(type) ? type : "info";
    }

    /**
     * Returns the Bootstrap icon name for one message type
     *
     * @param {string} type
     * @returns {string}
     */
    static getIcon(type) {
        return {
            success: "check-circle",
            info: "info-circle",
            warning: "exclamation-triangle",
            error: "x-circle",
        }[type];
    }

    /**
     * Translates a key while preserving server-provided fallback copy
     *
     * @param {string} key
     * @param {string} fallback
     * @param {object} params
     * @returns {string}
     */
    static translate(key, fallback, params = {}) {
        const translated = I18n.t(key, params);
        return translated === key ? fallback : translated;
    }

    /**
     * Parses declarative translation parameters
     *
     * @param {string|null} value
     * @returns {object}
     */
    static parseParams(value) {
        if (!value) {
            return {};
        }
        try {
            const params = JSON.parse(value);
            return params && typeof params === "object" ? params : {};
        } catch (_error) {
            return {};
        }
    }
}

Message.initialized = false;
Message.container = null;
Message.records = [];
Message.listenerRemovers = [];
Message.containerObserver = null;

function initializeStandaloneMessages() {
    if (!document.querySelector("[data-lemonade-admin-shell]")) {
        Message.init();
    }
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeStandaloneMessages, { once: true });
} else {
    initializeStandaloneMessages();
}

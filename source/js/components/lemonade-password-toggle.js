/*!
 * Lemonade Password Toggle
 *
 * Toggles password field visibility.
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

export class PasswordToggle {
    /**
     * Binds shared delegation once and synchronizes one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static mount(root = document) {
        if (!this.isBound) {
            this.isBound = true;
            EventHelper.delegate(document, "click", "[data-lemonade-password-toggle]", (event, toggle) => {
                event.preventDefault();
                this.toggle(toggle);
            });
            EventHelper.on(document, "lemonade:locale:changed", () => this.syncAll(document));
        }

        this.syncAll(root);
    }

    /**
     * Toggles one related native password input
     *
     * @param {HTMLElement} toggle
     * @returns {void}
     */
    static toggle(toggle) {
        const input = this.getInput(toggle);
        if (input === null) {
            return;
        }

        input.type = input.type === "password" ? "text" : "password";
        this.sync(toggle, input);
    }

    /**
     * Resolves the password input owned by one field wrapper
     *
     * @param {HTMLElement} toggle
     * @returns {HTMLInputElement|null}
     */
    static getInput(toggle) {
        const field = DomHelper.closest(toggle, ".lm-auth-field, .lemonade-install-control");
        return field?.querySelector("[data-lemonade-password-input]") || null;
    }

    /**
     * Synchronizes all toggles in one lifecycle scope
     *
     * @param {Document|HTMLElement} root
     * @returns {void}
     */
    static syncAll(root) {
        for (const toggle of this.elements(root)) {
            const input = this.getInput(toggle);
            if (input !== null) {
                this.sync(toggle, input);
            }
        }
    }

    /**
     * Returns toggle elements including the lifecycle root itself
     *
     * @param {Document|HTMLElement} root
     * @returns {HTMLElement[]}
     */
    static elements(root) {
        const elements = [];
        if (root.matches?.("[data-lemonade-password-toggle]")) {
            elements.push(root);
        }
        elements.push(...DomHelper.queryAll("[data-lemonade-password-toggle]", root));
        return elements;
    }

    /**
     * Synchronizes icon, pressed state and translated accessible name
     *
     * @param {HTMLElement} toggle
     * @param {HTMLInputElement} input
     * @returns {void}
     */
    static sync(toggle, input) {
        const visible = input.type === "text";
        const keyAttribute = visible ? "data-lemonade-password-hide-key" : "data-lemonade-password-show-key";
        const defaultKey = visible ? "auth.password.hide" : "auth.password.show";
        const key = toggle.getAttribute(keyAttribute) || defaultKey;

        toggle.setAttribute("aria-pressed", String(visible));
        toggle.setAttribute("aria-label", I18n.t(key));
        const icon = toggle.querySelector(".bi");
        if (icon !== null) {
            BootstrapIcons.set(icon, visible ? "eye-slash" : "eye");
        }
    }
}

PasswordToggle.isBound = false;

export function mount(root = document) {
    PasswordToggle.mount(root);
}

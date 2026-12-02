import assert from "node:assert/strict";
import test from "node:test";

let form = null;
globalThis.document = {
    readyState: "loading",
    addEventListener() {},
    getElementById: (id) => id === "record-editor" ? form : null,
};

const { Action } = await import("../../source/js/components/lemonade-action.js");

/**
 * Creates one successful form control for action payload tests
 *
 * @param {string} name
 * @param {string} value
 * @returns {object}
 */
function control(name, value) {
    return {
        name: name,
        value: value,
        disabled: false,
        type: "text",
        tagName: "INPUT",
        checked: false,
        hasAttribute: () => false,
    };
}

/**
 * Creates an action bound to the test editor form
 *
 * @returns {Action}
 */
function action() {
    return new Action({
        getAttribute: (name) => ({
            "data-lemonade-form": "record-editor",
            "data-lemonade-action-key": "save",
        })[name] ?? null,
    });
}

test("action payload preserves existing flat, array and keyed field shapes", () => {
    form = {
        querySelectorAll: () => [],
        elements: [
            control("title", "Record"),
            control("tags[]", "first"),
            control("tags[]", "second"),
            control("settings[theme]", "dark"),
        ],
    };

    assert.deepEqual(action().getPayload(), {
        action: "save",
        payload: {
            title: "Record",
            tags: ["first", "second"],
            settings: { theme: "dark" },
        },
    });
});

test("action payload expands repeatable field names into nested values", () => {
    form = {
        querySelectorAll: () => [],
        elements: [
            control("field_130_present", "1"),
            control("field_130[order][]", "20"),
            control("field_130[order][]", "21"),
            control("field_130[items][20][id]", "20"),
            control("field_130[items][20][field_3]", "First department"),
            control("field_130[items][21][id]", "21"),
            control("field_130[items][21][field_3]", "Second department"),
        ],
    };

    assert.deepEqual(action().getPayload(), {
        action: "save",
        payload: {
            field_130_present: "1",
            field_130: {
                order: ["20", "21"],
                items: {
                    20: { id: "20", field_3: "First department" },
                    21: { id: "21", field_3: "Second department" },
                },
            },
        },
    });
});

import assert from "node:assert/strict";
import { readFile } from "node:fs/promises";
import test from "node:test";

class FakeElement {
    constructor(tagName = "div") {
        this.tagName = tagName.toUpperCase();
        this.children = [];
        this.dataset = {};
        this.attributes = new Map();
        this.classList = { add() {}, remove() {} };
        this.disabled = false;
        this.textContent = "";
    }

    append(...children) {
        this.children.push(...children);
    }

    replaceChildren(...children) {
        this.children = [...children];
    }

    setAttribute(name, value) {
        this.attributes.set(name, String(value));
    }

    removeAttribute(name) {
        this.attributes.delete(name);
    }

    addEventListener() {}
}

globalThis.document = {
    createElement: (tagName) => new FakeElement(tagName),
    createTextNode: (text) => ({ textContent: text }),
};
globalThis.fieldBuilderSortable = { destroy() {}, mount() {} };
globalThis.fieldBuilderTabs = { destroy() {}, create() {} };

const source = (await readFile(new URL("../../source/js/components/lemonade-field-builder.js", import.meta.url), "utf8"))
    .replace(/^import .*;\n/gm, "")
    .replace(
        "export class FieldBuilder",
        `const I18n = { t: (key) => key, apply: async () => {} };
const Modal = {};
const Sortable = globalThis.fieldBuilderSortable;
const Tabs = globalThis.fieldBuilderTabs;
const normalizeUrlSegment = (value) => value;
const mountComponents = async () => {};
const destroyComponents = async () => {};
class FieldBuilderItemEditor {}
export class FieldBuilder`,
    );
const { FieldBuilder } = await import(`data:text/javascript;base64,${Buffer.from(source).toString("base64")}`);

function flatBuilder(rows = []) {
    const builder = Object.create(FieldBuilder.prototype);
    builder.list = new FakeElement();
    builder.layout = new FakeElement();
    builder.state = { fields: [], rows: rows, tabs: [] };
    builder.renderArchivedFields = () => {};
    builder.createTabActions = () => ({ kind: "tab-actions" });
    builder.emptyState = () => ({ kind: "empty-state" });
    builder.createLayoutDropZone = () => ({ kind: "drop-zone" });
    builder.createLayoutRow = () => ({ kind: "layout-row" });

    return builder;
}

test("new empty definition exposes the first layout-tab action", () => {
    const builder = flatBuilder();

    builder.render();

    assert.deepEqual(builder.layout.children.map((child) => child.kind), ["tab-actions", "empty-state"]);
});

test("existing flat definition exposes the first layout-tab action before its rows", () => {
    const builder = flatBuilder([{ columns: [{ field: "title", span: 12 }] }]);

    builder.render();

    assert.deepEqual(builder.layout.children.map((child) => child.kind), [
        "tab-actions",
        "drop-zone",
        "layout-row",
        "drop-zone",
    ]);
});

test("layout without an active tab offers only the safe first-tab action", () => {
    const builder = Object.create(FieldBuilder.prototype);
    builder.state = { tabs: [] };
    builder.activeTab = undefined;
    builder.action = (label) => ({ label: label });

    const actions = builder.createTabActions();

    assert.deepEqual(actions.children.map((child) => child.label), ["add_tab"]);
});

test("creating the first layout tab assigns existing flat rows to it", () => {
    const builder = Object.create(FieldBuilder.prototype);
    builder.state = {
        tabs: [],
        rows: [
            { columns: [{ field: "title", span: 12 }] },
            { columns: [{ field: "description", span: 12 }] },
        ],
    };
    builder.labels = { invalid_tab_name: "invalid" };
    builder.status = { textContent: "previous" };
    builder.changed = () => {
        builder.changeCount = (builder.changeCount || 0) + 1;
    };
    const modal = { closeCount: 0, close() { this.closeCount += 1; } };
    const input = { value: "Základní údaje", focus() {} };
    const error = { textContent: "" };

    builder.applyTab(modal, input, error, null);

    assert.equal(builder.state.tabs.length, 1);
    assert.equal(builder.state.tabs[0].name, "Základní údaje");
    assert.equal(builder.activeTab, builder.state.tabs[0].key);
    assert.deepEqual(builder.state.rows.map((row) => row.tab), [builder.activeTab, builder.activeTab]);
    assert.equal(builder.changeCount, 1);
    assert.equal(modal.closeCount, 1);
});

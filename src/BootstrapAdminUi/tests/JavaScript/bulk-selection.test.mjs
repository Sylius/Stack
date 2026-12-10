import assert from 'node:assert/strict';
import { test } from 'node:test';
import { initBulkDelete } from '../../assets/scripts/bulk-delete.js';
import { initCheckAll } from '../../assets/scripts/check-all.js';

function element(attributes = {}, properties = {}) {
    return {
        attributes,
        checked: false,
        disabled: true,
        indeterminate: false,
        ...properties,
        getAttribute: (name) => attributes[name] ?? null,
        matches: (selector) => Object.keys(attributes).some((name) => selector === `[${name}]`),
    };
}

// A root whose elements can be replaced, as a live component does when it renders again
function root() {
    const listeners = {};
    const elements = { triggers: [], items: [], actions: [] };

    return {
        elements,
        addEventListener: (name, callback) => { listeners[name] = callback; },
        dispatch: (name, target) => listeners[name]({ target }),
        querySelectorAll: (selector) => {
            if (selector.startsWith('[data-check-all=')) {
                return elements.triggers;
            }
            if (selector.includes('[data-check-all-group=')) {
                return elements.items;
            }
            if (selector.startsWith('[data-check-all-action=')) {
                return elements.actions;
            }

            throw new Error(`Unexpected selector ${selector}`);
        },
    };
}

function grid(page) {
    page.elements.triggers = [element({ 'data-check-all': 'index' })];
    page.elements.items = [
        element({ 'data-check-all-group': 'index' }, { value: '1' }),
        element({ 'data-check-all-group': 'index' }, { value: '2' }),
    ];
    page.elements.actions = [element({ 'data-check-all-action': 'index' })];
}

test('checks all the items and enables the bulk actions', () => {
    const page = root();
    grid(page);
    initCheckAll(page);

    page.dispatch('change', page.elements.triggers[0]);

    assert.deepEqual(page.elements.items.map((item) => item.checked), [true, true]);
    assert.equal(page.elements.triggers[0].checked, true);
    assert.equal(page.elements.actions[0].disabled, false);
});

test('marks the trigger as indeterminate when some items are checked', () => {
    const page = root();
    grid(page);
    initCheckAll(page);

    page.elements.items[0].checked = true;
    page.dispatch('change', page.elements.items[0]);

    assert.equal(page.elements.triggers[0].indeterminate, true);
    assert.equal(page.elements.triggers[0].checked, false);
    assert.equal(page.elements.actions[0].disabled, false);
});

test('keeps working with the items rendered again by a live component', () => {
    const page = root();
    grid(page);
    initCheckAll(page);

    grid(page);
    page.elements.items[1].checked = true;
    page.dispatch('change', page.elements.items[1]);

    assert.equal(page.elements.triggers[0].indeterminate, true);
    assert.equal(page.elements.actions[0].disabled, false);
});

test('submits the ids of the items checked when the form is submitted', () => {
    const page = root();
    grid(page);
    initBulkDelete(page);

    const appended = [];
    const stale = { remove: () => appended.push('removed') };
    const form = element({ 'data-bulk-delete': 'index' }, {
        appendChild: (input) => appended.push(input.attributes),
        ownerDocument: {
            createElement: () => {
                const attributes = {};

                return { attributes, setAttribute: (name, value) => { attributes[name] = value; } };
            },
        },
        querySelectorAll: () => [stale],
    });

    grid(page);
    page.elements.items[1].checked = true;
    page.dispatch('submit', form);

    assert.deepEqual(appended, ['removed', { type: 'hidden', name: 'ids[]', value: '2' }]);
});

test('ignores the other forms', () => {
    const page = root();
    initBulkDelete(page);

    assert.doesNotThrow(() => page.dispatch('submit', element({ method: 'post' })));
});

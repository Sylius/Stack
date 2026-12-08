import assert from 'node:assert/strict';
import { test } from 'node:test';
import TagsController from '../../assets/controllers/admin/tags_controller.js';

// Test the real controller with small DOM doubles; no browser or additional dependency is required.
function element(...classes) {
    const tokens = new Set(classes);
    const attributes = new Map();

    return {
        dataset: {},
        textContent: '',
        value: '',
        setAttribute: (name, value) => attributes.set(name, value),
        removeAttribute: name => attributes.delete(name),
        getAttribute: name => attributes.get(name) ?? null,
        classList: {
            contains: token => tokens.has(token),
            toggle: (token, force) => force ? tokens.add(token) : tokens.delete(token),
        },
    };
}

function setup({ tags = [], tagPattern = null, unique = true } = {}) {
    const tagTargets = [];
    const changes = [];

    // A tag as rendered by the "sylius_admin_ui_tags_tag" block: a label and a remove button.
    const tag = text => {
        const label = element();
        const button = element();
        const item = element();
        label.textContent = text;
        item.dataset.tag = text;
        item.label = label;
        item.button = button;
        item.querySelector = selector => ({ button, '[data-tag-label]': label })[selector];
        item.remove = () => tagTargets.splice(tagTargets.indexOf(item), 1);

        return item;
    };

    // "element" is a getter of Stimulus controllers, read from the context.
    const controller = Object.assign(new TagsController({ scope: { element: element() } }), {
        valueTarget: Object.assign(element(), { dispatchEvent: event => changes.push(event.type) }),
        listTarget: Object.assign(element(), { append: item => tagTargets.push(item) }),
        entryTarget: Object.assign(element(), { focus: () => {} }),
        templateTarget: { content: { firstElementChild: { cloneNode: () => tag('') } } },
        errorTarget: element('hidden'),
        hasErrorTarget: true,
        tagTargets,
        splitPatternValue: '[,;\\n]+',
        hasTagPatternValue: null !== tagPattern,
        tagPatternValue: tagPattern ?? '',
        uniqueValue: unique,
        removeLabelValue: 'Remove %tag%',
        invalidMessageValue: '"%tag%" is not valid.',
        hiddenClass: 'hidden',
        hasHiddenClass: true,
        invalidClass: 'is-invalid',
        hasInvalidClass: true,
    });
    tags.forEach(text => tagTargets.push(tag(text)));
    controller.connect();

    return { controller, changes };
}

function key(key) {
    let prevented = false;

    return { key, isComposing: false, preventDefault: () => { prevented = true; }, get prevented() { return prevented; } };
}

test('Enter adds the typed tag and writes the JSON list in the hidden input', () => {
    const { controller, changes } = setup({ tags: ['classic'] });
    controller.entryTarget.value = ' desert ';

    const event = key('Enter');
    controller.keydown(event);

    assert.equal(event.prevented, true);
    assert.deepEqual(controller.tagTargets.map(tag => tag.dataset.tag), ['classic', 'desert']);
    assert.equal(controller.valueTarget.value, '["classic","desert"]');
    assert.deepEqual(changes, ['change']);
    assert.equal(controller.entryTarget.value, '');

    const added = controller.tagTargets[1];
    assert.equal(added.label.textContent, 'desert');
    assert.equal(added.button.getAttribute('aria-label'), 'Remove desert');
    assert.equal(added.button.title, 'Remove desert');
});

test('a separator key adds the tag, other keys are typed', () => {
    const { controller } = setup();
    controller.entryTarget.value = 'saga';

    const letter = key('a');
    controller.keydown(letter);
    assert.equal(letter.prevented, false);
    assert.equal(controller.tagTargets.length, 0);

    controller.keydown(key(','));
    assert.deepEqual(controller.tagTargets.map(tag => tag.dataset.tag), ['saga']);
});

test('Backspace in an empty input removes the last tag', () => {
    const { controller } = setup({ tags: ['a', 'b'] });

    controller.keydown(key('Backspace'));

    assert.deepEqual(controller.tagTargets.map(tag => tag.dataset.tag), ['a']);
    assert.equal(controller.valueTarget.value, '["a"]');
});

test('pasting a list adds a tag per item and ignores the duplicates', () => {
    const { controller } = setup({ tags: ['Epic'] });
    let prevented = false;

    controller.paste({ clipboardData: { getData: () => 'one, epic;two\nOne' }, preventDefault: () => { prevented = true; } });

    assert.equal(prevented, true);
    assert.deepEqual(controller.tagTargets.map(tag => tag.dataset.tag), ['Epic', 'one', 'two']);
});

test('duplicates are kept when the list is not unique', () => {
    const { controller } = setup({ tags: ['a'], unique: false });

    controller.addAll('a, A');

    assert.deepEqual(controller.tagTargets.map(tag => tag.dataset.tag), ['a', 'a', 'A']);
});

test('a tag not matching the pattern stays in the input with an error', () => {
    const { controller } = setup({ tagPattern: '[^@\\s]+@[^@\\s]+' });

    controller.addAll('jane@example.com, nope');

    assert.deepEqual(controller.tagTargets.map(tag => tag.dataset.tag), ['jane@example.com']);
    assert.equal(controller.entryTarget.value, 'nope');
    assert.equal(controller.entryTarget.getAttribute('aria-invalid'), 'true');
    assert.equal(controller.errorTarget.textContent, '"nope" is not valid.');
    assert.equal(controller.errorTarget.classList.contains('hidden'), false);
    assert.equal(controller.element.classList.contains('is-invalid'), true);

    controller.clearError();

    assert.equal(controller.entryTarget.getAttribute('aria-invalid'), null);
    assert.equal(controller.errorTarget.classList.contains('hidden'), true);
    assert.equal(controller.element.classList.contains('is-invalid'), false);
});

test('tags rendered after a failed submit are flagged when they do not match the pattern', () => {
    const { controller } = setup({ tags: ['ok', 'NOT OK'], tagPattern: '[a-z]+' });

    assert.equal(controller.tagTargets[0].getAttribute('aria-invalid'), null);
    assert.equal(controller.tagTargets[1].getAttribute('aria-invalid'), 'true');
});

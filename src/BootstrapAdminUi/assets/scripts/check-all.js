/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// The listeners are delegated to the root and query the checkboxes when an event fires,
// so that they keep working with the checkboxes rendered again by a live component (e.g. a live grid).
export function initCheckAll(root) {
    root.addEventListener('change', (event) => {
        const target = event.target;

        if (target?.matches?.('[data-check-all]')) {
            toggleAll(root, target);

            return;
        }

        if (target?.matches?.('[data-check-all-group]')) {
            refresh(root, target.getAttribute('data-check-all-group'));
        }
    });
}

function groupItems(root, groupName) {
    return Array.from(root.querySelectorAll(`[data-check-all-group="${groupName}"]`));
}

function toggleAll(root, trigger) {
    const groupName = trigger.getAttribute('data-check-all');
    const checked = groupItems(root, groupName).some((item) => item.checked);

    groupItems(root, groupName).forEach((item) => {
        item.checked = !checked;
    });

    refresh(root, groupName);
}

function refresh(root, groupName) {
    const items = groupItems(root, groupName);
    const checkedCount = items.filter((item) => item.checked).length;

    root.querySelectorAll(`[data-check-all="${groupName}"]`).forEach((trigger) => {
        trigger.indeterminate = checkedCount > 0 && checkedCount < items.length;
        trigger.checked = items.length > 0 && checkedCount === items.length;
    });

    root.querySelectorAll(`[data-check-all-action="${groupName}"]`).forEach((button) => {
        button.disabled = checkedCount === 0;
    });
}

// Bound on import, as before; skipped where there is no document (e.g. the node tests)
if (typeof document !== 'undefined') {
    initCheckAll(document);
}

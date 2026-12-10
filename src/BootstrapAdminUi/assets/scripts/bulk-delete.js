/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

// The listener is delegated to the root and reads the checkboxes when the form is submitted,
// so that it keeps working with the checkboxes rendered again by a live component (e.g. a live grid).
export function initBulkDelete(root) {
    root.addEventListener('submit', (event) => {
        const form = event.target;
        if (!form?.matches?.('[data-bulk-delete]')) {
            return;
        }

        const groupName = form.getAttribute('data-bulk-delete');

        // The ids of a previous submit (e.g. when going back in the history) must not be sent again
        form.querySelectorAll('input[name="ids[]"]').forEach((input) => input.remove());

        root.querySelectorAll(`input[data-check-all-group="${groupName}"]`).forEach((item) => {
            if (!item.checked) {
                return;
            }

            const input = form.ownerDocument.createElement('input');
            input.setAttribute('type', 'hidden');
            input.setAttribute('name', 'ids[]');
            input.setAttribute('value', item.value);

            form.appendChild(input);
        });
    });
}

// Bound on import, as before; skipped where there is no document (e.g. the node tests)
if (typeof document !== 'undefined') {
    initBulkDelete(document);
}

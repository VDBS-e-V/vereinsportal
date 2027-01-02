/*
 * Menü-Editor für Web Controll → Headers (Formular mit [data-menu-editor]).
 *
 * Die Einträge stehen in Anzeigereihenfolge in einer Liste. Ein Eintrag mit data-depth="1" gehört zum Eintrag mit
 * data-depth="0" darüber; zwei Ebenen mehr gibt es nicht. Verschieben geht per Ziehen (⋮⋮) oder über die Schaltflächen
 * (Tastatur). Ein oberster Eintrag mit Untereinträgen wird samt seinen Untereinträgen verschoben. Beim Speichern wird die
 * Liste als JSON in das versteckte Feld "items" geschrieben; der Server leitet die Ebenen erneut ab (App\Modules\WebControl).
 */

const MENU_ROW = '[data-menu-row]';

function isRow(node) {
    return node instanceof Element && node.matches(MENU_ROW);
}

function depthOf(row) {
    return Number(row.dataset.depth);
}

function targetOf(row) {
    return row.querySelector('[data-menu-target]').value;
}

/** Die oberste Zeile über einer Untereinträge-Zeile (ihr Eintrag). */
function parentOf(row) {
    let node = row.previousElementSibling;

    while (isRow(node) && depthOf(node) === 1) {
        node = node.previousElementSibling;
    }

    return isRow(node) ? node : null;
}

/** Ein Eintrag mit seinen Untereinträgen; ein Untereintrag allein. */
function blockOf(row) {
    const block = [row];

    if (depthOf(row) === 0) {
        let node = row.nextElementSibling;

        while (isRow(node) && depthOf(node) === 1) {
            block.push(node);
            node = node.nextElementSibling;
        }
    }

    return block;
}

function blockEnd(row) {
    return blockOf(row).at(-1);
}

/** Untereinträge ohne Eintrag darüber werden oberste Ebene. */
function normalize(list) {
    let hasTop = false;

    list.querySelectorAll(`:scope > ${MENU_ROW}`).forEach((row) => {
        if (depthOf(row) === 0) {
            hasTop = true;
        } else if (!hasTop) {
            row.dataset.depth = '0';
        }
    });
}

/** Verschiebt eine Zeile (oder einen Eintrag mit Untereinträgen) nach oben. Gibt false zurück, wenn es nicht geht. */
function moveUp(row) {
    if (depthOf(row) === 0) {
        let node = row.previousElementSibling;

        while (isRow(node) && depthOf(node) === 1) {
            node = node.previousElementSibling;
        }

        if (!isRow(node)) {
            return false;
        }

        node.before(...blockOf(row));

        return true;
    }

    const previous = row.previousElementSibling;

    if (!isRow(previous) || depthOf(previous) !== 1) {
        return false;
    }

    previous.before(row);

    return true;
}

/** Verschiebt nach unten. Gibt false zurück, wenn es nicht geht. */
function moveDown(row) {
    if (depthOf(row) === 0) {
        const next = blockEnd(row).nextElementSibling;

        if (!isRow(next) || depthOf(next) !== 0) {
            return false;
        }

        blockEnd(next).after(...blockOf(row));

        return true;
    }

    const next = row.nextElementSibling;

    if (!isRow(next) || depthOf(next) !== 1) {
        return false;
    }

    next.after(row);

    return true;
}

/** Wird Untereintrag des Eintrags darüber (nur ohne eigene Untereinträge). */
function indent(row) {
    if (depthOf(row) !== 0 || blockOf(row).length > 1) {
        return false;
    }

    if (!isRow(row.previousElementSibling)) {
        return false;
    }

    row.dataset.depth = '1';

    return true;
}

/** Wird oberste Ebene; steht danach unmittelbar hinter dem Eintrag, zu dem er gehörte. */
function outdent(row) {
    if (depthOf(row) !== 1) {
        return false;
    }

    const parent = parentOf(row);

    if (parent) {
        const end = blockEnd(parent);

        if (end !== row) {
            end.after(row);
        }
    }

    row.dataset.depth = '0';

    return true;
}

export function initMenuEditor(form) {
    const list = form.querySelector('[data-menu-list]');
    const template = form.querySelector('[data-menu-template]');
    const itemsInput = form.querySelector('[data-menu-items]');
    const status = form.querySelector('[data-menu-status]');
    const empty = form.querySelector('[data-menu-empty]');

    const rows = () => Array.from(list.querySelectorAll(`:scope > ${MENU_ROW}`));

    const announce = (text) => {
        if (status) {
            status.textContent = text;
        }
    };

    const refresh = () => {
        normalize(list);

        rows().forEach((row) => {
            row.querySelector('[data-menu-url-field]').hidden = targetOf(row) !== 'external';
        });

        if (empty) {
            empty.hidden = rows().length > 0;
        }
    };

    const labelOf = (row) => row.querySelector('[data-menu-label]').value.trim() || 'Eintrag';

    const actions = {
        up: (row) => moveUp(row) && `„${labelOf(row)}“ nach oben verschoben.`,
        down: (row) => moveDown(row) && `„${labelOf(row)}“ nach unten verschoben.`,
        indent: (row) => indent(row) && `„${labelOf(row)}“ ist jetzt Untereintrag.`,
        outdent: (row) => outdent(row) && `„${labelOf(row)}“ ist jetzt oberste Ebene.`,
        remove: (row) => {
            const block = blockOf(row);
            const text = block.length > 1
                ? `„${labelOf(row)}“ mit ${block.length - 1} Untereinträgen entfernen?`
                : `„${labelOf(row)}“ entfernen?`;

            if (!window.confirm(text)) {
                return null;
            }

            block.forEach((node) => node.remove());

            return `„${labelOf(row)}“ entfernt.`;
        },
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-menu-action]');

        if (!button || !list.contains(button)) {
            return;
        }

        const row = button.closest(MENU_ROW);
        const action = button.dataset.menuAction;
        const message = actions[action](row);

        // null: abgebrochen (Bestätigung verneint), keine Meldung.
        if (message === null) {
            return;
        }

        refresh();

        if (message) {
            announce(message);
            // Fokus bleibt bei der Aktion, auch wenn die Zeile verschoben wurde.
            row.querySelector(`[data-menu-action="${action}"]`)?.focus();
        } else {
            announce('Nicht möglich: Der Eintrag steht schon an dieser Stelle oder kann nicht so verschoben werden.');
        }
    });

    list.addEventListener('change', (event) => {
        if (event.target.matches('[data-menu-target]')) {
            refresh();
        }
    });

    // Ziehen: nur über den Griff. Ein oberster Eintrag wird mit seinen Untereinträgen gezogen.
    let dragged = null;
    let dropRow = null;
    let dropBefore = true;

    const clearDrag = () => {
        list.querySelectorAll('.is-dragging, .is-drop-before, .is-drop-after').forEach((el) => {
            el.classList.remove('is-dragging', 'is-drop-before', 'is-drop-after');
        });
        dragged = null;
        dropRow = null;
    };

    list.addEventListener('dragstart', (event) => {
        const handle = event.target.closest('[data-menu-handle]');

        if (!handle) {
            event.preventDefault();

            return;
        }

        dragged = blockOf(handle.closest(MENU_ROW));
        dragged.forEach((row) => row.classList.add('is-dragging'));
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', '');
    });

    list.addEventListener('dragover', (event) => {
        if (!dragged) {
            return;
        }

        event.preventDefault();

        const target = event.target instanceof Element ? event.target.closest(MENU_ROW) : null;
        const candidate = target ?? rows().filter((row) => !dragged.includes(row)).at(-1);

        list.querySelectorAll('.is-drop-before, .is-drop-after').forEach((el) => {
            el.classList.remove('is-drop-before', 'is-drop-after');
        });

        if (!candidate || dragged.includes(candidate)) {
            dropRow = null;

            return;
        }

        const rect = candidate.getBoundingClientRect();
        dropBefore = !target || event.clientY < rect.top + rect.height / 2;
        dropRow = candidate;
        candidate.classList.add(dropBefore ? 'is-drop-before' : 'is-drop-after');
    });

    list.addEventListener('drop', (event) => {
        if (!dragged || !dropRow) {
            clearDrag();

            return;
        }

        event.preventDefault();

        const block = dragged;
        const ref = dropRow;
        const topLevel = depthOf(block[0]) === 0;

        if (topLevel) {
            // Ein oberster Eintrag landet nie zwischen den Untereinträgen eines anderen Eintrags.
            const anchor = depthOf(ref) === 1 ? parentOf(ref) : ref;

            if (dropBefore) {
                anchor.before(...block);
            } else {
                blockEnd(anchor).after(...block);
            }
        } else if (dropBefore) {
            ref.before(...block);

            // Vor einen obersten Eintrag gezogen: oberste Ebene.
            if (depthOf(ref) === 0) {
                block[0].dataset.depth = '0';
            }
        } else {
            (depthOf(ref) === 0 ? blockEnd(ref) : ref).after(...block);
        }

        clearDrag();
        refresh();
        announce(`„${labelOf(block[0])}“ verschoben.`);
    });

    list.addEventListener('dragend', clearDrag);

    form.addEventListener('click', (event) => {
        if (!event.target.closest('[data-menu-add]') || !template) {
            return;
        }

        const fragment = template.content.cloneNode(true);
        const row = fragment.querySelector(MENU_ROW);

        list.append(fragment);
        refresh();
        row.querySelector('[data-menu-label]').focus();
        announce('Neuer Eintrag am Ende. Bitte Bezeichnung und Ziel ausfüllen.');
    });

    form.addEventListener('submit', () => {
        refresh();

        itemsInput.value = JSON.stringify(rows().map((row) => ({
            id: row.dataset.id ? Number(row.dataset.id) : null,
            depth: depthOf(row),
            label: row.querySelector('[data-menu-label]').value,
            target: targetOf(row),
            url: row.querySelector('[data-menu-url]').value,
            active: row.querySelector('[data-menu-active]').checked,
        })));
    });

    refresh();
}

function init() {
    document.querySelectorAll('[data-menu-editor]').forEach(initMenuEditor);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}

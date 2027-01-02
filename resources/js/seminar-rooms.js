/*
 * Raumauswahl für Seminartermine (Räumlichkeiten-Datenbank). Ein Feld [data-room-search] innerhalb von [data-room-picker] sucht ab zwei
 * Zeichen über data-room-url (JSON: id, label). Ein Treffer setzt das versteckte Feld [data-room-id] und zeigt die Auswahl an.
 * Die Trefferliste ist eine Liste aus Schaltflächen, sie ist mit der Tab-Taste erreichbar. Ohne JavaScript bleibt das Feld leer.
 */

const addOption = (list, label, onPick) => {
    const item = document.createElement('li');
    const button = document.createElement('button');

    button.type = 'button';
    button.className = 'vdbs-room-picker__option';
    button.textContent = label;
    button.addEventListener('click', onPick);
    item.append(button);
    list.append(item);
};

document.querySelectorAll('[data-room-picker]').forEach((picker) => {
    const search = picker.querySelector('[data-room-search]');
    const hidden = picker.querySelector('[data-room-id]');
    const selected = picker.querySelector('[data-room-selected]');
    const list = picker.querySelector('[data-room-results]');
    const url = picker.dataset.roomUrl;

    if (!search || !hidden || !list || !url) {
        return;
    }

    let timer = null;
    let latest = 0;

    const choose = (id, label) => {
        hidden.value = id;
        selected.textContent = id ? `Gewählt: ${label}` : 'Kein Raum gewählt.';
        list.replaceChildren();
        list.hidden = true;
        search.value = '';
    };

    const render = (rooms) => {
        list.replaceChildren();
        addOption(list, 'Ohne Raum (freie Ortsangabe verwenden)', () => choose('', ''));
        rooms.forEach((room) => addOption(list, room.label, () => choose(room.id, room.label)));
        list.hidden = false;
    };

    search.addEventListener('input', () => {
        clearTimeout(timer);

        const query = search.value.trim();

        if (query.length < 2) {
            list.replaceChildren();
            list.hidden = true;

            return;
        }

        timer = setTimeout(async () => {
            const request = ++latest;

            try {
                const response = await fetch(`${url}?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

                if (!response.ok) {
                    throw new Error(String(response.status));
                }

                const rooms = await response.json();

                if (request !== latest) {
                    return;
                }

                if (rooms.length === 0) {
                    list.replaceChildren();
                    list.hidden = true;
                    selected.textContent = 'Keine Räume gefunden. Leg den Raum unter Räume an oder nutze die freie Ortsangabe.';

                    return;
                }

                render(rooms);
            } catch {
                selected.textContent = 'Die Raumsuche ist gerade nicht erreichbar.';
            }
        }, 250);
    });
});

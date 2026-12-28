/*
 * Bedienung in den Feedbackformularen:
 *  - Schieberegler (Skala): Ohne Bewegung bleibt die Frage leer. Erst ein Zug schreibt den Wert in das versteckte Feld.
 *  - Dropdown mit Suche (Einfachauswahl): Das Suchfeld filtert die Antworten, die Auswahl bleibt erhalten.
 */

document.querySelectorAll('[data-vdbs-slider]').forEach((range) => {
    const target = document.getElementById(range.dataset.vdbsSlider);
    const output = document.querySelector(`[data-vdbs-slider-output="${range.dataset.vdbsSlider}"]`);

    if (!target) {
        return;
    }

    const update = () => {
        target.value = range.value;

        if (output) {
            output.textContent = `Gewählt: ${range.value} von ${range.max}`;
        }
    };

    range.addEventListener('input', update);
    range.addEventListener('change', update);
});

document.querySelectorAll('[data-vdbs-option-filter]').forEach((filter) => {
    const select = document.getElementById(filter.dataset.vdbsOptionFilter);

    if (!select) {
        return;
    }

    const all = [...select.options].map((option) => ({ value: option.value, text: option.text }));

    filter.addEventListener('input', () => {
        const query = filter.value.trim().toLowerCase();
        const current = select.value;

        select.replaceChildren();

        all.forEach((option) => {
            if (option.value === '' || option.text.toLowerCase().includes(query)) {
                select.add(new Option(option.text, option.value, false, option.value === current));
            }
        });
    });
});

/*
 * Typabhängige Einstellungen: Nur die Angaben des gewählten Fragetyps bleiben sichtbar.
 * Abschnitte mit data-vdbs-types="single multi" erscheinen z. B. nur bei Auswahl.
 */
document.querySelectorAll('[data-vdbs-type-select]').forEach((select) => {
    const form = select.form;

    if (!form) {
        return;
    }

    const apply = () => {
        form.querySelectorAll('[data-vdbs-types]').forEach((element) => {
            const show = element.dataset.vdbsTypes.split(' ').includes(select.value);
            element.hidden = !show;
            element.style.display = show ? '' : 'none';
        });
    };

    select.addEventListener('change', apply);
    apply();
});

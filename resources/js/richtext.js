/*
 * Formatierter Text mit TinyMCE (Community-Ausgabe, selbst gehostet unter /vendor/tinymce, kein Cloud-Dienst).
 * Jedes <textarea data-vdbs-richtext="<Basisadresse>"> wird zum Editor. Das Skript lädt TinyMCE erst, wenn die Seite so ein Feld hat. Fehlt TinyMCE
 * (z. B. Dateien noch nicht kopiert), bleibt das Feld ein normales Textfeld. Die Bereinigung des HTML passiert immer serverseitig.
 */

const fields = Array.from(document.querySelectorAll('textarea[data-vdbs-richtext]'));

const isDark = () => {
    const theme = document.documentElement.dataset.theme;

    return theme === 'dark' || (theme !== 'light' && window.matchMedia('(prefers-color-scheme: dark)').matches);
};

const loadScript = (src) => new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = src;
    script.onload = resolve;
    script.onerror = reject;
    document.head.appendChild(script);
});

const init = async () => {
    const base = fields[0].dataset.vdbsRichtext.replace(/\/$/, '');

    try {
        await loadScript(`${base}/tinymce.min.js`);
    } catch {
        return; // ohne TinyMCE bleibt es ein einfaches Textfeld
    }

    if (!window.tinymce) {
        return;
    }

    const dark = isDark();
    const hasGerman = await fetch(`${base}/langs/de.js`, { method: 'HEAD' }).then((response) => response.ok).catch(() => false);
    // Echtes Stylesheet der Seite (siehe x-vdbs.forms.textarea) für eine originalgetreue Vorschau der
    // VDBS-Komponenten (Wissensbox, Reflexionsbox, Statement-Karte, Markierungsfläche) im Editor; fehlt es
    // (kein Vite-Build), bleibt es bei TinyMCEs eigener, einfacher Vorschau-Formatierung.
    const siteCss = fields[0].dataset.vdbsRichtextCss;

    window.tinymce.init({
        selector: 'textarea[data-vdbs-richtext]',
        license_key: 'gpl',
        base_url: base,
        suffix: '.min',
        language: hasGerman ? 'de' : undefined,
        language_url: hasGerman ? `${base}/langs/de.js` : undefined,
        skin: dark ? 'oxide-dark' : 'oxide',
        content_css: siteCss ? [dark ? 'dark' : 'default', siteCss] : (dark ? 'dark' : 'default'),
        menubar: false,
        branding: false,
        promotion: false,
        statusbar: false,
        resize: true,
        min_height: 240,
        plugins: 'lists link autolink',
        toolbar: 'blocks | bold italic underline | bullist numlist blockquote | vdbsKnowledgeBox vdbsReflectionBox vdbsStatementCard vdbsHighlightMint vdbsHighlightLila | link | removeformat | undo redo',
        block_formats: 'Absatz=p; Überschrift 2=h2; Überschrift 3=h3; Überschrift 4=h4',
        // Nur, was auch der Server zulässt (App\Support\Html\RichText) - div/span nur mit den class-Werten
        // der VDBS-Komponenten, die unten über eigene Knöpfe eingefügt werden.
        valid_elements: 'p[class],br,strong/b,em/i,u,ul,ol,li,h2,h3[class],h4,blockquote,hr,a[href],div[class],span[class]',
        extended_valid_elements: 'a[href|rel]',
        // Inline-Format der Markierungsfläche (Knöpfe unten); Block-Komponenten (Wissensbox, Reflexionsbox,
        // Statement-Karte) werden stattdessen als fertiger Baustein eingefügt, siehe setup().
        formats: {
            'vdbs-highlight-mint': { inline: 'span', classes: ['vdbs-highlight'] },
            'vdbs-highlight-lila': { inline: 'span', classes: ['vdbs-highlight', 'vdbs-highlight--lila'] },
        },
        link_default_protocol: 'https',
        link_title: false,
        target_list: false,
        relative_urls: false,
        remove_script_host: false,
        convert_urls: false,
        paste_data_images: false,
        browser_spellcheck: true,
        setup: (editor) => {
            // VDBS-Komponenten (Corporate-Design-Vorgabe 2026-12-20): als fertiger Baustein mit
            // Platzhaltertext eingefügt, danach direkt im Editor bearbeitbar. Die Markup-Struktur muss
            // exakt zu den Blade-Komponenten passen (resources/views/components/vdbs/content, cards/card)
            // und zur Positivliste in App\Support\Html\RichText (ALLOWED_CLASSES).
            const insertBlock = (html) => editor.insertContent(html);

            editor.ui.registry.addButton('vdbsKnowledgeBox', {
                text: 'Wissensbox',
                tooltip: 'Wissensbox einfügen (Hintergrundwissen, Fakten)',
                onAction: () => insertBlock('<div class="vdbs-knowledge-box"><p class="vdbs-knowledge-box__heading">Wussten Sie schon?</p><div class="vdbs-knowledge-box__body"><p>Text einfügen.</p></div></div><p></p>'),
            });

            editor.ui.registry.addButton('vdbsReflectionBox', {
                text: 'Reflexionsbox',
                tooltip: 'Reflexionsbox einfügen (Reflexions- oder Diskussionsfrage)',
                onAction: () => insertBlock('<div class="vdbs-reflection-box"><p class="vdbs-reflection-box__heading">Frage zum Nachdenken</p><div class="vdbs-reflection-box__body"><p>Text einfügen.</p></div></div><p></p>'),
            });

            editor.ui.registry.addButton('vdbsStatementCard', {
                text: 'Statement',
                tooltip: 'Statement-Karte einfügen (hervorgehobene Aussage)',
                onAction: () => insertBlock('<div class="vdbs-card vdbs-card--statement"><h3 class="vdbs-card__title">Aussage</h3><div class="vdbs-card__body"><p>Text einfügen.</p></div></div><p></p>'),
            });

            editor.ui.registry.addToggleButton('vdbsHighlightMint', {
                text: 'Hervorh. Mint',
                tooltip: 'Auswahl als Markierungsfläche (Mint) hervorheben',
                onAction: () => editor.execCommand('mceToggleFormat', false, 'vdbs-highlight-mint'),
                onSetup: (api) => editor.formatter.formatChanged('vdbs-highlight-mint', (state) => api.setActive(state)).unbind,
            });

            editor.ui.registry.addToggleButton('vdbsHighlightLila', {
                text: 'Hervorh. Lila',
                tooltip: 'Auswahl als Markierungsfläche (Lila) hervorheben',
                onAction: () => editor.execCommand('mceToggleFormat', false, 'vdbs-highlight-lila'),
                onSetup: (api) => editor.formatter.formatChanged('vdbs-highlight-lila', (state) => api.setActive(state)).unbind,
            });

            editor.on('init', () => {
                const textarea = editor.getElement();
                const label = document.querySelector(`label[for="${textarea.id}"]`);

                if (label) {
                    editor.getBody().setAttribute('aria-label', label.textContent.replace(/\s+/g, ' ').trim());
                    label.addEventListener('click', (event) => {
                        event.preventDefault();
                        editor.focus();
                    });
                }
            });

            editor.on('change input', () => editor.save());
        },
    });
};

if (fields.length > 0) {
    init();
}

<p>Paket <strong>Feedback</strong> · <code>&lt;x-vdbs.feedback.error-page&gt;</code></p>

<p>Markenelement für ganzseitige Fehlerzustände (403, 404, 419, 429, 500, 503): Eyebrow mit der Nummer,
Titel in NeulandFont, Erklärung, optionaler Stütztext, Aktionen und eine große, dekorative Statusnummer
im Hintergrund. Die Akzentfarbe (<code>variant</code>) richtet sich nach der Schwere.</p>

<div class="vdbs-library-demo">
    <x-vdbs.feedback.error-page
        variant="danger"
        code="404"
        title="Seite nicht gefunden"
        description="Die aufgerufene Seite existiert nicht oder wurde verschoben."
        support="Prüfen Sie die Adresse oder nutzen Sie die Suche."
        primary-label="Zur Startseite"
        primary-url="#"
        secondary-label="Hilfe kontaktieren"
        secondary-url="#"
    />
</div>

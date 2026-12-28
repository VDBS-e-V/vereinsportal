<p>Paket <strong>Navigation</strong> · <code>&lt;x-vdbs.navigation.portal-header /&gt;</code></p>

<p>Der zweizeilige Kopfbereich des Portals - Sie sehen ihn gerade live oben auf dieser Seite. Zeile 1
(lila): die Bereiche des angemeldeten Nutzers (<code>App\Support\PortalNavigation</code>) und externe
Systeme. Zeile 2: Name des aktuellen Bereichs und dessen Seiten, rechts das Nutzermenü. Der Bereich
wechselt nur durch Klick in Zeile 1.</p>

<p>Ab 1536px zweizeilig nebeneinander (bewusst erst ab sehr breiten Bildschirmen, damit Bereiche mit
vielen/langen Linktexten nicht in horizontales Scrollen laufen); was nicht in eine Zeile passt oder über
acht Einträge hinausgeht, wandert hinter einen Knopf mit drei Punkten (Überlaufmenü, JavaScript).
Darunter (Handy, Tablet und mittlere Bildschirme) klappen Bereiche, Systeme und Aktionen hinter dem
Bars-Knopf "Menü" zusammen.</p>

<p>Ohne Anmeldung (und auf Fehlerseiten, <code>safe="true"</code>) zeigt Zeile 2 die öffentlichen Seiten
des Bereichs Start (Über das Portal, Zugang zum Portal, FAQ, Kontakt) statt der Seiten eines angemeldeten
Bereichs. <code>safe</code> liest dabei weder Sitzung noch Datenbank.</p>

<p>Eingebunden einmal zentral in <code>resources/views/components/layouts/app.blade.php</code> - nicht
in einzelnen Seiten aufrufen.</p>

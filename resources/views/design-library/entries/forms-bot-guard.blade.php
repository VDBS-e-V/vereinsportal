<p>Paket <strong>Formulare</strong> · <code>&lt;x-vdbs.forms.bot-guard&gt;</code></p>

<p>Schutz vor automatisierten Eingaben. Gehört in jedes öffentliche Formular, dessen Route die Middleware
<code>bot.guard</code> trägt: gibt ein signiertes Token, ein unsichtbares Köderfeld und das Feld für die
Rechenaufgabe aus, die <code>resources/js/bot-guard.js</code> im Hintergrund löst. Ohne JavaScript lässt
sich das Formular nicht absenden; der Hinweis dazu steht im <code>&lt;noscript&gt;</code>. Bei
<code>portal.bot_guard.enabled = false</code> entfällt alles - deshalb zeigt diese Seite keine
Live-Vorschau, sondern nur die Einbindung:</p>

<pre><code>&lt;form method="post"&gt;
    @csrf
    &lt;x-vdbs.forms.bot-guard /&gt;
    {{-- weitere Felder --}}
&lt;/form&gt;</code></pre>

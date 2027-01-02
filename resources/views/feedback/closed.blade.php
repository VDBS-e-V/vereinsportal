@php
    $messages = [
        'unknown' => ['Dieser Link gilt nicht', 'Bitte prüfen Sie den Link oder frag die Person, die ihn dir gegeben hat.'],
        'closed' => ['Die Rückmeldung ist beendet', 'Dieser Link nimmt keine Antworten mehr an. Vielen Dank für dein Interesse.'],
        'pending' => ['Die Rückmeldung ist noch nicht offen', 'Bitte versuch es nach dem Seminar noch einmal mit diesem Link.'],
        'expired' => ['Die Rückmeldung ist abgelaufen', 'Die Frist für diesen Link ist vorbei. Vielen Dank für dein Interesse.'],
        'full' => ['Es sind schon genug Rückmeldungen eingegangen', 'Dieser Link nimmt keine weiteren Antworten an. Vielen Dank!'],
    ];
    [$title, $text] = $messages[$reason] ?? $messages['unknown'];
@endphp
<x-layouts.app :title="$title" width="narrow">
    <x-vdbs.layout.page-header :title="$title" :lead="$text" />
    <p>Wenn du meinst, dass hier etwas nicht stimmt, sprich die Person an, die dir das Seminar oder den Link gegeben hat.</p>
</x-layouts.app>

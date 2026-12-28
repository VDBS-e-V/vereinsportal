<?php

namespace App\Modules\Feedback\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Feedback\Models\FeedbackForm;
use App\Modules\Feedback\Services\FeedbackForms;
use App\Modules\Feedback\Services\FeedbackTransfer;
use App\Modules\Feedback\Support\FeedbackDefaults;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Feedbackformulare bearbeiten (Berechtigung feedback.manage): Fragen, Reihenfolge, Texte; jede Änderung ist eine neue Fassung. */
class FeedbackFormController extends Controller
{
    public function __construct(private readonly FeedbackForms $forms) {}

    public function index(): View
    {
        return view('feedback.forms-index', ['forms' => $this->forms->all(), 'audiences' => FeedbackForm::AUDIENCES]);
    }

    /** Übersicht aller Fragen dieses Formulars in einer Tabelle, mit Link zur Bearbeitung jeder Frage. */
    public function questions(FeedbackForm $form): View
    {
        $rows = collect($form->questions)->values()->map(fn (array $question, int $index): array => [
            'question' => $question,
            'position' => $index + 1,
        ]);

        return view('feedback.questions-index', ['form' => $form, 'rows' => $rows, 'types' => FeedbackDefaults::TYPES, 'offered' => FeedbackDefaults::OFFERED, 'displays' => FeedbackDefaults::DISPLAYS, 'steps' => FeedbackDefaults::SCALE_STEPS]);
    }

    public function editQuestion(FeedbackForm $form, string $question): View
    {
        $found = collect($form->questions)->firstWhere('id', $question);
        abort_if($found === null, 404);

        $position = collect($form->questions)->search(fn (array $item): bool => $item['id'] === $question) + 1;

        return view('feedback.question-edit', [
            'form' => $form,
            'question' => $found,
            'position' => $position,
            'types' => FeedbackDefaults::TYPES,
            'offered' => FeedbackDefaults::OFFERED,
            'displays' => FeedbackDefaults::DISPLAYS,
            'steps' => FeedbackDefaults::SCALE_STEPS,
            'emojis' => FeedbackDefaults::EMOJIS,
            'scaleLabels' => implode("
", $found['labels'] ?? []),
            'groupNames' => collect($form->questions)->pluck('group')->filter()->unique()->values()->all(),
        ]);
    }

    public function updateQuestion(Request $request, FeedbackForm $form, string $question): RedirectResponse
    {
        $row = $request->validate([
            'text' => ['required', 'string', 'max:300'],
            'hint' => ['nullable', 'string', 'max:300'],
            'position' => ['required', 'integer', 'min:1', 'max:99'],
            'type' => ['nullable', 'string', 'max:20'],
            'group' => ['nullable', 'string', 'max:100'],
            'required' => ['nullable', 'boolean'],
            'remove' => ['nullable', 'boolean'],
            'options' => ['nullable'],
            'options.*' => ['nullable', 'string', 'max:100'],
            'display' => ['nullable', 'string', 'max:20'],
            'steps' => ['nullable', 'integer'],
            'labels' => ['nullable', 'string', 'max:1000'],
            'preselect' => ['nullable', 'boolean'],
        ], ['text.required' => 'Bitte geben Sie den Fragetext ein.']);

        try {
            $this->forms->saveQuestion($form, $question, $row, $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['question' => $exception->getMessage()]);
        }

        if (! empty($row['remove'])) {
            return redirect()->route('feedback-forms.questions', $form)->with('status', 'Die Frage wurde entfernt. Das Formular gilt als neue Fassung.');
        }

        return redirect()->route('feedback-forms.questions.edit', [$form, $question])->with('status', 'Die Frage wurde gespeichert. Sie gilt als neue Fassung für Links, die ab jetzt angelegt werden.');
    }

    /** Datei für den Import einer Variante auswählen. */
    public function importForm(): View
    {
        return view('feedback.import', ['audiences' => FeedbackForm::AUDIENCES]);
    }

    public function storeImport(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:512', 'mimes:json,txt'],
            'audience' => ['nullable', 'string', Rule::in(array_keys(FeedbackForm::AUDIENCES))],
        ], ['file.required' => 'Bitte wählen Sie eine Datei aus.', 'file.mimes' => 'Erlaubt ist eine JSON-Datei aus dem Portal.', 'audience.in' => 'Bitte wählen Sie eine Gruppe aus der Liste.']);

        $json = (string) file_get_contents($request->file('file')->getRealPath());
        $audience = $data['audience'] ?? null;
        $isBundle = str_contains($json, FeedbackTransfer::BUNDLE_FORMAT);

        try {
            if ($isBundle) {
                $forms = $this->forms->importBundle($json, $request->user(), $audience);

                return redirect()->route('feedback-forms.index')->with('status', count($forms).' Varianten wurden importiert.');
            }

            $form = $this->forms->importVariant($json, $request->user(), $audience);
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['file' => $exception->getMessage()]);
        }

        return redirect()->route('feedback-forms.questions', $form)->with('status', 'Die Variante „'.$form->title.'“ wurde importiert.');
    }

    /** Beispieldatei zum Herunterladen (nur die freigegebenen Beispiele). */
    public function example(string $name): BinaryFileResponse
    {
        $files = [
            'variante' => ['variante-beispiel.json', 'beispiel-variante.json'],
            'gruppenpaket' => ['gruppenpaket-beispiel.json', 'beispiel-gruppenpaket.json'],
        ];

        abort_unless(isset($files[$name]), 404);

        return response()->download(resource_path('feedback-beispiele/'.$files[$name][0]), $files[$name][1], ['Content-Type' => 'application/json']);
    }

    /** Alle Varianten einer Gruppe als ein Paket herunterladen. */
    public function exportGroup(string $audience): JsonResponse
    {
        abort_unless(array_key_exists($audience, FeedbackForm::AUDIENCES), 404);

        $forms = FeedbackForm::query()->where('audience', $audience)->orderBy('id')->get();
        $name = 'feedback-gruppe-'.$audience.'.json';

        return response()->json((new FeedbackTransfer)->exportBundle($audience, $forms), 200, [
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /** Neue Variante derselben Gruppe anlegen (Kopie der Fragen dieses Formulars). */
    public function createVariant(Request $request, FeedbackForm $form): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200']], ['title.required' => 'Bitte geben Sie der Variante einen Namen.']);

        try {
            $variant = $this->forms->createVariant($form, $data['title'], $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['title' => $exception->getMessage()]);
        }

        return redirect()->route('feedback-forms.questions', $variant)->with('status', 'Die Variante „'.$variant->title.'“ wurde angelegt.');
    }

    /** Variante ein- oder ausschalten. */
    public function toggleActive(Request $request, FeedbackForm $form): RedirectResponse
    {
        try {
            $this->forms->setActive($form, ! $form->active, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['active' => $exception->getMessage()]);
        }

        return redirect()->route('feedback-forms.index')->with('status', $form->active ? 'Die Variante ist aktiv und steht zur Auswahl.' : 'Die Variante ist ausgeschaltet und steht nicht mehr zur Auswahl.');
    }

    /** Exportdatei (JSON) der Variante zum Herunterladen. */
    public function export(FeedbackForm $form): JsonResponse
    {
        $name = 'fragebogen-'.$form->audience.'-'.Str::slug($form->title).'.json';

        return response()->json((new FeedbackTransfer)->export($form), 200, [
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    public function preview(FeedbackForm $form): View
    {
        return view('feedback.form', ['link' => null, 'form' => $form, 'token' => null, 'questions' => $form->questions, 'preview' => true]);
    }

    public function update(Request $request, FeedbackForm $form): RedirectResponse
    {
        try {
            $this->forms->save($form, $request->all(), $request->user());
        } catch (DomainException $exception) {
            return back()->withInput()->withErrors(['form' => $exception->getMessage()]);
        }

        return redirect()->route('feedback-forms.questions', $form)->with('status', 'Das Formular wurde gespeichert. Es gilt als neue Fassung für Links, die ab jetzt angelegt werden.');
    }

    public function reset(Request $request, FeedbackForm $form): RedirectResponse
    {
        try {
            $this->forms->reset($form, $request->user());
        } catch (DomainException $exception) {
            return back()->withErrors(['form' => $exception->getMessage()]);
        }

        return redirect()->route('feedback-forms.questions', $form)->with('status', 'Das Formular wurde auf den Standard zurückgesetzt.');
    }
}

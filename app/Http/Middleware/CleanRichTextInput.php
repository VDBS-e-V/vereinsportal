<?php

namespace App\Http\Middleware;

use App\Support\Html\RichText;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Editor-HTML (TinyMCE) aus allen Textfeldern wird beim Eingang bereinigt, bevor die Validierung läuft.
 * Reiner Text bleibt unverändert; nur Werte, die wie Editor-HTML beginnen, werden über die Positivliste geführt.
 */
class CleanRichTextInput
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->request->replace($this->clean($request->request->all()));

        return $next($request);
    }

    /** @param  array<mixed>  $values  @return array<mixed> */
    private function clean(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_array($value)) {
                $values[$key] = $this->clean($value);
            } elseif (is_string($value) && RichText::looksLikeHtml($value)) {
                $values[$key] = RichText::clean($value);
            }
        }

        return $values;
    }
}

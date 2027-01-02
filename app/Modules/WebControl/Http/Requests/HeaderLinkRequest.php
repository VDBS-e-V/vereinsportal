<?php

namespace App\Modules\WebControl\Http\Requests;

class HeaderLinkRequest extends LinkRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->linkRules();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return $this->linkMessages();
    }
}

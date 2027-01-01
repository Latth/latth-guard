<?php

namespace App\Http\Requests\Concerns;

trait CleansDomain
{
    private const DOMAIN_RULE = 'regex:/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)*[a-z0-9]([a-z0-9-]*[a-z0-9])?$/';

    /** "https://Site.com/sayfa" yapıştırılsa da yalnızca alan adı kalır; boşsa null. */
    private function cleanDomain(string $field): void
    {
        $domain = strtolower(trim((string) $this->input($field)));

        $this->merge([$field => preg_replace('#^https?://|[/:?].*$#', '', $domain) ?: null]);
    }
}

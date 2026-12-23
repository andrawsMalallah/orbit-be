<?php

namespace App\Services;

class FrontendUrlService
{
    /**
     * The live site's address without a trailing slash. FRONTEND_URL may list
     * several addresses for CORS; the first is the one visitors are sent to.
     */
    public function primary(): string
    {
        return rtrim(trim(explode(',', (string) config('app.frontend_url'))[0]), '/');
    }
}

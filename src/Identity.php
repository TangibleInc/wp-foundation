<?php

declare(strict_types=1);

namespace Tangible\Foundation;

\defined('ABSPATH') || exit;

/**
 * How a plugin identifies itself to tangible.one. A plugin has exactly one.
 *
 * Whichever package owns the credential implements this, and Connect accepts
 * it, so neither package requires the other. A free plugin's identity is the
 * site's shared connection, from Connect. A paid plugin's is its license, from
 * Licensing.
 *
 * It stays at one method: a site can run a newer copy of this package beside
 * an older implementation, and a method added here would break that one.
 */
interface Identity {
    /**
     * What proves who the plugin is, as it stands right now, or null when
     * there is nothing yet. Ask each time and don't keep it: someone can
     * connect the site or enter a license key during a request.
     *
     * It is a secret: never log it, print it or put it in a URL.
     */
    public function credential(): ?string;
}

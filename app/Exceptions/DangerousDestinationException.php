<?php

namespace App\Exceptions;

/** Google lists the destination as dangerous. */
class DangerousDestinationException extends \InvalidArgumentException
{
    /** Pages that explain each kind of threat. Google requires a link to the one that applies. */
    private const LEARN_MORE = [
        'SOCIAL_ENGINEERING' => 'https://www.antiphishing.org',
        'MALWARE'            => 'https://developers.google.com/search/docs/advanced/security/malware',
        'UNWANTED_SOFTWARE'  => 'https://www.google.com/about/company/unwanted-software-policy.html',
    ];

    public readonly string $learnMoreUrl;

    public function __construct(string $threatType)
    {
        // Google's terms: the wording must say "may", because its lists can be wrong.
        parent::__construct('This destination may be unsafe, so it cannot be used for a short link.');

        $this->learnMoreUrl = self::LEARN_MORE[$threatType] ?? self::LEARN_MORE['MALWARE'];
    }
}

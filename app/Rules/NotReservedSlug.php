<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Route;

/**
 * Rejects slugs that a page of the site already uses, such as "pricing" or "login".
 * The page would win over the short link, so the link could never be opened.
 */
class NotReservedSlug implements ValidationRule
{
    /** Folders in public/ that the web server answers itself. */
    private const PUBLIC_FOLDERS = ['build', 'storage'];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $reserved = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => explode('/', $route->uri())[0])
            ->merge(self::PUBLIC_FOLDERS);

        if ($reserved->contains($value)) {
            $fail('This custom slug is reserved. Please choose another.');
        }
    }
}

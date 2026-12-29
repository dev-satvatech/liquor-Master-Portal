<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Rows per page of a portal list. The choice is kept for the rest of the
 * session and shared by every list that offers it.
 */
class PerPage
{
    public const OPTIONS = [10, 25, 50, 100];

    public const DEFAULT = 25;

    public const MAX = 500;

    private const SESSION_KEY = 'portal.per_page';

    /**
     * Anything that is not a number is ignored, and a number out of range becomes the nearest allowed one.
     */
    public static function from(Request $request): int
    {
        $choice = $request->query('per_page');

        if ($choice === 'custom') {
            $choice = $request->query('per_page_custom');
        }

        $number = filter_var($choice, FILTER_VALIDATE_INT);

        if ($number !== false) {
            $request->session()->put(self::SESSION_KEY, max(1, min(self::MAX, $number)));
        }

        return $request->session()->get(self::SESSION_KEY, self::DEFAULT);
    }
}

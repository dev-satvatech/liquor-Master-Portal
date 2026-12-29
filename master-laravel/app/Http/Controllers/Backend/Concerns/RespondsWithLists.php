<?php

namespace App\Http\Controllers\Backend\Concerns;

use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Answers of a list with live search, see public/js/live-list.js.
 */
trait RespondsWithLists
{
    /** Suggestions shown under the search field. */
    private const SUGGESTIONS = 8;

    /**
     * The whole page, or only the rows and page buttons when the script asks for them.
     * Both have the same address, so the browser must not keep the rows for the back button.
     *
     * @param  string  $results  view with only the rows and page buttons
     * @param  array<string, mixed>  $data
     * @param  (Closure(): array<string, mixed>)|null  $choices  what only the filters need
     */
    private function listResponse(Request $request, string $page, string $results, array $data, ?Closure $choices = null): View|JsonResponse
    {
        if ($request->expectsJson()) {
            return $this->notStored(['html' => view($results, $data)->render()]);
        }

        return view($page, [...$data, ...($choices ? $choices() : [])]);
    }

    /**
     * The first matches. Names that start with the search text come first, then names that contain it,
     * then records found by another field.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $matches  the list with its search and filters
     * @param  Closure(TModel): ?string  $detail  text shown after the name
     */
    private function suggestionsResponse(Builder $matches, string $column, string $search, Closure $detail): JsonResponse
    {
        $name = $matches->getGrammar()->wrap($column);

        return $this->notStored(['suggestions' => $search === '' ? [] : $matches
            ->orderByRaw("case when {$name} like ? then 0 when {$name} like ? then 1 else 2 end", ["{$search}%", "%{$search}%"])
            ->orderBy($column)
            ->orderBy($matches->getModel()->getKeyName())
            ->limit(self::SUGGESTIONS)
            ->get()
            ->map(fn (Model $record): array => ['text' => $record->getAttribute($column), 'detail' => $detail($record)])
            ->all(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function notStored(array $data): JsonResponse
    {
        return response()->json($data)->withHeaders(['Cache-Control' => 'no-store, private', 'Vary' => 'Accept, X-Requested-With']);
    }
}

<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Services\Catalog\PortalSearch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request, PortalSearch $search): View
    {
        $text = mb_substr($request->string('q')->trim()->toString(), 0, 255);

        return view('backend.search.index', [
            'search' => $text,
            'items' => $text === '' ? collect() : $search->items($text),
            'families' => $text === '' ? collect() : $search->families($text),
            'brands' => $text === '' ? collect() : $search->brands($text),
        ]);
    }
}

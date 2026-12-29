<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View as ViewFactory;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/**
 * Local-only pages for reviewing the portal design with sample data.
 */
class PreviewController extends Controller
{
    public function components(Request $request): View
    {
        $this->usePreviewUser();

        // Components read the shared error bag, as they do after a failed form submission.
        ViewFactory::share('errors', (new ViewErrorBag)->put('default', new MessageBag([
            'demo_slug' => 'This is how a validation message looks.',
        ])));

        $perPage = 5;
        $rows = Collection::times(23, fn (int $number): array => [
            'name' => "Demo record {$number}",
            'slug' => "demo-record-{$number}",
            'active' => $number % 4 !== 0,
        ]);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('backend.preview.components', [
            'rows' => new LengthAwarePaginator(
                $rows->forPage($page, $perPage),
                $rows->count(),
                $perPage,
                $page,
                ['path' => $request->url(), 'query' => $request->query()],
            ),
        ]);
    }

    public function dashboard(): View
    {
        $this->usePreviewUser();

        return view('backend.dashboard', [
            'numbers' => [
                ['label' => 'Sample families', 'value' => 1234, 'note' => '1,200 published, 34 draft', 'url' => null],
                ['label' => 'Sample websites', 'value' => 5, 'note' => 'Of 6 in total', 'url' => null],
            ],
            'attention' => [
                ['count' => 12, 'tone' => 'warning', 'title' => 'Sample entry', 'note' => 'Sample data, not from the database', 'url' => '#'],
            ],
            'requests' => new EloquentCollection,
        ]);
    }

    /**
     * Show an unsaved user in the side menu for this request only. Nobody is signed in.
     */
    private function usePreviewUser(): void
    {
        Auth::setUser(new User(['name' => 'Preview User', 'email' => 'preview@example.com']));
    }
}

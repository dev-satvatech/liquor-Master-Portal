<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use App\Models\ApiKey;
use App\Services\ApiKeyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;

class ApiKeyController extends Controller
{
    public function __construct(private ApiKeyService $keys) {}

    public function store(ApiClient $client): RedirectResponse
    {
        $key = $this->keys->create($client);
        $redirect = redirect()->route('portal.api-clients.edit', $client);

        if ($key === null) {
            return $redirect->with('error', 'No key was created. This website already has '.ApiKeyService::MAX_WORKING_KEYS.' working keys, so cancel one first.');
        }

        // Sessions are stored in the database, so the key is encrypted for the one request it is kept.
        return $redirect->with('new_api_key', Crypt::encryptString($key));
    }

    public function destroy(ApiClient $client, ApiKey $key): RedirectResponse
    {
        $this->keys->cancel($key);

        return redirect()->route('portal.api-clients.edit', $client)->with('status', "The key {$key->key_start}… was cancelled.");
    }
}

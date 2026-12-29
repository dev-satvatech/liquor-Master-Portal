<?php

namespace App\Models;

use App\Enums\ApiKeyAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Who viewed, paused, resumed or deleted an API key, and when. The label, key start, name and email are
 * stored too, because they must stay as they were. Written by ApiKeyService.
 */
#[Fillable(['api_client_id', 'api_key_id', 'key_label', 'key_start', 'user_id', 'user_name', 'user_email', 'action'])]
class ApiKeyEvent extends Model
{
    public const UPDATED_AT = null;

    public static function record(ApiKey $key, ApiKeyAction $action, User $user): self
    {
        return self::create([
            'api_client_id' => $key->api_client_id,
            'api_key_id' => $key->id,
            'key_label' => $key->label,
            'key_start' => $key->key_start,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'action' => $action,
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['action' => ApiKeyAction::class];
    }
}

<?php

namespace App\Models;

use App\Enums\ApiKeyAction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Who paused or resumed an API key, and when. The name and email are stored too,
 * because they must stay as they were. Written by ApiKeyService.
 */
#[Fillable(['user_id', 'user_name', 'user_email', 'action'])]
class ApiKeyEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<ApiKey, $this>
     */
    public function key(): BelongsTo
    {
        return $this->belongsTo(ApiKey::class, 'api_key_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['action' => ApiKeyAction::class];
    }
}

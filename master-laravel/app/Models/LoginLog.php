<?php

namespace App\Models;

use App\Enums\LoginResult;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'email', 'result', 'ip_address', 'user_agent'])]
class LoginLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Passwords and tokens must never be passed to this log.
     */
    public static function record(Request $request, LoginResult $result, string $email, ?User $user = null): self
    {
        return self::create([
            'user_id' => $user?->id,
            'email' => $email,
            'result' => $result,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 497) ?: null,
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['result' => LoginResult::class];
    }
}

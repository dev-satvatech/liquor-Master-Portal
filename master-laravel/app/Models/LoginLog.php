<?php

namespace App\Models;

use App\Enums\LoginResult;
use App\Support\LoginLogCleanup;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'email', 'result', 'ip_address', 'user_agent'])]
class LoginLog extends Model
{
    use MassPrunable;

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
     * What the cleanup deletes, see App\Support\LoginLogCleanup. Nothing while it is turned off.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $cleanup = app(LoginLogCleanup::class)->settings();

        return $cleanup['enabled']
            ? self::where('created_at', '<', now()->subDays($cleanup['days']))
            : self::whereRaw('1 = 0');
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

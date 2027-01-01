<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Either a visitor's request for an invitation, decided by an admin, or an invitation
 * to a book club (family_id set), sent by its owner. The link is stored as a hash only.
 */
class Invitation extends Model
{
    /** Address not confirmed yet: no admin sees the request */
    public const UNCONFIRMED = 'unconfirmed';

    public const PENDING = 'pending';

    public const INVITED = 'invited';

    public const REJECTED = 'rejected';

    public const LIFETIME_DAYS = 7;

    /** Rejected requests and unused invitations are deleted after this time */
    public const RETENTION_DAYS = 30;

    protected $fillable = [
        'status', 'email', 'first_name', 'last_name', 'phone', 'message', 'locale',
        'family_id', 'invited_by', 'token_hash', 'expires_at', 'decided_at',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function scopeRequests(Builder $query): void
    {
        $query->whereNull('family_id');
    }

    public function scopeForEmail(Builder $query, string $email): void
    {
        $query->whereRaw('lower(email) = ?', [Str::lower($email)]);
    }

    public function isExpired(): bool
    {
        return $this->status === self::INVITED && ! $this->expires_at?->isFuture();
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    public function account(): ?User
    {
        return User::whereRaw('lower(email) = ?', [Str::lower($this->email)])->first();
    }

    /**
     * Finds the invitation of a link while it can still be used
     */
    public static function findValid(string $token, bool $lock = false, string $status = self::INVITED): ?self
    {
        return static::where('token_hash', self::hash($token))
            ->where('status', $status)
            ->where('expires_at', '>', now())
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Keeps the promise of the privacy policy, see DeleteOldInvitations
     */
    public static function deleteOld(): void
    {
        $limit = now()->subDays(self::RETENTION_DAYS);

        static::where('status', self::UNCONFIRMED)->where('expires_at', '<', now())->delete();
        static::where('status', self::REJECTED)->where('decided_at', '<', $limit)->delete();
        static::where('status', self::INVITED)->where('expires_at', '<', $limit)->delete();
    }
}

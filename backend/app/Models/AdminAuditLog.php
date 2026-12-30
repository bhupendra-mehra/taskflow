<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/**
 * Immutable audit record for privileged admin actions.
 */
class AdminAuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'admin_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'metadata',
        'ip_address',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Administrator who performed the logged action (null if deleted or system-triggered).
     *
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Record an admin action safely with actor and IP context.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public static function record(
        Request $request,
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $metadata = null,
        ?User $actor = null,
    ): self {
        $admin = $actor ?? $request->user();

        return self::create([
            'admin_id' => $admin?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    /**
     * Case-insensitive search across audit log description, action key, and IP address.
     *
     * @param  Builder<AdminAuditLog>  $query
     * @return Builder<AdminAuditLog>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $pattern = '%'.mb_strtolower(trim($term)).'%';

        return $query->where(function (Builder $sub) use ($pattern) {
            $sub->whereRaw('LOWER(description) LIKE ?', [$pattern])
                ->orWhereRaw('LOWER(action) LIKE ?', [$pattern])
                ->orWhereRaw('LOWER(COALESCE(ip_address, \'\')) LIKE ?', [$pattern]);
        });
    }
}

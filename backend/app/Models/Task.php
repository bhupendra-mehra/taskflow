<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A task owned by a user.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $description
 * @property string $status One of: pending, in_progress, completed.
 * @property Carbon|null $due_date
 */
class Task extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'in_progress', 'completed'];

    /**
     * Attributes that can be mass assigned.
     * user_id is deliberately excluded so clients cannot assign a task to someone else.
     *
     * @var list<string>
     */
    protected $fillable = ['title', 'description', 'status', 'due_date'];

    /**
     * Attribute casts. Converts due_date to a Carbon date object.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    /**
     * Relationship: the user who owns this task.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Custom query scope: filter tasks by status.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Case-insensitive search across title and description.
     *
     * @param  Builder<Task>  $query
     * @return Builder<Task>
     */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $pattern = '%'.mb_strtolower(trim($term)).'%';

        return $query->where(function (Builder $sub) use ($pattern) {
            $sub->whereRaw('LOWER(title) LIKE ?', [$pattern])
                ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$pattern]);
        });
    }
}

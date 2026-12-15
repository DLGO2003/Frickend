<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CollaboratorRole;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $custom_list_id
 * @property int $user_id
 * @property CollaboratorRole $role
 * @property string $status
 * @property int|null $invited_by
 * @property Carbon|null $responded_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read CustomList $customList
 * @property-read User $user
 * @property-read User|null $inviter
 */
final class CustomListCollaborator extends Model
{
    use HasFactory;

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_ACCEPTED = 'accepted';

    protected $table = 'custom_list_collaborators';

    protected $attributes = [
        'status' => self::STATUS_ACCEPTED,
    ];

    protected $fillable = [
        'custom_list_id',
        'user_id',
        'role',
        'status',
        'invited_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'custom_list_id' => 'integer',
            'user_id' => 'integer',
            'role' => CollaboratorRole::class,
            'invited_by' => 'integer',
            'responded_at' => 'datetime',
        ];
    }

    public function customList(): BelongsTo
    {
        return $this->belongsTo(CustomList::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function canEdit(): bool
    {
        return $this->isAccepted() && $this->role->canEdit();
    }
}

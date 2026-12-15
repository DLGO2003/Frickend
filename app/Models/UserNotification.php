<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Notificación interna mostrada en la campana del navbar:
 *  - Invitaciones a listas compartidas (Co-op) con confirmación.
 *  - Respuestas a invitaciones (aceptada / rechazada).
 *  - Actualizaciones de progreso o cambios de títulos en listas compartidas.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $actor_id
 * @property int|null $custom_list_id
 * @property int|null $media_item_id
 * @property string $type
 * @property string $title
 * @property string $body
 * @property string|null $action_url
 * @property Carbon|null $read_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read User|null $actor
 * @property-read CustomList|null $customList
 * @property-read MediaItem|null $mediaItem
 */
final class UserNotification extends Model
{
    public const string TYPE_COOP_INVITATION = 'coop_invitation';

    public const string TYPE_COOP_ACCEPTED = 'coop_invitation_accepted';

    public const string TYPE_COOP_DECLINED = 'coop_invitation_declined';

    public const string TYPE_COOP_PROGRESS = 'coop_progress';

    public const string TYPE_COOP_LIST_UPDATED = 'coop_list_updated';

    protected $table = 'user_notifications';

    protected $fillable = [
        'user_id',
        'actor_id',
        'custom_list_id',
        'media_item_id',
        'type',
        'title',
        'body',
        'action_url',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'actor_id' => 'integer',
            'custom_list_id' => 'integer',
            'media_item_id' => 'integer',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function customList(): BelongsTo
    {
        return $this->belongsTo(CustomList::class);
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class);
    }

    public function scopeForUser(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }

    public function isInvitation(): bool
    {
        return $this->type === self::TYPE_COOP_INVITATION;
    }
}

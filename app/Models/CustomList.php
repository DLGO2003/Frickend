<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CustomListType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property CustomListType $type
 * @property bool $sync_progress
 * @property bool $is_public
 * @property string|null $cover_poster_path
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read User $owner
 * @property-read Collection<int, User> $collaborators
 * @property-read Collection<int, CustomListCollaborator> $collaboratorRecords
 * @property-read Collection<int, CustomListItem> $items
 *
 * @method static Builder|CustomList ofType(CustomListType $type)
 * @method static Builder|CustomList ownedBy(int|User $user)
 * @method static Builder|CustomList visibleTo(int|User $user)
 */
final class CustomList extends Model
{
    use HasFactory;

    protected $table = 'custom_lists';

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'type',
        'sync_progress',
        'is_public',
        'cover_poster_path',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'type' => CustomListType::class,
            'sync_progress' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /**
     * Propietario de la lista.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function collaboratorRecords(): HasMany
    {
        return $this->hasMany(CustomListCollaborator::class);
    }

    public function acceptedCollaboratorRecords(): HasMany
    {
        return $this->hasMany(CustomListCollaborator::class)
            ->where('status', CustomListCollaborator::STATUS_ACCEPTED);
    }

    public function pendingCollaboratorRecords(): HasMany
    {
        return $this->hasMany(CustomListCollaborator::class)
            ->where('status', CustomListCollaborator::STATUS_PENDING);
    }

    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'custom_list_collaborators')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Ítems en orden cronológico / de inserción.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CustomListItem::class)->orderBy('position')->orderBy('id');
    }

    public function scopeOfType(Builder $query, CustomListType $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeOwnedBy(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where('user_id', $userId);
    }

    /**
     * Listas propias, públicas o en las que el usuario colabora (invitación aceptada).
     */
    public function scopeVisibleTo(Builder $query, int|User $user): Builder
    {
        $userId = $user instanceof User ? $user->id : $user;

        return $query->where(function (Builder $nested) use ($userId): void {
            $nested->where('user_id', $userId)
                ->orWhere('is_public', true)
                ->orWhereHas('collaboratorRecords', function (Builder $collaborator) use ($userId): void {
                    $collaborator->where('user_id', $userId)
                        ->where('status', CustomListCollaborator::STATUS_ACCEPTED);
                });
        });
    }

    /**
     * Lista Co-op que aún espera confirmación de su(s) invitado(s) inicial(es).
     */
    public function isPendingActivation(): bool
    {
        if (! $this->type->supportsProgressSync()) {
            return false;
        }

        if ($this->relationLoaded('collaboratorRecords')) {
            $accepted = $this->collaboratorRecords->where('status', CustomListCollaborator::STATUS_ACCEPTED)->count();
            $pending = $this->collaboratorRecords->where('status', CustomListCollaborator::STATUS_PENDING)->count();

            return $accepted === 0 && $pending > 0;
        }

        return ! $this->acceptedCollaboratorRecords()->exists()
            && $this->pendingCollaboratorRecords()->exists();
    }

    /**
     * Las sagas exigen orden explícito por `position`.
     */
    public function isChronologicalSaga(): bool
    {
        return $this->type->usesChronologicalOrder();
    }

    /**
     * Solo las listas co-op con flag activo propagan progreso entre usuarios.
     */
    public function propagatesProgress(): bool
    {
        return $this->type->supportsProgressSync() && $this->sync_progress;
    }
}

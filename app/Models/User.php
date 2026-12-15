<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string $password
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read Collection<int, UserMediaTracking> $trackings
 * @property-read Collection<int, UserEpisodeWatch> $episodeWatches
 * @property-read Collection<int, CustomList> $customLists
 * @property-read Collection<int, CustomListCollaborator> $listCollaborations
 * @property-read Collection<int, CustomList> $collaboratedLists
 */
final class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function trackings(): HasMany
    {
        return $this->hasMany(UserMediaTracking::class);
    }

    public function episodeWatches(): HasMany
    {
        return $this->hasMany(UserEpisodeWatch::class);
    }

    public function customLists(): HasMany
    {
        return $this->hasMany(CustomList::class);
    }

    public function listCollaborations(): HasMany
    {
        return $this->hasMany(CustomListCollaborator::class);
    }

    /**
     * Listas ajenas en las que este usuario colabora.
     */
    public function collaboratedLists(): BelongsToMany
    {
        return $this->belongsToMany(CustomList::class, 'custom_list_collaborators')
            ->withPivot('role')
            ->withTimestamps();
    }
}

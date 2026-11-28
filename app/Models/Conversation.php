<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    use HasFactory;

    public const TYPE_DIRECT = 'direct';
    public const TYPE_GROUP = 'group';

    protected $fillable = [
        'type',
        'name',
        'avatar_path',
        'created_by',
    ];

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_participants')
            ->withPivot(['role', 'joined_at', 'muted_at'])
            ->withTimestamps();
    }

    public function membership(): HasMany
    {
        return $this->hasMany(ConversationParticipant::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isGroup(): bool
    {
        return $this->type === self::TYPE_GROUP;
    }

    public function hasParticipant(int $userId): bool
    {
        return $this->membership()->where('user_id', $userId)->exists();
    }

    /**
     * Find an existing direct conversation between exactly two users.
     */
    public static function findDirectBetween(int $firstUserId, int $secondUserId): ?self
    {
        return static::query()
            ->where('type', self::TYPE_DIRECT)
            ->whereHas('membership', fn ($q) => $q->where('user_id', $firstUserId))
            ->whereHas('membership', fn ($q) => $q->where('user_id', $secondUserId))
            ->first();
    }
}

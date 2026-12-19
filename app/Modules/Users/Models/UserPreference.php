<?php

namespace App\Modules\Users\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPreference extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'favorite_event_types',   // json → array de strings ex: ["techno","jazz"]
        'default_search_radius',  // integer, km
        'default_transport_mode', // walking|cycling|driving|transit
    ];

    protected $casts = [
        'favorite_event_types' => 'array',
    ];

    /**
     * L'utilisateur propriétaire de ces préférences.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

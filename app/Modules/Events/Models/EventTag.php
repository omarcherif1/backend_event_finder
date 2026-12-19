<?php

namespace App\Modules\Events\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventTag extends Model
{
    public $timestamps = false; // la table event_tags n'a pas de timestamps

    protected $fillable = [
        'event_id',
        'tag',
    ];

    /**
     * L'événement auquel appartient ce tag.
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}

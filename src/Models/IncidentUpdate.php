<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\StatusPage;

/**
 * One entry in an incident's timeline.
 *
 * @property int $id
 * @property int $incident_id
 * @property IncidentState $state
 * @property string $body
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Incident $incident
 */
class IncidentUpdate extends Model
{
    protected $guarded = ['id'];

    public function getTable(): string
    {
        return StatusPage::table('incident_updates');
    }

    protected function casts(): array
    {
        return [
            'state' => IncidentState::class,
        ];
    }

    /**
     * @return BelongsTo<Incident, $this>
     */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}

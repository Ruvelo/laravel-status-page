<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Database\Factories\ComponentFactory;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\StatusPage;

/**
 * A part of your product people care about: "API", "Dashboard", "Emails".
 *
 * `status` is the status you set by hand. What the page shows is
 * StatusPage::statusOf(): the worst of that, open incidents and
 * maintenance in progress.
 *
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string|null $group
 * @property int $position
 * @property ComponentStatus $status
 * @property bool $visible
 * @property string|null $check_url
 * @property int $check_expected_status
 * @property int $check_timeout
 * @property int $check_failures
 * @property Carbon|null $checked_at
 * @property bool|null $check_ok
 * @property string|null $check_error
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Component extends Model
{
    /** @use HasFactory<ComponentFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $attributes = [
        'status' => 'operational',
        'visible' => true,
        'position' => 0,
        'check_expected_status' => 200,
        'check_timeout' => 5,
        'check_failures' => 0,
    ];

    public function getTable(): string
    {
        return StatusPage::table('components');
    }

    protected function casts(): array
    {
        return [
            'status' => ComponentStatus::class,
            'visible' => 'boolean',
            'position' => 'integer',
            'check_expected_status' => 'integer',
            'check_timeout' => 'integer',
            'check_failures' => 'integer',
            'checked_at' => 'datetime',
            'check_ok' => 'boolean',
        ];
    }

    protected static function newFactory(): ComponentFactory
    {
        return ComponentFactory::new();
    }

    /**
     * @return BelongsToMany<Incident, $this>
     */
    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class, StatusPage::table('incident_component'))->withPivot('status');
    }

    /**
     * @return BelongsToMany<Maintenance, $this>
     */
    public function maintenances(): BelongsToMany
    {
        return $this->belongsToMany(Maintenance::class, StatusPage::table('maintenance_component'));
    }

    /**
     * Shown on the public page, in order.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('visible', true)->orderBy('position')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeChecked(Builder $query): Builder
    {
        return $query->whereNotNull('check_url')->where('check_url', '!=', '');
    }

    public function hasCheck(): bool
    {
        return is_string($this->check_url) && $this->check_url !== '';
    }
}

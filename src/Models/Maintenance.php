<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Database\Factories\MaintenanceFactory;
use Ruvelo\StatusPage\Enums\MaintenanceState;
use Ruvelo\StatusPage\StatusPage;

/**
 * Planned work. Its state follows the clock: scheduled until `starts_at`,
 * in progress until `ends_at` (or until it's completed early), then
 * completed. Nothing needs to run for it to move along.
 *
 * @property int $id
 * @property string $title
 * @property string|null $body
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Component> $components
 */
class Maintenance extends Model
{
    /** @use HasFactory<MaintenanceFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return StatusPage::table('maintenances');
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): MaintenanceFactory
    {
        return MaintenanceFactory::new();
    }

    /**
     * @return BelongsToMany<Component, $this>
     */
    public function components(): BelongsToMany
    {
        return $this->belongsToMany(Component::class, StatusPage::table('maintenance_component'))
            ->orderBy('position')
            ->orderBy(StatusPage::table('components').'.id');
    }

    /**
     * The affected components the public may see: hidden ones are left
     * out of the page, the feeds, /status.json, webhooks and emails.
     *
     * @return Collection<int, Component>
     */
    public function publicComponents(): Collection
    {
        return $this->components->filter(fn (Component $c): bool => (bool) $c->getAttribute('visible'))->values();
    }

    public function state(?Carbon $at = null): MaintenanceState
    {
        $at ??= Carbon::now();

        return match (true) {
            $this->cancelled_at !== null => MaintenanceState::Cancelled,
            $this->starts_at->gt($at) => MaintenanceState::Scheduled,
            $this->endsAt()->gt($at) => MaintenanceState::InProgress,
            default => MaintenanceState::Completed,
        };
    }

    /**
     * When it ended or will end: early completion wins over the plan.
     */
    public function endsAt(): Carbon
    {
        return $this->completed_at !== null && $this->completed_at->lt($this->ends_at)
            ? $this->completed_at
            : $this->ends_at;
    }

    /**
     * Not cancelled, not over yet: scheduled or in progress.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        $now = Carbon::now();

        return $query->whereNull('cancelled_at')
            ->where('ends_at', '>', $now)
            ->where(fn (Builder $q) => $q->whereNull('completed_at')->orWhere('completed_at', '>', $now))
            ->orderBy('starts_at');
    }

    /**
     * In progress right now.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->upcoming()->where('starts_at', '<=', Carbon::now());
    }

    /**
     * Not cancelled, and on at some point between $from and $to.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverlapping(Builder $query, DateTimeInterface $from, DateTimeInterface $to): Builder
    {
        return $query->whereNull('cancelled_at')
            ->where('starts_at', '<=', $to)
            ->where('ends_at', '>=', $from);
    }

    public function url(): string
    {
        return route('status-page.maintenances.show', $this);
    }
}

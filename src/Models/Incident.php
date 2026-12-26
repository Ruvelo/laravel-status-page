<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Database\Factories\IncidentFactory;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\StatusPage;

/**
 * Something that went wrong, with a timeline of updates. Open until
 * `resolved_at` is set.
 *
 * @property int $id
 * @property string $title
 * @property ComponentStatus $impact
 * @property IncidentState $state
 * @property bool $automatic
 * @property Carbon $started_at
 * @property Carbon|null $resolved_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, IncidentUpdate> $updates
 * @property-read Collection<int, Component> $components
 */
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return StatusPage::table('incidents');
    }

    protected function casts(): array
    {
        return [
            'impact' => ComponentStatus::class,
            'state' => IncidentState::class,
            'automatic' => 'boolean',
            'started_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    protected static function newFactory(): IncidentFactory
    {
        return IncidentFactory::new();
    }

    /**
     * Newest first, as the timeline shows them.
     *
     * @return HasMany<IncidentUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(IncidentUpdate::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * @return BelongsToMany<Component, $this>
     */
    public function components(): BelongsToMany
    {
        return $this->belongsToMany(Component::class, StatusPage::table('incident_component'))
            ->withPivot('status')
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

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeResolved(Builder $query): Builder
    {
        return $query->whereNotNull('resolved_at');
    }

    /**
     * Incidents that were open at some point between $from and $to.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOverlapping(Builder $query, DateTimeInterface $from, DateTimeInterface $to): Builder
    {
        return $query->where('started_at', '<=', $to)
            ->where(fn (Builder $q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', $from));
    }

    public function isOpen(): bool
    {
        return $this->resolved_at === null;
    }

    /**
     * The status this incident gives a component it affects.
     */
    public function statusFor(Component $component): ComponentStatus
    {
        $pivot = $component->getAttribute('pivot');
        $value = $pivot instanceof Model ? $pivot->getAttribute('status') : null;

        return (is_string($value) ? ComponentStatus::tryFrom($value) : null) ?? $this->impact;
    }

    /**
     * How long it lasted, or has lasted so far.
     */
    public function duration(): string
    {
        return $this->started_at->diffForHumans($this->resolved_at ?? Carbon::now(), ['syntax' => Carbon::DIFF_ABSOLUTE, 'parts' => 2]);
    }

    public function url(): string
    {
        return route('status-page.incidents.show', $this);
    }
}

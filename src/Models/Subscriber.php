<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Ruvelo\StatusPage\StatusPage;

/**
 * Someone who asked for updates by email. Only confirmed addresses are
 * ever written to. With `subscriptions.prune_unconfirmed_after_days` set,
 * `model:prune` deletes sign-ups never confirmed in that many days.
 *
 * @property int $id
 * @property string $email
 * @property string|null $locale
 * @property Carbon|null $confirmed_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Subscriber extends Model implements HasLocalePreference
{
    use MassPrunable;
    use Notifiable;

    protected $guarded = ['id'];

    public function getTable(): string
    {
        return StatusPage::table('subscribers');
    }

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->whereNotNull('confirmed_at');
    }

    /**
     * Unconfirmed sign-ups older than `subscriptions.prune_unconfirmed_after_days`.
     * Nothing while that's null (the default).
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = config('status-page.subscriptions.prune_unconfirmed_after_days');

        if (! is_numeric($days) || (int) $days < 1) {
            return self::query()->whereRaw('1 = 0');
        }

        return self::query()
            ->whereNull('confirmed_at')
            ->where('created_at', '<', Carbon::now()->subDays((int) $days));
    }

    public function routeNotificationForMail(): string
    {
        return $this->email;
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function confirmUrl(): string
    {
        return URL::temporarySignedRoute('status-page.subscribers.confirm', Carbon::now()->addDays(7), ['subscriber' => $this->id]);
    }

    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('status-page.subscribers.unsubscribe', ['subscriber' => $this->id]);
    }
}

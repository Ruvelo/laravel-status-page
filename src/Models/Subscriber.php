<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Ruvelo\StatusPage\StatusPage;

/**
 * Someone who asked for updates by email. Only confirmed addresses are
 * ever written to.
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

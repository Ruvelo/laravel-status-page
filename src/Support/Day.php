<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Support;

use Carbon\CarbonImmutable;
use Ruvelo\StatusPage\Enums\ComponentStatus;

/**
 * One bar in a component's history: the worst it got that day.
 */
final readonly class Day
{
    /**
     * @param  list<string>  $incidents  titles of the incidents and maintenance that touched it
     */
    public function __construct(
        public CarbonImmutable $date,
        public ComponentStatus $status,
        public array $incidents = [],
    ) {}

    /**
     * "3 Dec 2026: Partial outage (API errors)", for the bar's tooltip.
     */
    public function summary(): string
    {
        $text = $this->date->translatedFormat('j M Y').': '.($this->status === ComponentStatus::Operational && $this->incidents === []
            ? __('status-page::status.history.no_incidents')
            : $this->status->label());

        return $this->incidents === [] ? $text : $text.' ('.implode(', ', $this->incidents).')';
    }
}

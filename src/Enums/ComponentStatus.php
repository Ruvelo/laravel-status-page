<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Enums;

/**
 * How a component is doing. The cases are ordered by severity, so the
 * worst of several statuses is the one with the highest severity().
 */
enum ComponentStatus: string
{
    case Operational = 'operational';
    case Maintenance = 'maintenance';
    case Degraded = 'degraded';
    case PartialOutage = 'partial_outage';
    case MajorOutage = 'major_outage';

    public function severity(): int
    {
        return match ($this) {
            self::Operational => 0,
            self::Maintenance => 1,
            self::Degraded => 2,
            self::PartialOutage => 3,
            self::MajorOutage => 4,
        };
    }

    /**
     * The worst of the given statuses, or Operational for none.
     */
    public static function worst(self ...$statuses): self
    {
        $worst = self::Operational;

        foreach ($statuses as $status) {
            if ($status->severity() > $worst->severity()) {
                $worst = $status;
            }
        }

        return $worst;
    }

    /**
     * The statuses an incident can give a component.
     *
     * @return list<self>
     */
    public static function incidentImpacts(): array
    {
        return [self::Degraded, self::PartialOutage, self::MajorOutage];
    }

    /**
     * Whether this status counts as downtime in the uptime percentage.
     */
    public function isOutage(): bool
    {
        return $this === self::PartialOutage || $this === self::MajorOutage;
    }

    public function label(): string
    {
        return __('status-page::status.component.'.$this->value);
    }

    /**
     * The sentence for the banner when this is the overall status.
     */
    public function headline(): string
    {
        return __('status-page::status.overall.'.$this->value);
    }

    /**
     * The colour family: success, info, warning, orange or danger.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Operational => 'success',
            self::Maintenance => 'info',
            self::Degraded => 'warning',
            self::PartialOutage => 'orange',
            self::MajorOutage => 'danger',
        };
    }
}

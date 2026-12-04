<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Console;

use Illuminate\Console\Command;
use Ruvelo\StatusPage\Checks\Checker;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\StatusPage;

class RunChecks extends Command
{
    protected $signature = 'status-page:check
        {--component=* : Only these component ids}
        {--force : Run even when checks are off in the config}';

    protected $description = 'Request each component\'s check URL, and open or resolve incidents';

    public function handle(Checker $checker): int
    {
        if (! StatusPage::checksEnabled() && ! $this->option('force')) {
            $this->components->warn('Checks are off. Set STATUS_PAGE_CHECKS=true, or pass --force.');

            return self::SUCCESS;
        }

        $query = Component::query()->checked()->orderBy('position');
        $only = array_filter((array) $this->option('component'), 'is_numeric');
        if ($only !== []) {
            $query->whereIn('id', array_map('intval', $only));
        }

        foreach ($query->get() as $component) {
            $ok = $checker->check($component);

            $this->components->twoColumnDetail(
                $component->name,
                $ok ? '<fg=green>OK</>' : '<fg=red>'.e((string) $component->check_error).'</>',
            );
        }

        // A failing site is a result, not an error: the command itself worked.
        return self::SUCCESS;
    }
}

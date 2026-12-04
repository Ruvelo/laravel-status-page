<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\View\Components;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Component;
use Ruvelo\StatusPage\StatusPage;

/**
 * `<x-status-page::badge />`: a dot and "All systems operational" for
 * your footer, linking to the status page. One cached value, so it's
 * cheap on every page.
 */
class Badge extends Component
{
    public function __construct(
        public readonly ?string $label = null,
        public readonly bool $link = true,
    ) {}

    public function render(): View
    {
        $status = StatusPage::overall();

        return $this->view('status-page::components.badge', [
            'status' => $status,
            'text' => $this->label ?? $status->headline(),
            'href' => $this->link && Route::has('status-page.index') ? route('status-page.index') : null,
        ]);
    }
}

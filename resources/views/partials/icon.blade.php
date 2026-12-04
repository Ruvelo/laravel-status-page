{{-- The banner icon for a status: a check, a wrench or an exclamation mark. --}}
@if ($status === \Ruvelo\StatusPage\Enums\ComponentStatus::Operational)
<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 10.5l3.2 3.2L15 7"/></svg>
@elseif ($status === \Ruvelo\StatusPage\Enums\ComponentStatus::Maintenance)
<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.5 4.5a3.5 3.5 0 0 0-4.4 4.4L4 13v3h3l4.1-4.1a3.5 3.5 0 0 0 4.4-4.4l-2 2-2-.5-.5-2z"/></svg>
@else
<svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M10 5.5v5.5"/><path d="M10 14.5v.01"/></svg>
@endif

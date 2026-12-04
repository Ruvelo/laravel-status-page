{{-- A component status: dot and label. $status is a ComponentStatus. --}}
<span class="sp-status sp-tone-{{ $status->tone() }}"><span class="sp-dot" aria-hidden="true"></span>{{ $status->label() }}</span>

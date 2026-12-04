{{-- An incident's updates, newest first. --}}
<ol class="sp-timeline">
    @foreach ($incident->updates as $update)
        <li>
            <strong>{{ $update->state->label() }}</strong>
            <time datetime="{{ $update->created_at->toIso8601String() }}">{{ $update->created_at->setTimezone($timezone)->translatedFormat('j M Y, H:i T') }}</time>
            <p class="sp-body">{{ $update->body }}</p>
        </li>
    @endforeach
</ol>

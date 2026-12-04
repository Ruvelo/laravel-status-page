{{-- Renders the pages inside the host app's layout (config: status-page.layout and status-page.section). --}}
@extends((string) config('status-page.layout'))

@push('status-page-head')
    @include('status-page::partials.meta')
@endpush

@section((string) config('status-page.section', 'content'))
    @include('status-page::partials.styles')
    <div class="sp">
        @include('status-page::partials.page')
    </div>
@endsection

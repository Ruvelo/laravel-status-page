@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.subscribe.'.$action.'_title'))
@section('robots', 'noindex')

@section('status-page')
    <section class="sp-panel">
        <h1 style="margin-top: 0; font-size: 1.4rem">{{ __('status-page::status.subscribe.'.$action.'_title') }}</h1>
        <p>{{ __('status-page::status.subscribe.'.$action.'_text', ['name' => \Ruvelo\StatusPage\StatusPage::name(), 'email' => $subscriber->email]) }}</p>
        <form method="post" action="{{ request()->fullUrl() }}">
            @csrf
            <button type="submit">{{ __('status-page::status.subscribe.'.$action.'_button') }}</button>
        </form>
    </section>
@endsection

{{--
    The pages inside your layout (status-page.layout): in its `section`, under
    your header, in your colours. The styles and <head> tags go in your
    `head_section` if you name one, else at the top of the page and in a
    `status-page-head` stack.
--}}
@php($statusLayout = \Ruvelo\StatusPage\StatusPage::hostLayout())
@if ($statusHead = $statusLayout['head_section'] ?? null)
    @section($statusHead)
        {!! View::yieldContent($statusHead) !!}
        @include('status-page::partials.meta')
        @include('status-page::partials.styles', ['embedded' => true])
    @overwrite
@else
    @push('status-page-head')
        @include('status-page::partials.meta')
    @endpush
@endif

@section($statusLayout['section'] ?? 'content')
    <div class="ruvelo-status-page ruvelo-status-page--embedded">
        @unless ($statusHead)
            @include('status-page::partials.styles', ['embedded' => true])
        @endunless
        @include('status-page::partials.page')
    </div>
@overwrite

@extends($statusLayout['view'] ?? 'status-page::layout')

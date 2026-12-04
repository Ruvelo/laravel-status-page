{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<feed xmlns="http://www.w3.org/2005/Atom">
    <title>{{ __('status-page::status.feed.title', ['name' => \Ruvelo\StatusPage\StatusPage::name()]) }}</title>
    <subtitle>{{ __('status-page::status.feed.subtitle', ['name' => \Ruvelo\StatusPage\StatusPage::name()]) }}</subtitle>
    <id>{{ route('status-page.index') }}</id>
    <link rel="alternate" type="text/html" href="{{ route('status-page.index') }}"/>
    <link rel="self" type="application/atom+xml" href="{{ route('status-page.feed.atom') }}"/>
    <updated>{{ $updated->toAtomString() }}</updated>
@foreach ($items as $item)
    <entry>
        <title>{{ $item['title'] }}</title>
        <id>{{ $item['url'] }}</id>
        <link rel="alternate" type="text/html" href="{{ $item['url'] }}"/>
        <published>{{ $item['published']->toAtomString() }}</published>
        <updated>{{ $item['updated']->toAtomString() }}</updated>
        <author><name>{{ \Ruvelo\StatusPage\StatusPage::name() }}</name></author>
        <summary>{{ \Illuminate\Support\Str::limit($item['summary'], 300) }}</summary>
        <content type="html">{{ $item['html'] }}</content>
    </entry>
@endforeach
</feed>

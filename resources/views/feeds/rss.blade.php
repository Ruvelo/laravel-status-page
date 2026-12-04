{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ __('status-page::status.feed.title', ['name' => \Ruvelo\StatusPage\StatusPage::name()]) }}</title>
        <link>{{ route('status-page.index') }}</link>
        <description>{{ __('status-page::status.feed.subtitle', ['name' => \Ruvelo\StatusPage\StatusPage::name()]) }}</description>
        <language>{{ str_replace('_', '-', app()->getLocale()) }}</language>
        <lastBuildDate>{{ $updated->toRssString() }}</lastBuildDate>
        <atom:link href="{{ route('status-page.feed.rss') }}" rel="self" type="application/rss+xml"/>
@foreach ($items as $item)
        <item>
            <title>{{ $item['title'] }}</title>
            <link>{{ $item['url'] }}</link>
            <guid isPermaLink="true">{{ $item['url'] }}</guid>
            <pubDate>{{ $item['updated']->toRssString() }}</pubDate>
            <description>{{ $item['html'] }}</description>
        </item>
@endforeach
    </channel>
</rss>

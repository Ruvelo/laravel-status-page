<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\Support\Presenter;

class FeedController extends Controller
{
    public function json(): JsonResponse
    {
        $response = response()->json(Presenter::summary());

        $cors = config('status-page.json.cors', '*');
        if (is_string($cors) && $cors !== '') {
            $response->headers->set('Access-Control-Allow-Origin', $cors);
        }

        return $response->setPublic()->setMaxAge(30);
    }

    public function atom(): Response
    {
        return $this->feed('atom', 'application/atom+xml; charset=UTF-8');
    }

    public function rss(): Response
    {
        return $this->feed('rss', 'application/rss+xml; charset=UTF-8');
    }

    private function feed(string $format, string $type): Response
    {
        $items = $this->items();
        $updated = $items->isEmpty() ? Carbon::now() : $items->max(fn (array $item) => $item['updated']);

        return response()
            ->view('status-page::feeds.'.$format, ['items' => $items, 'updated' => $updated])
            ->header('Content-Type', $type);
    }

    /**
     * Incidents and maintenance, newest first.
     *
     * @return Collection<int, array{title: string, url: string, published: Carbon, updated: Carbon, summary: string, html: string}>
     */
    private function items(): Collection
    {
        $limit = max(1, (int) config('status-page.feed', 20));

        $incidents = Incident::query()->with(['updates', 'components'])->latest('started_at')->limit($limit)->get()
            ->map(fn (Incident $incident) => [
                'title' => $incident->title,
                'url' => $incident->url(),
                'published' => $incident->started_at,
                'updated' => $incident->updates->first()->created_at ?? $incident->updated_at,
                'summary' => ($incident->updates->first() !== null ? $incident->updates->first()->state->label().': '.$incident->updates->first()->body : $incident->state->label()),
                'html' => view('status-page::feeds.incident', ['incident' => $incident])->render(),
            ]);

        $maintenances = Maintenance::query()->with('components')->latest('starts_at')->limit($limit)->get()
            ->map(fn (Maintenance $maintenance) => [
                'title' => (string) __('status-page::status.feed.maintenance', ['title' => $maintenance->title]),
                'url' => $maintenance->url(),
                'published' => $maintenance->created_at,
                'updated' => $maintenance->updated_at,
                'summary' => $maintenance->state()->label().': '.(string) $maintenance->body,
                'html' => view('status-page::feeds.maintenance', ['maintenance' => $maintenance])->render(),
            ]);

        return $incidents->concat($maintenances)
            ->sortByDesc(fn (array $item) => $item['updated']->getTimestamp())
            ->take($limit)
            ->values();
    }
}

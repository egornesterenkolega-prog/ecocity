<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $pages = [route('home'), route('about'), route('volunteer.show'), route('events.index')];
        $lastmodStatic = Event::query()->published()->max('updated_at');

        $items = [];
        foreach ($pages as $url) {
            $items[] = ['loc' => $url, 'lastmod' => $lastmodStatic ? Carbon::parse($lastmodStatic)->utc()->toAtomString() : null];
        }
        Event::query()->published()->orderBy('id')->select(['id', 'updated_at'])->lazy()->each(function (Event $e) use (&$items) {
            $items[] = ['loc' => route('events.show', $e->id), 'lastmod' => $e->updated_at?->copy()->utc()->toAtomString()];
        });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('seo.sitemap', ['items' => $items])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        foreach (['/profile', '/teams', '/users', '/applications', '/reports', '/audit', '/notifications', '/login', '/register', '/invite', '/logout', '/events/new'] as $p) {
            $lines[] = 'Disallow: '.$p;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}

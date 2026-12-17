<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $staticUrls = [
            route('home'),
            route('features'),
            route('models.index'),
            route('public.compare'),
            route('public.templates'),
            route('docs'),
            route('blog.index'),
            route('about'),
            route('contact.show'),
            route('privacy'),
            route('terms'),
        ];

        $posts = Post::query()->published()->latest('published_at')->get(['slug', 'updated_at']);

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($staticUrls as $url) {
            $xml[] = '  <url><loc>'.e($url).'</loc></url>';
        }

        foreach ($posts as $post) {
            $lastmod = $post->updated_at?->toAtomString() ?? now()->toAtomString();
            $xml[] = '  <url><loc>'.e(route('blog.show', $post->slug)).'</loc><lastmod>'.$lastmod.'</lastmod></url>';
        }

        $xml[] = '</urlset>';

        return response(implode("\n", $xml), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /s/',
            'Disallow: /playground',
            'Disallow: /compare',
            'Disallow: /labs',
            'Disallow: /keys',
            'Disallow: /history',
            'Disallow: /profile',
            'Disallow: /dashboard',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}

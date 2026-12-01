@extends('layouts.admin')

@section('title', $document['title'])

@section('content')
    <style>
        .docs-layout { display: grid; grid-template-columns: minmax(230px, 280px) minmax(0, 1fr); gap: 18px; align-items: start; }
        .docs-index { position: sticky; top: 18px; max-height: calc(100vh - 36px); overflow: auto; }
        .docs-index h2 { margin-bottom: 15px; }
        .docs-index h3 { margin: 18px 0 7px; color: #8db9a0; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; }
        .docs-index h3:first-of-type { margin-top: 0; }
        .docs-index a { display: block; padding: 7px 9px; border-radius: 7px; color: #cbd7d0; font-size: 13px; }
        .docs-index a:hover, .docs-index a.active { background: #203128; color: #fff; }
        .docs-article { min-width: 0; }
        .docs-article h1 { margin: 0 0 20px; font-size: 28px; }
        .docs-article h2 { margin: 30px 0 12px; padding-bottom: 8px; border-bottom: 1px solid #283831; font-size: 20px; }
        .docs-article h3 { margin: 23px 0 9px; font-size: 16px; }
        .docs-article p, .docs-article li { color: #cbd7d0; font-size: 14px; line-height: 1.75; }
        .docs-article li + li { margin-top: 4px; }
        .docs-article a { color: #9dd4b1; text-decoration: underline; text-underline-offset: 3px; }
        .docs-article a:hover { color: #c7f0d5; }
        .docs-article code { padding: 2px 5px; border-radius: 4px; background: #0d1412; color: #c7f0d5; font-size: .9em; }
        .docs-article pre { overflow: auto; padding: 15px; border: 1px solid #283831; border-radius: 9px; background: #0d1412; }
        .docs-article pre code { padding: 0; background: transparent; color: #d7e2dc; }
        .docs-article blockquote { margin: 16px 0; padding: 5px 16px; border-left: 3px solid #34745a; background: #101814; }
        .docs-article table { display: block; overflow-x: auto; border-collapse: collapse; white-space: normal; }
        .docs-article th, .docs-article td { min-width: 110px; border: 1px solid #283831; }
        .docs-article th { background: #101814; color: #aab8b0; }
        .docs-article hr { margin: 25px 0; border: 0; border-top: 1px solid #283831; }
        .docs-article img { max-width: 100%; height: auto; }
        @media (max-width: 850px) { .docs-layout { grid-template-columns: 1fr; } .docs-index { position: static; max-height: none; } }
    </style>

    <div class="page-head">
        <div><p class="eyebrow">Dokumentasi Proyek</p><h1>{{ $document['title'] }}</h1></div>
        <a class="button" href="{{ route('documentation.index') }}">Semua dokumentasi</a>
    </div>

    <div class="docs-layout">
        <aside class="panel docs-index" aria-label="Kategori dokumentasi">
            <h2>Kategori fitur</h2>
            @foreach ($groups as $category => $group)
                <h3>{{ $category }}</h3>
                @foreach ($group['documents'] as $item)
                    <a href="{{ route('documentation.show', $item['slug']) }}" @class(['active' => $item['slug'] === $document['slug']])>{{ $item['title'] }}</a>
                @endforeach
            @endforeach
        </aside>

        <article class="panel docs-article">
            {!! $markdownHtml !!}
        </article>
    </div>
@endsection

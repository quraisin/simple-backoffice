@extends('layouts.admin')

@section('title', 'Documentation')

@section('content')
    <style>
        .docs-layout { display: grid; grid-template-columns: minmax(230px, 280px) minmax(0, 1fr); gap: 18px; align-items: start; }
        .docs-index { position: sticky; top: 18px; max-height: calc(100vh - 36px); overflow: auto; }
        .docs-index h2 { margin-bottom: 15px; }
        .docs-category { margin-top: 5px; }
        .docs-category > summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 9px; border-radius: 7px; color: #4ADE80; cursor: pointer; font-size: 11px; font-weight: 700; letter-spacing: .07em; list-style: none; text-transform: uppercase; }
        .docs-category > summary::-webkit-details-marker { display: none; }
        .docs-category > summary::after { content: ''; width: 7px; height: 7px; border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; transform: rotate(45deg) translateY(-2px); transition: transform .16s ease; }
        .docs-category[open] > summary { background: #2A2E3D; }
        .docs-category[open] > summary::after { transform: rotate(225deg) translate(-1px, -1px); }
        .docs-category > summary:focus-visible, .docs-index a:focus-visible { outline: 2px solid #8B7FFF; outline-offset: 2px; }
        .docs-index a { display: block; margin: 2px 0 2px 9px; padding: 8px 9px; border-radius: 7px; color: #D4D3E0; font-size: 13px; }
        .docs-index a:hover { background: #2A2E3D; color: #fff; }
        .docs-intro { min-height: 260px; }
        .docs-groups { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 20px; }
        .docs-group { padding: 16px; border: 1px solid #2A2E3D; border-radius: 10px; background: #1A1D29; }
        .docs-group h3 { margin: 0 0 6px; font-size: 14px; }
        .docs-group p { margin: 0 0 12px; color: #8A8DA6; font-size: 12px; line-height: 1.5; }
        .docs-links { display: flex; flex-wrap: wrap; gap: 8px; }
        .docs-copyright { margin-top: 24px; color: #8A8DA6; font-size: 11px; }
        @media (max-width: 850px) { .docs-layout { grid-template-columns: 1fr; } .docs-index { position: static; max-height: none; } }
        @media (max-width: 580px) { .docs-groups { grid-template-columns: 1fr; } }
    </style>

    <div class="page-head">
        <div><p class="eyebrow">Panduan Proyek</p><h1>Documentation</h1><p class="muted">Pelajari tujuan, kebutuhan, dan cara kerja setiap fitur backoffice.</p></div>
    </div>

    <div class="docs-layout">
        <aside class="panel docs-index" aria-label="Kategori dokumentasi">
            <h2>Kategori fitur</h2>
            @foreach ($groups as $category => $group)
                <details class="docs-category">
                    <summary>{{ $category }}</summary>
                @foreach ($group['documents'] as $document)
                    <a href="{{ route('documentation.show', $document['slug']) }}">{{ $document['title'] }}</a>
                @endforeach
                </details>
            @endforeach
        </aside>

        <section class="panel docs-intro">
            <p class="eyebrow">Pusat Dokumentasi</p>
            <h2>Kenali proyek ini</h2>
            <p class="muted">Pilih kategori fitur untuk membaca panduan penggunaan, requirements, dan dokumentasi teknis. Dokumen ditampilkan langsung dari sumber Markdown proyek sehingga isinya mengikuti dokumentasi terbaru.</p>
            <div class="docs-groups">
                @foreach ($groups as $category => $group)
                    <article class="docs-group">
                        <h3>{{ $category }}</h3>
                        <p>{{ $group['description'] }}</p>
                        <div class="docs-links">
                            @foreach ($group['documents'] as $document)
                                <a class="button" href="{{ route('documentation.show', $document['slug']) }}">{{ $document['title'] }}</a>
                            @endforeach
                        </div>
                    </article>
                @endforeach
            </div>
            <p class="docs-copyright">© 2026 Quraisenterprise. All rights reserved.</p>
        </section>
    </div>

@endsection

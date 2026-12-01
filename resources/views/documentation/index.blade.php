@extends('layouts.admin')

@section('title', 'Documentation')

@section('content')
    <style>
        .docs-layout { display: grid; grid-template-columns: minmax(230px, 280px) minmax(0, 1fr); gap: 18px; align-items: start; }
        .docs-index { position: sticky; top: 18px; max-height: calc(100vh - 36px); overflow: auto; }
        .docs-index h2 { margin-bottom: 15px; }
        .docs-index h3 { margin: 18px 0 7px; color: #8db9a0; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; }
        .docs-index h3:first-of-type { margin-top: 0; }
        .docs-index a { display: block; padding: 7px 9px; border-radius: 7px; color: #cbd7d0; font-size: 13px; }
        .docs-index a:hover { background: #203128; color: #fff; }
        .docs-intro { min-height: 260px; }
        .docs-groups { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; margin-top: 20px; }
        .docs-group { padding: 16px; border: 1px solid #283831; border-radius: 10px; background: #101814; }
        .docs-group h3 { margin: 0 0 6px; font-size: 14px; }
        .docs-group p { margin: 0 0 12px; color: #9aa8a0; font-size: 12px; line-height: 1.5; }
        .docs-links { display: flex; flex-wrap: wrap; gap: 8px; }
        .docs-copyright { margin-top: 24px; color: #819087; font-size: 11px; }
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
                <h3>{{ $category }}</h3>
                @foreach ($group['documents'] as $document)
                    <a href="{{ route('documentation.show', $document['slug']) }}">{{ $document['title'] }}</a>
                @endforeach
            @endforeach
        </aside>

        <section class="panel docs-intro">
            <p class="eyebrow">Pusat Dokumentasi</p>
            <h2>Kenali proyek ini</h2>
            <p class="muted">Pilih kategori fitur untuk membaca requirements dan dokumentasi teknis. Dokumen ditampilkan langsung dari sumber Markdown proyek sehingga isinya mengikuti dokumentasi terbaru.</p>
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

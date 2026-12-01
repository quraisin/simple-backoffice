@extends('layouts.admin')

@section('title', $document['title'])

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
        .docs-index a:hover, .docs-index a.active { background: #2A2E3D; color: #fff; }
        .docs-article { min-width: 0; }
        .docs-article h1 { margin: 0 0 20px; font-size: 28px; }
        .docs-article h2 { margin: 30px 0 12px; padding-bottom: 8px; border-bottom: 1px solid #2A2E3D; font-size: 20px; }
        .docs-article h3 { margin: 23px 0 9px; font-size: 16px; }
        .docs-article p, .docs-article li { color: #D4D3E0; font-size: 14px; line-height: 1.75; }
        .docs-article li + li { margin-top: 4px; }
        .docs-article a { color: #4ADE80; text-decoration: underline; text-underline-offset: 3px; }
        .docs-article a:hover { color: #4ADE80; }
        .docs-article code { padding: 2px 5px; border-radius: 4px; background: #14161F; color: #4ADE80; font-size: .9em; }
        .docs-article pre { overflow: auto; padding: 15px; border: 1px solid #2A2E3D; border-radius: 9px; background: #14161F; }
        .docs-article pre code { padding: 0; background: transparent; color: #EDEDF5; }
        .docs-article blockquote { margin: 16px 0; padding: 5px 16px; border-left: 3px solid #8B7FFF; background: #1A1D29; }
        .docs-article table { display: block; overflow-x: auto; border-collapse: collapse; white-space: normal; }
        .docs-article th, .docs-article td { min-width: 110px; border: 1px solid #2A2E3D; }
        .docs-article th { background: #1A1D29; color: #8A8DA6; }
        .docs-article hr { margin: 25px 0; border: 0; border-top: 1px solid #2A2E3D; }
        .docs-article img { max-width: 100%; height: auto; }
        .usage-guide { --guide-accent: #4ADE80; }
        .usage-intro { margin: 0 0 18px; color: #D4D3E0; font-size: 14px; line-height: 1.7; }
        .usage-callout { margin: 15px 0; padding: 13px 15px; border: 1px solid #493f2a; border-radius: 9px; background: #29251d; color: #E7D7AA; font-size: 13px; line-height: 1.65; }
        .usage-step-nav { display: flex; gap: 8px; margin: 18px 0; overflow-x: auto; }
        .usage-step-button { flex: 1 0 128px; min-height: 62px; padding: 10px; border: 1px solid #2A2E3D; border-radius: 9px; background: #14161F; color: #D4D3E0; font: inherit; font-size: 12px; text-align: left; cursor: pointer; }
        .usage-step-button[aria-current="step"] { border-color: #8B7FFF; background: #292644; color: #fff; }
        .usage-step-button span { display: block; margin-bottom: 4px; color: #4ADE80; font-size: 10px; font-weight: 700; }
        .usage-guide .usage-step-nav { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); overflow: visible; }
        .usage-guide .usage-step-button { min-width: 0; min-height: 88px; padding: 13px 14px; flex: initial; font-size: 16px; line-height: 1.45; }
        .usage-guide .usage-step-button span { margin-bottom: 6px; font-size: 13px; }
        .usage-panel { padding: 18px; border: 1px solid #2A2E3D; border-radius: 11px; background: #14161F; }
        .usage-panel[hidden] { display: none; }
        .usage-panel h2 { margin: 0 0 12px; font-size: 20px; }
        .usage-panel h3 { margin: 19px 0 8px; font-size: 16px; }
        .usage-panel p, .usage-panel li, .usage-panel td { color: #D4D3E0; font-size: 14px; line-height: 1.75; }
        .usage-panel p { margin: 8px 0; }
        .usage-panel li + li { margin-top: 5px; }
        .usage-panel a { color: #4ADE80; text-decoration: underline; text-underline-offset: 3px; }
        .usage-panel code { padding: 2px 5px; border-radius: 4px; background: #1D202C; color: #4ADE80; }
        .usage-panel details { margin: 10px 0; padding: 11px 13px; border: 1px solid #2A2E3D; border-radius: 8px; background: #1D202C; }
        .usage-panel summary { color: #EDEDF5; font-size: 14px; font-weight: 650; cursor: pointer; }
        .usage-progress { color: #8A8DA6; font-size: 12px; }
        .usage-controls { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 14px; }
        .usage-controls > div { display: flex; gap: 8px; }
        .section-guide-intro { margin: 0 0 16px; color: #D4D3E0; font-size: 13px; line-height: 1.7; }
        .section-guide-tabs[hidden], .section-guide-controls[hidden] { display: none; }
        .section-guide-tabs { flex-wrap: nowrap; }
        .section-guide-panel { min-width: 0; }
        .section-guide-panel[hidden] { display: none; }
        .section-guide-panel > :first-child { margin-top: 0; }
        .section-guide-panel table { display: block; max-width: 100%; overflow-x: auto; }
        @media (max-width: 850px) { .docs-layout { grid-template-columns: 1fr; } .docs-index { position: static; max-height: none; } }
        @media (max-width: 700px) { .usage-guide .usage-step-nav { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    </style>

    <div class="page-head">
        <div><p class="eyebrow">Dokumentasi Proyek</p><h1>{{ $document['title'] }}</h1></div>
        <a class="button" href="{{ route('documentation.index') }}">Semua dokumentasi</a>
    </div>

    <div class="docs-layout">
        <aside class="panel docs-index" aria-label="Kategori dokumentasi">
            <h2>Kategori fitur</h2>
            @foreach ($groups as $category => $group)
                <details class="docs-category" @if ($category === $activeCategory) open @endif>
                    <summary>{{ $category }}</summary>
                @foreach ($group['documents'] as $item)
                    <a href="{{ route('documentation.show', $item['slug']) }}" @class(['active' => $item['slug'] === $document['slug']])>{{ $item['title'] }}</a>
                @endforeach
                </details>
            @endforeach
        </aside>

        <article class="panel docs-article">
            @if ($document['slug'] === 'admin-management-usage')
                @include('documentation.admin-management-usage')
            @elseif (in_array($document['slug'], ['product-management-usage', 'product-category-management-usage', 'customer-management-usage', 'cart-management-usage', 'orders-management-usage', 'dashboard-features-usage'], true))
                <div class="usage-guide" data-section-guide>
                    <p class="eyebrow">Panduan Interaktif · {{ $activeCategory }}</p>
                    <p class="section-guide-intro">Bagian panduan ditampilkan satu per satu agar langkah kerja dan validasi lebih mudah diikuti. Pilih topik, atau gunakan tombol langkah sebelumnya dan berikutnya.</p>
                    <div data-section-guide-intro></div>
                    <div class="usage-step-nav section-guide-tabs" role="tablist" aria-label="Bagian panduan {{ $activeCategory }}" data-section-guide-tabs hidden></div>
                    <div data-section-guide-panels></div>
                    <div class="usage-controls section-guide-controls" data-section-guide-controls hidden>
                        <span class="usage-progress" data-section-guide-progress aria-live="polite"></span>
                        <div><button class="button" type="button" data-section-guide-previous disabled>Sebelumnya</button><button class="button primary" type="button" data-section-guide-next>Berikutnya</button></div>
                    </div>
                    <div data-section-guide-content>
                        {!! $markdownHtml !!}
                    </div>
                </div>
            @else
                {!! $markdownHtml !!}
            @endif
        </article>
    </div>

    @if ($document['slug'] === 'admin-management-usage')
        <script>
            (() => {
                const guide = document.querySelector('[data-usage-guide]');
                if (!guide) return;
                const buttons = [...guide.querySelectorAll('[data-usage-step]')];
                const panels = [...guide.querySelectorAll('[data-usage-panel]')];
                let current = 0;
                const render = (index) => {
                    current = Math.max(0, Math.min(index, panels.length - 1));
                    buttons.forEach((button, i) => {
                        button.setAttribute('aria-selected', String(i === current));
                        if (i === current) button.setAttribute('aria-current', 'step');
                        else button.removeAttribute('aria-current');
                    });
                    panels.forEach((panel, i) => panel.hidden = i !== current);
                    guide.querySelector('[data-usage-progress]').textContent = `Langkah ${current + 1} dari ${panels.length}`;
                    guide.querySelector('[data-usage-previous]').disabled = current === 0;
                    guide.querySelector('[data-usage-next]').textContent = current === panels.length - 1 ? 'Ulangi panduan' : 'Langkah berikutnya';
                };
                buttons.forEach((button, index) => button.addEventListener('click', () => render(index)));
                guide.querySelector('[data-usage-previous]').addEventListener('click', () => render(current - 1));
                guide.querySelector('[data-usage-next]').addEventListener('click', () => render(current === panels.length - 1 ? 0 : current + 1));
                guide.addEventListener('keydown', (event) => {
                    if (!['ArrowRight', 'ArrowLeft'].includes(event.key) || !event.target.matches('[data-usage-step]')) return;
                    event.preventDefault();
                    const next = (current + (event.key === 'ArrowRight' ? 1 : panels.length - 1)) % panels.length;
                    buttons[next].focus();
                    render(next);
                });
            })();
        </script>
    @endif
    @if (in_array($document['slug'], ['product-management-usage', 'product-category-management-usage', 'customer-management-usage', 'cart-management-usage', 'orders-management-usage', 'dashboard-features-usage'], true))
        <script>
            (() => {
                const guide = document.querySelector('[data-section-guide]');
                const content = guide?.querySelector('[data-section-guide-content]');
                if (!guide || !content) return;

                const nodes = [...content.childNodes];
                const sectionStarts = [];
                nodes.forEach((node, index) => {
                    if (node.nodeType === Node.ELEMENT_NODE && node.tagName === 'H2') sectionStarts.push(index);
                });
                if (!sectionStarts.length) return;

                const intro = guide.querySelector('[data-section-guide-intro]');
                const tabs = guide.querySelector('[data-section-guide-tabs]');
                const panels = guide.querySelector('[data-section-guide-panels]');
                const sectionNodes = [];
                nodes.slice(0, sectionStarts[0]).forEach((node) => intro.append(node));
                sectionStarts.forEach((start, index) => {
                    const end = sectionStarts[index + 1] ?? nodes.length;
                    sectionNodes.push(nodes.slice(start, end));
                });

                let current = 0;
                sectionNodes.forEach((section, index) => {
                    const heading = section.find((node) => node.nodeType === Node.ELEMENT_NODE && node.tagName === 'H2');
                    const label = heading.textContent.trim();
                    const button = document.createElement('button');
                    const panel = document.createElement('section');
                    button.className = 'usage-step-button';
                    button.type = 'button';
                    button.setAttribute('role', 'tab');
                    button.id = `section-guide-tab-${index + 1}`;
                    button.setAttribute('aria-selected', 'false');
                    button.setAttribute('aria-controls', `section-guide-panel-${index + 1}`);
                    button.dataset.sectionGuideTab = '';
                    const number = document.createElement('span');
                    number.textContent = `BAGIAN ${String(index + 1).padStart(2, '0')}`;
                    button.append(number, document.createTextNode(label));
                    button.addEventListener('click', () => render(index));

                    panel.className = 'section-guide-panel';
                    panel.id = `section-guide-panel-${index + 1}`;
                    panel.setAttribute('role', 'tabpanel');
                    panel.setAttribute('aria-labelledby', button.id);
                    panel.tabIndex = 0;
                    panel.hidden = true;
                    section.forEach((node) => panel.append(node));
                    tabs.append(button);
                    panels.append(panel);
                });
                content.remove();
                tabs.hidden = false;
                guide.querySelector('[data-section-guide-controls]').hidden = false;

                const buttons = [...tabs.querySelectorAll('[data-section-guide-tab]')];
                const allPanels = [...panels.querySelectorAll('.section-guide-panel')];
                const render = (index) => {
                    current = Math.max(0, Math.min(index, allPanels.length - 1));
                    buttons.forEach((button, i) => {
                        button.setAttribute('aria-selected', String(i === current));
                        if (i === current) button.setAttribute('aria-current', 'step');
                        else button.removeAttribute('aria-current');
                    });
                    allPanels.forEach((panel, i) => panel.hidden = i !== current);
                    guide.querySelector('[data-section-guide-progress]').textContent = `Bagian ${current + 1} dari ${allPanels.length}`;
                    guide.querySelector('[data-section-guide-previous]').disabled = current === 0;
                    guide.querySelector('[data-section-guide-next]').textContent = current === allPanels.length - 1 ? 'Kembali ke awal' : 'Berikutnya';
                };
                guide.querySelector('[data-section-guide-previous]').addEventListener('click', () => render(current - 1));
                guide.querySelector('[data-section-guide-next]').addEventListener('click', () => render(current === allPanels.length - 1 ? 0 : current + 1));
                tabs.addEventListener('keydown', (event) => {
                    if (!['ArrowRight', 'ArrowLeft'].includes(event.key) || !event.target.matches('[data-section-guide-tab]')) return;
                    event.preventDefault();
                    const next = (current + (event.key === 'ArrowRight' ? 1 : allPanels.length - 1)) % allPanels.length;
                    buttons[next].focus();
                    render(next);
                });
                render(0);
            })();
        </script>
    @endif
@endsection

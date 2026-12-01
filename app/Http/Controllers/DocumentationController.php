<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentationController extends Controller
{
    /** @return array<string, array{description: string, documents: array<int, array{slug: string, title: string, file: string}>}> */
    private function groups(): array
    {
        return [
            'General' => [
                'description' => 'Dokumentasi umum dan requirement proyek.',
                'documents' => [
                    ['slug' => 'project-requirements', 'title' => 'Project Requirements', 'file' => 'project-requirements.md'],
                ],
            ],
            'Authentication dan Authorization' => [
                'description' => 'Login, session, role, permission, dan keamanan akses.',
                'documents' => [
                    ['slug' => 'authentication-authorization-requirements', 'title' => 'Requirements', 'file' => 'authentication-authorization-requirements.md'],
                    ['slug' => 'authentication-authorization-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'authentication-authorization-technical.md'],
                ],
            ],
            'Admin Management' => [
                'description' => 'Pengelolaan akun admin dan akses dashboard.',
                'documents' => [
                    ['slug' => 'admin-management-requirements', 'title' => 'Requirements', 'file' => 'admin-management-requirements.md'],
                    ['slug' => 'admin-management-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'admin-management-technical.md'],
                ],
            ],
            'Product Management' => [
                'description' => 'Katalog produk, stok, media, import, dan export.',
                'documents' => [
                    ['slug' => 'product-management-requirements', 'title' => 'Requirements', 'file' => 'product-management-requirements.md'],
                    ['slug' => 'product-management-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'product-management-technical.md'],
                ],
            ],
            'Product Category Management' => [
                'description' => 'Hierarki kategori dan relasi kategori dengan produk.',
                'documents' => [
                    ['slug' => 'product-category-management-requirements', 'title' => 'Requirements', 'file' => 'product-category-management-requirements.md'],
                    ['slug' => 'product-category-management-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'product-category-management-technical.md'],
                ],
            ],
            'Customer Management' => [
                'description' => 'Data kontak customer dan riwayat transaksi.',
                'documents' => [
                    ['slug' => 'customer-management-requirements', 'title' => 'Requirements', 'file' => 'customer-management-requirements.md'],
                    ['slug' => 'customer-management-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'customer-management-technical.md'],
                ],
            ],
            'Cart Management' => [
                'description' => 'Cart, item, perhitungan harga, checkout, dan audit.',
                'documents' => [
                    ['slug' => 'cart-management-requirements', 'title' => 'Requirements', 'file' => 'cart-management-requirements.md'],
                    ['slug' => 'cart-management-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'cart-management-technical.md'],
                ],
            ],
            'Orders Management' => [
                'description' => 'Checkout, lifecycle order, pembayaran, invoice, dan audit.',
                'documents' => [
                    ['slug' => 'orders-management-requirements', 'title' => 'Requirements', 'file' => 'orders-management-requirements.md'],
                    ['slug' => 'orders-management-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'orders-management-technical.md'],
                ],
            ],
            'Dashboard Features' => [
                'description' => 'Kartu ringkasan, filter, dan analitik dashboard.',
                'documents' => [
                    ['slug' => 'dashboard-features-requirements', 'title' => 'Requirements', 'file' => 'dashboard-features-requirements.md'],
                    ['slug' => 'dashboard-features-technical', 'title' => 'Dokumentasi Teknis', 'file' => 'dashboard-features-technical.md'],
                ],
            ],
        ];
    }

    public function index(): View
    {
        return view('documentation.index', ['groups' => $this->groups()]);
    }

    public function show(string $slug): View
    {
        $groups = $this->groups();
        $documents = collect($groups)->flatMap(fn (array $group) => $group['documents']);
        $document = $documents->firstWhere('slug', $slug);
        abort_unless($document, 404);
        $activeCategory = collect($groups)
            ->filter(fn (array $group) => collect($group['documents'])->contains('slug', $slug))
            ->keys()
            ->first();

        $markdown = file_get_contents(base_path('docs/'.$document['file']));
        abort_if($markdown === false, 404);

        $filenameToSlug = $documents->mapWithKeys(fn (array $item) => [$item['file'] => $item['slug']]);
        $markdown = preg_replace_callback('/\]\(([^)\s]+\.md)(#[^)]+)?\)/', function (array $matches) use ($filenameToSlug): string {
            $filename = basename($matches[1]);
            $targetSlug = $filenameToSlug->get($filename);

            if (! $targetSlug) {
                return $matches[0];
            }

            return ']('.route('documentation.show', $targetSlug).($matches[2] ?? '').')';
        }, $markdown) ?? $markdown;

        return view('documentation.show', [
            'groups' => $groups,
            'document' => $document,
            'activeCategory' => $activeCategory,
            'markdownHtml' => Str::markdown($markdown, ['html_input' => 'escape', 'allow_unsafe_links' => false]),
        ]);
    }
}

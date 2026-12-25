<?php

namespace Tests\Feature;

use App\Models\Sach;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleBooksLookupTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_preview_google_books_results_without_changing_the_book(): void
    {
        config(['services.google_books.key' => 'test-google-books-key']);
        Http::fake([
            'https://www.googleapis.com/books/v1/volumes*' => Http::response([
                'items' => [[
                    'volumeInfo' => [
                        'title' => 'Correct Book Title',
                        'authors' => ['Example Author'],
                        'publisher' => 'Example Publisher',
                        'publishedDate' => '2024',
                        'industryIdentifiers' => [
                            ['type' => 'ISBN_13', 'identifier' => '9781234567890'],
                        ],
                        'imageLinks' => [
                            'thumbnail' => 'http://books.google.com/books/content?id=example',
                        ],
                        'previewLink' => 'http://books.google.com/books?id=example',
                    ],
                ]],
            ]),
        ]);

        $admin = User::create([
            'Username' => 'google-books-admin-test',
            'PassWord' => 'test-password',
            'VaiTro' => 'admin',
        ]);
        $book = Sach::create([
            'TenSach' => 'Old or incomplete title',
            'AnhBia' => '/assets/covers/book-42.svg',
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.books.googleBooks', [
                'id' => $book->MaSach,
                'q' => 'Example Book',
                'author' => 'Example Author',
            ]))
            ->assertOk()
            ->assertJsonPath('results.0.title', 'Correct Book Title')
            ->assertJsonPath('results.0.isbn_13', '9781234567890')
            ->assertJsonPath('results.0.thumbnail_url', 'https://books.google.com/books/content?id=example')
            ->assertJsonPath('results.0.preview_url', 'https://books.google.com/books?id=example');

        Http::assertSent(function (ClientRequest $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['key'] ?? null) === 'test-google-books-key'
                && ($query['q'] ?? null) === 'intitle:"Example Book" inauthor:"Example Author"';
        });

        $this->assertDatabaseHas('sach', [
            'MaSach' => $book->MaSach,
            'TenSach' => 'Old or incomplete title',
            'AnhBia' => '/assets/covers/book-42.svg',
        ]);
    }

    public function test_search_requires_a_google_books_api_key(): void
    {
        config(['services.google_books.key' => null]);
        Http::fake();

        $admin = User::create([
            'Username' => 'google-books-admin-no-key',
            'PassWord' => 'test-password',
            'VaiTro' => 'admin',
        ]);
        $book = Sach::create(['TenSach' => 'Example Book']);

        $this->actingAs($admin)
            ->getJson(route('admin.books.googleBooks', [
                'id' => $book->MaSach,
                'q' => 'Example Book',
            ]))
            ->assertStatus(503)
            ->assertJsonPath('message', 'Chưa cấu hình GOOGLE_BOOKS_API_KEY trên máy chủ.');

        Http::assertNothingSent();
    }
}

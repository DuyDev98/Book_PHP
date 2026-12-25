<?php

namespace Tests\Feature;

use App\Models\Sach;
use Tests\TestCase;

class HomePageCoverTest extends TestCase
{
    public function test_invalid_book_cover_markup_uses_static_placeholder(): void
    {
        $book = new Sach(['AnhBia' => '<script>alert(1)</script>']);

        $this->assertStringEndsWith('/assets/covers/book-placeholder.svg', $book->anh_bia_url);
    }

    public function test_blank_cover_uses_a_mockup_and_enables_title_overlay(): void
    {
        $book = new Sach(['AnhBia' => null]);

        $this->assertStringEndsWith('/images/covers/literature.svg', $book->anh_bia_url);
        $this->assertTrue($book->uses_cover_mockup);
    }

    public function test_uploaded_cover_does_not_get_mockup_text_overlay(): void
    {
        $book = new Sach(['AnhBia' => 'https://cdn.example.test/book.jpg']);

        $this->assertSame('https://cdn.example.test/book.jpg', $book->anh_bia_url);
        $this->assertFalse($book->uses_cover_mockup);
    }
}

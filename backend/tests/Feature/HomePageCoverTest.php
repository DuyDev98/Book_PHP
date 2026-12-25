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
}

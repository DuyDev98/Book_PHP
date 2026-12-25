<?php

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\Sach;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackfillBookCoverMockupsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_command_updates_generated_covers_and_preserves_custom_urls(): void
    {
        $category = DanhMuc::create(['TenDanhMuc' => 'Lập Trình Phần Mềm']);
        $generatedCover = Sach::create([
            'TenSach' => 'Generated sample',
            'AnhBia' => '/assets/covers/book-42.svg',
            'MaDanhMuc' => $category->MaDanhMuc,
        ]);
        $customUrl = 'https://cdn.example.test/custom-book.jpg';
        $customCover = Sach::create([
            'TenSach' => 'Custom sample',
            'AnhBia' => $customUrl,
        ]);

        $this->artisan('books:backfill-cover-mockups')
            ->assertExitCode(0);

        $this->assertSame('images/covers/technology.svg', $generatedCover->fresh()->AnhBia);
        $this->assertSame($customUrl, $customCover->fresh()->AnhBia);
    }

    public function test_dry_run_does_not_change_cover_paths(): void
    {
        $book = Sach::create([
            'TenSach' => 'Dry run sample',
            'AnhBia' => '/assets/covers/book-43.svg',
        ]);

        $this->artisan('books:backfill-cover-mockups', ['--dry-run' => true])
            ->assertExitCode(0);

        $this->assertSame('/assets/covers/book-43.svg', $book->fresh()->AnhBia);
    }
}

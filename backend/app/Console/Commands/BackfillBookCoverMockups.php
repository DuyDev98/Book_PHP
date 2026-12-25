<?php

namespace App\Console\Commands;

use App\Models\Sach;
use App\Support\BookCoverMockup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class BackfillBookCoverMockups extends Command
{
    protected $signature = 'books:backfill-cover-mockups
        {--dry-run : Show the paths without changing the database}
        {--all : Replace custom covers as well as generated covers}
        {--force : Skip the production confirmation prompt}';

    protected $description = 'Point generated book covers to local category mockups';

    public function handle(): int
    {
        foreach (BookCoverMockup::availablePaths() as $path) {
            if (! File::isFile(public_path($path))) {
                $this->error("Required cover mockup is missing: {$path}");

                return self::FAILURE;
            }
        }

        $dryRun = (bool) $this->option('dry-run');
        $replaceAll = (bool) $this->option('all');

        if (! $dryRun && app()->environment('production') && ! $this->option('force')) {
            if (! $this->confirm('Update book cover paths in the production database?')) {
                $this->comment('No book covers were changed.');

                return self::SUCCESS;
            }
        }

        $updated = 0;
        $skipped = 0;
        $processBooks = function () use ($dryRun, $replaceAll, &$updated, &$skipped): void {
            Sach::query()
                ->with('danhMuc')
                ->chunkById(100, function ($books) use ($dryRun, $replaceAll, &$updated, &$skipped): void {
                    foreach ($books as $book) {
                        if (! $replaceAll && ! BookCoverMockup::shouldBackfill($book->AnhBia)) {
                            $skipped++;

                            continue;
                        }

                        $path = BookCoverMockup::pathForCategory($book->danhMuc?->TenDanhMuc);
                        if ($book->AnhBia === $path) {
                            $skipped++;

                            continue;
                        }

                        if (! $dryRun) {
                            $book->AnhBia = $path;
                            $book->save();
                        }

                        $updated++;
                    }
                }, 'MaSach', 'MaSach');
        };

        if ($dryRun) {
            $processBooks();
            $this->info("Dry run: {$updated} covers would be updated; {$skipped} custom or unchanged covers would be skipped.");

            return self::SUCCESS;
        }

        DB::transaction($processBooks);
        $this->info("Updated {$updated} book covers; skipped {$skipped} custom or unchanged covers.");

        return self::SUCCESS;
    }
}

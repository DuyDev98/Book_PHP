<?php

namespace Database\Seeders;

use App\Models\Sach;
use Illuminate\Database\Seeder;

class RealBookDeploySeeder extends Seeder
{
    public function run(): void
    {
        $manifestPath = database_path('real-book-cover-manifest.json');

        if (! is_file($manifestPath)) {
            $this->command?->error('Missing real-book-cover-manifest.json');
            return;
        }

        $manifest = json_decode(file_get_contents($manifestPath), true);

        if (! is_array($manifest)) {
            $this->command?->error('Invalid real-book-cover-manifest.json');
            return;
        }

        $updated = 0;
        $missing = 0;

        foreach ($manifest as $item) {
            $book = Sach::find($item['MaSach'] ?? null);
            if (! $book) {
                $missing++;
                continue;
            }

            $book->TenSach = (string) $item['TenSach'];
            $book->AnhBia = (string) $item['AnhBia'];
            $book->save();
            $updated++;
        }

        $this->command?->info("Updated {$updated} real books; {$missing} IDs were missing.");
    }
}

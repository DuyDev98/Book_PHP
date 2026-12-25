<?php

namespace App\Support;

final class BookCoverMockup
{
    private const THEMES = [
        'business',
        'children',
        'history',
        'literature',
        'science',
        'technology',
    ];

    public static function pathForCategory(?string $category): string
    {
        $category = mb_strtolower($category ?? '', 'UTF-8');

        if (str_contains($category, 'thiếu nhi') || str_contains($category, 'manga')) {
            $theme = 'children';
        } elseif (str_contains($category, 'lịch sử')
            || str_contains($category, 'du ký')
            || str_contains($category, 'văn hóa')) {
            $theme = 'history';
        } elseif (str_contains($category, 'khoa học')
            || str_contains($category, 'tâm lý')
            || str_contains($category, 'vũ trụ')
            || str_contains($category, 'ai &')) {
            $theme = 'science';
        } elseif (str_contains($category, 'lập trình')
            || str_contains($category, 'công nghệ')
            || str_contains($category, 'devops')) {
            $theme = 'technology';
        } elseif (str_contains($category, 'kinh tế')
            || str_contains($category, 'tài chính')
            || str_contains($category, 'khởi nghiệp')
            || str_contains($category, 'marketing')) {
            $theme = 'business';
        } else {
            $theme = 'literature';
        }

        return "images/covers/{$theme}.svg";
    }

    public static function isMockupPath(?string $path): bool
    {
        $path = ltrim(trim((string) $path), '/');

        return in_array($path, self::availablePaths(), true);
    }

    public static function shouldBackfill(?string $path): bool
    {
        $path = ltrim(trim((string) $path), '/');

        return $path === ''
            || self::isMockupPath($path)
            || preg_match('~^(?:assets/covers|images/covers)/(?:book-\d+|book-placeholder)\.svg$~i', $path) === 1;
    }

    public static function availablePaths(): array
    {
        return array_map(
            static fn (string $theme): string => "images/covers/{$theme}.svg",
            self::THEMES
        );
    }
}

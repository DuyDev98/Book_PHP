@php($authorName = $book->tacGia->TenTG ?? 'Nhiều tác giả')
<div class="book-cover-frame {{ $variantClass ?? '' }} {{ $book->uses_cover_mockup ? 'book-cover-frame--mockup' : '' }}"
     style="--book-cover-height: {{ $height ?? 260 }}px;">
    <img src="{{ $book->anh_bia_url }}"
         data-fallback="{{ asset('assets/covers/book-placeholder.svg') }}"
         onerror="this.onerror=null;this.src=this.dataset.fallback;"
         class="book-cover-frame__image"
         alt="{{ $book->TenSach }} - {{ $authorName }}">
    @if($book->uses_cover_mockup)
        <div class="book-cover-frame__copy">
            <span class="book-cover-frame__author">{{ $authorName }}</span>
            <p class="book-cover-frame__title">{{ $book->TenSach }}</p>
        </div>
    @endif
</div>

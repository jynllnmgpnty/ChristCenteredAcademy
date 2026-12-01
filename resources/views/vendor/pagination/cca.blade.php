@if ($paginator->hasPages())
<nav aria-label="Pagination" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin: 0; width: 100%;">

    {{-- Result summary --}}
    <p style="margin: 0; font-size: 0.82rem; color: #64748b; font-weight: 500;">
        Showing <strong style="color: #07095a; font-weight: 800;">{{ $paginator->firstItem() }}</strong>
        to <strong style="color: #07095a; font-weight: 800;">{{ $paginator->lastItem() }}</strong>
        of <strong style="color: #07095a; font-weight: 800;">{{ $paginator->total() }}</strong> entries
    </p>

    {{-- Page links --}}
    <div style="display: inline-flex; align-items: center; gap: 5px; flex-wrap: wrap;">

        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #cbd5e1; cursor: not-allowed; font-size: 0.95rem; user-select: none;" aria-disabled="true" aria-label="Previous">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #07095a; text-decoration: none; font-size: 0.95rem; transition: all 0.2s;" onmouseover="this.style.borderColor='#143a91';this.style.background='#f0f4ff';" onmouseout="this.style.borderColor='#cbd5e1';this.style.background='#ffffff';" rel="prev" aria-label="Previous">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
            </a>
        @endif

        {{-- Pagination Elements --}}
        @if(isset($elements))
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span style="display: inline-flex; align-items: center; justify-content: center; width: 30px; height: 34px; color: #94a3b8; font-size: 0.85rem; font-weight: 700; user-select: none;">
                        {{ $element }}
                    </span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span style="display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 8px; border-radius: 8px; background: linear-gradient(135deg, #07095a 0%, #143a91 100%); border: 1.5px solid #ffde1b; color: #ffffff; font-size: 0.82rem; font-weight: 800; box-shadow: 0 2px 8px rgba(7, 9, 90, 0.25);" aria-current="page">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" style="display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 8px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #07095a; text-decoration: none; font-size: 0.82rem; font-weight: 700; transition: all 0.2s;" onmouseover="this.style.borderColor='#143a91';this.style.background='#f0f4ff';" onmouseout="this.style.borderColor='#cbd5e1';this.style.background='#ffffff';">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        @endif

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid #cbd5e1; background: #ffffff; color: #07095a; text-decoration: none; font-size: 0.95rem; transition: all 0.2s;" onmouseover="this.style.borderColor='#143a91';this.style.background='#f0f4ff';" onmouseout="this.style.borderColor='#cbd5e1';this.style.background='#ffffff';" rel="next" aria-label="Next">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </a>
        @else
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 8px; border: 1.5px solid #e2e8f0; background: #f8fafc; color: #cbd5e1; cursor: not-allowed; font-size: 0.95rem; user-select: none;" aria-disabled="true" aria-label="Next">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
            </span>
        @endif

    </div>
</nav>
@endif

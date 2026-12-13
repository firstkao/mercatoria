{{-- Pagination panel admin (Operate): ringkas, berjendela, tersegmentasi.
    Dipakai lewat $paginator->links('pagination::admin-pager') di semua index admin.
    Gaya hidup di admin/layouts/admin.blade.php (blok .admin-pager). --}}
@if ($paginator->hasPages())
    <nav class="admin-pager" role="navigation" aria-label="{{ __('Pagination Navigation') }}">
        <p class="admin-pager__summary">
            @if ($paginator->firstItem())
                {!! __('Showing') !!}
                <strong>{{ $paginator->firstItem() }}</strong>
                {!! __('to') !!}
                <strong>{{ $paginator->lastItem() }}</strong>
                {!! __('of') !!}
                <strong>{{ $paginator->total() }}</strong>
                {!! __('results') !!}
            @endif
        </p>

        <div class="admin-pager__nav">
            @if ($paginator->onFirstPage())
                <span class="admin-pager__btn admin-pager__btn--icon" aria-disabled="true" aria-label="{{ __('pagination.previous') }}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3 5.5 8 10 13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            @else
                <a class="admin-pager__btn admin-pager__btn--icon" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('pagination.previous') }}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M10 3 5.5 8 10 13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="admin-pager__gap" aria-hidden="true">{{ $element }}</span>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="admin-pager__btn" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="admin-pager__btn" href="{{ $url }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="admin-pager__btn admin-pager__btn--icon" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('pagination.next') }}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l4.5 5L6 13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </a>
            @else
                <span class="admin-pager__btn admin-pager__btn--icon" aria-disabled="true" aria-label="{{ __('pagination.next') }}">
                    <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M6 3l4.5 5L6 13" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
            @endif
        </div>
    </nav>
@endif

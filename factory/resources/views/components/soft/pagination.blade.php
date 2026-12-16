@props([
    'paginator',
    'perPageParam' => 'per_page',
    'options' => [10, 25, 50],
])

@php
    $total = $paginator->total();
    $currentPage = $paginator->currentPage();
    $lastPage = max(1, $paginator->lastPage());
    $perPage = $paginator->perPage();
    $pageName = $paginator->getPageName();
    $queryWithoutPage = collect(request()->query())->except([$pageName])->all();

    // Build numbered page sequence with ellipses
    $window = [];
    if ($lastPage <= 7) {
        $window = range(1, $lastPage);
    } else {
        $window = [1];
        $start = max(2, $currentPage - 1);
        $end = min($lastPage - 1, $currentPage + 1);
        if ($start > 2) {
            $window[] = '...';
        }
        for ($i = $start; $i <= $end; $i++) {
            $window[] = $i;
        }
        if ($end < $lastPage - 1) {
            $window[] = '...';
        }
        $window[] = $lastPage;
    }
@endphp

@if($total > 0)
<div class="soft-pagination-bar">
    {{-- Desktop Pagination (>= 640px) --}}
    <div class="soft-pagination-desktop">
        <div class="soft-pagination-meta">
            <span class="tabular-nums">
                Showing <strong>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong> of <strong>{{ $total }}</strong>
            </span>
            <form method="get" action="{{ url()->current() }}" class="soft-perpage-form">
                @foreach($queryWithoutPage as $qKey => $qVal)
                    @if($qKey !== $perPageParam)
                        @if(is_array($qVal))
                            @foreach($qVal as $nestedKey => $nestedVal)
                                <input type="hidden" name="{{ $qKey }}[{{ $nestedKey }}]" value="{{ $nestedVal }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endif
                @endforeach
                <label class="soft-perpage-label">
                    <span>Rows per page</span>
                    <select name="{{ $perPageParam }}" class="form-select form-select-sm soft-perpage-select tabular-nums" onchange="this.form.submit()" aria-label="Rows per page">
                        @foreach($options as $opt)
                            <option value="{{ $opt }}" @selected($perPage === (int) $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        </div>

        @if($lastPage > 1)
            <nav class="soft-page-nav" aria-label="Pagination">
                @if($paginator->onFirstPage())
                    <span class="soft-page-btn is-disabled" aria-disabled="true"><i class="bi bi-chevron-left"></i><span>Previous</span></span>
                @else
                    <a class="soft-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left"></i><span>Previous</span></a>
                @endif

                <div class="soft-page-numbers">
                    @foreach($window as $item)
                        @if($item === '...')
                            <span class="soft-page-ellipsis" aria-hidden="true">…</span>
                        @elseif($item === $currentPage)
                            <span class="soft-page-num is-active tabular-nums" aria-current="page">{{ $item }}</span>
                        @else
                            <a class="soft-page-num tabular-nums" href="{{ $paginator->url($item) }}">{{ $item }}</a>
                        @endif
                    @endforeach
                </div>

                @if($paginator->hasMorePages())
                    <a class="soft-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next"><span>Next</span><i class="bi bi-chevron-right"></i></a>
                @else
                    <span class="soft-page-btn is-disabled" aria-disabled="true"><span>Next</span><i class="bi bi-chevron-right"></i></span>
                @endif
            </nav>
        @endif
    </div>

    {{-- Mobile Pagination (< 640px) --}}
    <div class="soft-pagination-mobile">
        <div class="soft-pagination-mobile-top">
            <span class="tabular-nums small" style="color: var(--soft-muted)">
                Showing <strong style="color: var(--soft-ink)">{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }}</strong> of <strong style="color: var(--soft-ink)">{{ $total }}</strong>
            </span>
            <form method="get" action="{{ url()->current() }}" class="soft-perpage-form">
                @foreach($queryWithoutPage as $qKey => $qVal)
                    @if($qKey !== $perPageParam)
                        @if(is_array($qVal))
                            @foreach($qVal as $nestedKey => $nestedVal)
                                <input type="hidden" name="{{ $qKey }}[{{ $nestedKey }}]" value="{{ $nestedVal }}">
                            @endforeach
                        @else
                            <input type="hidden" name="{{ $qKey }}" value="{{ $qVal }}">
                        @endif
                    @endif
                @endforeach
                <label class="soft-perpage-label">
                    <span>Rows</span>
                    <select name="{{ $perPageParam }}" class="form-select form-select-sm soft-perpage-select tabular-nums" onchange="this.form.submit()" aria-label="Rows per page">
                        @foreach($options as $opt)
                            <option value="{{ $opt }}" @selected($perPage === (int) $opt)>{{ $opt }}</option>
                        @endforeach
                    </select>
                </label>
            </form>
        </div>
        @if($lastPage > 1)
            <div class="soft-pagination-mobile-nav">
                @if($paginator->onFirstPage())
                    <span class="btn btn-outline-secondary soft-mobile-page-btn disabled" aria-disabled="true">Previous</span>
                @else
                    <a class="btn btn-outline-secondary soft-mobile-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
                @endif

                <span class="soft-mobile-page-status tabular-nums">Page {{ $currentPage }} of {{ $lastPage }}</span>

                @if($paginator->hasMorePages())
                    <a class="btn btn-outline-secondary soft-mobile-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
                @else
                    <span class="btn btn-outline-secondary soft-mobile-page-btn disabled" aria-disabled="true">Next</span>
                @endif
            </div>
        @endif
    </div>
</div>
@endif

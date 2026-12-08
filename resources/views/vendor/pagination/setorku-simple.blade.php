@if ($paginator->hasPages())
    <nav class="sk-pagination" role="navigation" aria-label="{{ __('app.pagination.label') }}">
        <ul class="pagination mb-0">
            @if ($paginator->onFirstPage())
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link">&lsaquo; {{ __('app.pagination.prev_short') }}</span>
                </li>
            @else
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; {{ __('app.pagination.prev_short') }}</a>
                </li>
            @endif

            @if ($paginator->hasMorePages())
                <li class="page-item">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('app.pagination.next_short') }} &rsaquo;</a>
                </li>
            @else
                <li class="page-item disabled" aria-disabled="true">
                    <span class="page-link">{{ __('app.pagination.next_short') }} &rsaquo;</span>
                </li>
            @endif
        </ul>
    </nav>
@endif

@props([
    'id' => null,
    'columns' => [],
    'rows' => null,
    'searchable' => true,
    'searchAction' => null,
    'searchName' => 'search',
    'searchValue' => null,
    'searchPlaceholder' => 'Search records...',
    'emptyTitle' => 'No records found',
    'emptyMessage' => 'There are no items matching your current criteria.',
    'emptyIcon' => 'bi-inbox',
    'pagination' => null,
    'tbodyPoll' => false,
])

@php
    $tableId = $id ?? 'sc-table-' . substr(md5((string) json_encode($columns) . $searchPlaceholder), 0, 8);
    $resolvedSearchValue = $searchValue ?? request()->query($searchName, '');
    $resolvedPaginator = $pagination ?? ($rows instanceof \Illuminate\Contracts\Pagination\Paginator ? $rows : null);

    $hasRows = true;
    if ($rows instanceof \Illuminate\Contracts\Pagination\Paginator) {
        $hasRows = $rows->count() > 0;
    } elseif ($rows instanceof \Illuminate\Support\Collection) {
        $hasRows = $rows->isNotEmpty();
    } elseif (is_array($rows)) {
        $hasRows = count($rows) > 0;
    }

    $colSpan = max(1, count($columns));
@endphp

<div {{ $attributes->merge(['class' => 'sc-card']) }}>
    @if ($searchable || isset($filters) || isset($toolbarActions))
        <div class="sc-table-toolbar no-print">
            @if ($searchable)
                @if ($searchAction)
                    <form method="GET" action="{{ $searchAction }}" class="sc-table-search">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </span>
                            <input
                                type="search"
                                name="{{ $searchName }}"
                                value="{{ $resolvedSearchValue }}"
                                class="form-control border-start-0"
                                placeholder="{{ $searchPlaceholder }}"
                                aria-label="{{ $searchPlaceholder }}"
                            >
                            @if ($resolvedSearchValue !== '')
                                <a href="{{ $searchAction }}" class="btn btn-outline-secondary" title="Clear search">
                                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>
                    </form>
                @else
                    <div class="sc-table-search">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0 text-muted">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </span>
                            <input
                                type="search"
                                class="form-control border-start-0"
                                placeholder="{{ $searchPlaceholder }}"
                                aria-label="{{ $searchPlaceholder }}"
                                data-sc-table-search="{{ $tableId }}"
                            >
                        </div>
                    </div>
                @endif
            @endif

            @if (isset($filters) || isset($toolbarActions))
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    @isset($filters)
                        {{ $filters }}
                    @endisset
                    @isset($toolbarActions)
                        {{ $toolbarActions }}
                    @endisset
                </div>
            @endif
        </div>
    @endif

    <div class="table-responsive">
        <table id="{{ $tableId }}" class="table sc-table align-middle">
            @if (count($columns) > 0)
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            @php
                                $colLabel = is_array($column) ? ($column['label'] ?? '') : $column;
                                $colClass = is_array($column) ? ($column['class'] ?? '') : '';
                            @endphp
                            <th scope="col" class="{{ $colClass }}">{{ $colLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
            @elseif (isset($head))
                <thead>
                    {{ $head }}
                </thead>
            @endif

            <tbody @if($tbodyPoll) data-sc-poll-tbody @endif>
                @if ($hasRows && trim((string) $slot) !== '')
                    {{ $slot }}

                    @if (! $searchAction)
                        <tr class="d-none" data-sc-empty-filter-row>
                            <td colspan="{{ $colSpan }}">
                                <div class="sc-table-empty">
                                    <div class="sc-table-empty-icon">
                                        <i class="bi {{ $emptyIcon }}" aria-hidden="true"></i>
                                    </div>
                                    <div class="fw-semibold text-dark mb-1">{{ $emptyTitle }}</div>
                                    <div class="text-muted small">{{ $emptyMessage }}</div>
                                </div>
                            </td>
                        </tr>
                    @endif
                @else
                    <tr>
                        <td colspan="{{ $colSpan }}">
                            <div class="sc-table-empty">
                                <div class="sc-table-empty-icon">
                                    <i class="bi {{ $emptyIcon }}" aria-hidden="true"></i>
                                </div>
                                <div class="fw-semibold text-dark mb-1">{{ $emptyTitle }}</div>
                                <div class="text-muted small mb-3">{{ $emptyMessage }}</div>
                                @isset($emptyAction)
                                    <div>{{ $emptyAction }}</div>
                                @endisset
                            </div>
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>

    @if ($resolvedPaginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $resolvedPaginator->total() > 0)
        <div class="sc-table-footer no-print">
            <div class="text-muted small">
                Showing <span class="fw-semibold text-dark">{{ $resolvedPaginator->firstItem() }}</span>
                to <span class="fw-semibold text-dark">{{ $resolvedPaginator->lastItem() }}</span>
                of <span class="fw-semibold text-dark">{{ $resolvedPaginator->total() }}</span> results
            </div>
            <div>
                {{ $resolvedPaginator->onEachSide(1)->links() }}
            </div>
        </div>
    @elseif (isset($footer))
        <div class="sc-table-footer no-print">
            {{ $footer }}
        </div>
    @endif
</div>

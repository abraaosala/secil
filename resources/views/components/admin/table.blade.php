<!-- Reusable Data Table Component -->
<div class="card">
    <div class="card-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <h2 class="text-lg font-semibold text-ocean-900">{{ $title }}</h2>
        <div class="flex items-center gap-2">
            @if (isset($createUrl))
                <a href="{{ $createUrl }}" class="btn btn-primary btn-sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span class="hidden sm:inline">{{ $createLabel ?? 'Novo' }}</span>
                </a>
            @endif
        </div>
    </div>

    <div class="card-body p-0">
        <div class="table-container">
            <table class="table" role="table">
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th scope="col" {{ isset($column['width']) ? 'style="width: '.$column['width'].'"' : '' }}>
                                {{ $column['label'] }}
                            </th>
                        @endforeach
                        <th scope="col" class="w-24 text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            @foreach ($columns as $column)
                                <td>
                                    @if (isset($column['render']))
                                        {!! $column['render']($row) !!}
                                    @elseif (isset($column['badge']))
                                        <span class="badge {{ $column['badge']($row) }}">{{ $row->{$column['key']} ?? '' }}</span>
                                    @else
                                        {{ $row->{$column['key']} ?? '' }}
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center">
                                <div class="flex items-center justify-center gap-1">
                                    @if (isset($showUrl))
                                        <a href="{{ $showUrl($row) }}"
                                           class="p-2 text-ocean-500 hover:text-ocean-700 hover:bg-sand-300 rounded-lg min-h-[40px] min-w-[40px] flex items-center justify-center"
                                           aria-label="Ver {{ $row->id }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7z" />
                                            </svg>
                                        </a>
                                    @endif
                                    @if (isset($editUrl))
                                        <a href="{{ $editUrl($row) }}"
                                           class="p-2 text-amber-500 hover:text-amber-700 hover:bg-sand-300 rounded-lg min-h-[40px] min-w-[40px] flex items-center justify-center"
                                           aria-label="Editar {{ $row->id }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                                            </svg>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($columns) + 1 }}" class="px-6 py-12 text-center">
                                <svg class="mx-auto h-12 w-12 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                                <p class="mt-2 text-sm text-sand-500">{{ $emptyMessage ?? 'Nenhum registro encontrado' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination (only for paginated results) -->
        @php
            $isPaginated = method_exists($rows, 'hasPages') && $rows->hasPages();
        @endphp
        @if ($isPaginated)
            <div class="card-footer justify-center">
                <nav class="pagination" aria-label="Paginação">
                    @if ($rows->onFirstPage())
                        <span class="pagination-link disabled" aria-disabled="true">
                            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </span>
                    @else
                        <a href="{{ $rows->previousPageUrl() }}" class="pagination-link" aria-label="Página anterior">
                            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </a>
                    @endif

                    @foreach ($rows->getUrlRange(1, $rows->lastPage()) as $page => $url)
                        @if ($page == $rows->currentPage())
                            <span class="pagination-link active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="pagination-link">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($rows->hasMorePages())
                        <a href="{{ $rows->nextPageUrl() }}" class="pagination-link" aria-label="Próxima página">
                            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    @else
                        <span class="pagination-link disabled" aria-disabled="true">
                            <svg class="w-4 h-4 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </span>
                    @endif
                </nav>
            </div>
        @endif
    </div>
</div>
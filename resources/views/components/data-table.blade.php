@props([
    'id',
    'url',
    'columns' => [],
    'filters' => [],
    'pageLength' => 10,
    'order' => [],
])

@php
    // Hanya kirim opsi yang dikenal DataTables ke browser.
    $tableColumns = array_map(fn (array $column): array => [
        'data' => $column['data'],
        'orderable' => $column['orderable'] ?? true,
        'className' => $column['className'] ?? '',
    ], $columns);

    $config = [
        'url' => $url,
        'columns' => $tableColumns,
        'filters' => $filters,
        'pageLength' => (int) $pageLength,
        'order' => $order,
    ];
@endphp

<div class="overflow-x-auto overscroll-x-contain">
    <table id="{{ $id }}" data-datatable data-config="{{ json_encode($config) }}"
           {{ $attributes->merge(['class' => 'w-full text-left text-[12px]']) }}>
        <thead>
            <tr class="bg-[#F1F4F8] text-[10px] uppercase tracking-wide text-[#6B7C96]">
                @foreach ($columns as $column)
                    <th class="px-6 py-3 font-bold {{ ($column['className'] ?? '') === 'text-right' ? 'text-right' : '' }}">
                        {{ $column['label'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
    </table>
</div>

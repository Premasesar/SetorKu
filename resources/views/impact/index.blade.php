@extends('layouts.ui-staff')

@section('title', __('app.impact.title'))

@section('content')
<x-page-hero
    :title="__('app.impact.title')"
    :subtitle="__('app.impact.subtitle')"
    icon="bi-bar-chart-line"
    :breadcrumbs="[__('app.portal_admin'), __('app.impact.title')]"
>
    <x-slot:actions>
        <a href="{{ route('admin.laporan.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-journal-text"></i> {{ __('app.nav.monthly_reports') }}
        </a>
    </x-slot:actions>
</x-page-hero>

{{-- Kartu Metrik Utama Seluruh Waktu --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <x-stat-card
            :label="__('app.impact.metric_total_weight')"
            :value="number_format($impact['total_weight_kg'], 3, ',', '.') . ' kg'"
            :hint="__('app.impact.deposits_hint', ['count' => $impact['total_deposits_count']])"
            icon="bi-recycle"
            variant="amber"
        />
    </div>
    <div class="col-md-4">
        <x-stat-card
            :label="__('app.impact.metric_total_value')"
            :value="'Rp ' . number_format($impact['total_deposit_value'], 2, ',', '.')"
            icon="bi-cash-stack"
            variant="sky"
            :compact="true"
        />
    </div>
    <div class="col-md-4">
        <x-stat-card
            :label="__('app.impact.metric_active_customers')"
            :value="$impact['active_customers_count']"
            :hint="__('app.impact.active_customers_hint')"
            icon="bi-people"
            variant="emerald"
        />
    </div>
</div>

{{-- Grafik Batang 12 Bulan Terakhir --}}
<div class="card sk-card shadow-sm mb-4">
    <div class="card-header fw-semibold py-3">
        <i class="bi bi-bar-chart text-success me-1"></i> {{ __('app.impact.chart_header') }}
    </div>
    <div class="card-body p-3 p-md-4">
        <div style="height: 300px;">
            <canvas id="monthlyWeightBarChart"></canvas>
        </div>
    </div>
</div>

{{-- Tabel Per Jenis Sampah --}}
<div class="card sk-card shadow-sm">
    <div class="card-header fw-semibold py-3">
        <i class="bi bi-table text-success me-1"></i> {{ __('app.impact.table_header') }}
    </div>
    <div class="card-body p-0">
        <div class="table-responsive d-none d-md-block">
            <table class="table sk-table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">{{ __('app.pickups.col_waste_type') }}</th>
                        <th class="text-end">{{ __('app.impact.col_deposit_count') }}</th>
                        <th class="text-end">{{ __('app.impact.col_total_weight_kg') }}</th>
                        <th class="text-end pe-3">{{ __('app.impact.col_percentage') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($impact['by_waste_type'] as $row)
                        <tr>
                            <td class="ps-3 fw-semibold">{{ $row->name }}</td>
                            <td class="text-end">{{ $row->deposits_count }}</td>
                            <td class="text-end">{{ number_format($row->total_weight_kg, 3, ',', '.') }}</td>
                            <td class="text-end pe-3">{{ number_format($row->percentage, 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">{{ __('app.reports.no_waste_types') }}</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td class="ps-3">{{ __('app.common.total') }}</td>
                        <td class="text-end">{{ $impact['total_deposits_count'] }}</td>
                        <td class="text-end">{{ number_format($impact['total_weight_kg'], 3, ',', '.') }}</td>
                        <td class="text-end pe-3">{{ $impact['total_weight_kg'] > 0 ? '100,00%' : '0,00%' }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Mobile Card View (<768px) --}}
        <div class="sk-mobile-list d-md-none p-3">
            @forelse($impact['by_waste_type'] as $row)
                <div class="sk-mobile-card">
                    <div class="sk-mobile-card__head">
                        <span class="fw-bold">{{ $row->name }}</span>
                        <span class="badge bg-success-subtle text-success">{{ number_format($row->percentage, 2, ',', '.') }}%</span>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.impact.col_deposit_count') }}</span>
                        <span class="sk-mobile-card__value">{{ $row->deposits_count }}</span>
                    </div>
                    <div class="sk-mobile-card__row">
                        <span class="sk-mobile-card__label">{{ __('app.impact.col_total_weight_kg') }}</span>
                        <span class="sk-mobile-card__value fw-semibold">{{ number_format($row->total_weight_kg, 3, ',', '.') }}</span>
                    </div>
                </div>
            @empty
                <div class="text-center text-muted py-3">{{ __('app.reports.no_waste_types') }}</div>
            @endforelse

            <div class="sk-mobile-card bg-body-tertiary">
                <div class="sk-mobile-card__head">
                    <span class="fw-bold">{{ __('app.common.total') }}</span>
                    <span class="fw-bold text-success">{{ $impact['total_weight_kg'] > 0 ? '100,00%' : '0,00%' }}</span>
                </div>
                <div class="sk-mobile-card__row">
                    <span class="sk-mobile-card__label">{{ __('app.impact.col_deposit_count') }}</span>
                    <span class="sk-mobile-card__value fw-semibold">{{ $impact['total_deposits_count'] }}</span>
                </div>
                <div class="sk-mobile-card__row">
                    <span class="sk-mobile-card__label">{{ __('app.impact.col_total_weight_kg') }}</span>
                    <span class="sk-mobile-card__value fw-semibold">{{ number_format($impact['total_weight_kg'], 3, ',', '.') }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const canvas = document.getElementById('monthlyWeightBarChart');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    const series = @json($impact['monthly_series']);
    const labels = series.map(function (item) { return item.label; });
    const data = series.map(function (item) { return item.weight_kg; });
    const chartDatasetLabel = @json(__('app.impact.chart_dataset_label'));
    const chartYAxisTitle = @json(__('app.impact.chart_y_axis'));

    function chartThemeColors() {
        const styles = getComputedStyle(document.documentElement);
        const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        return {
            text: (styles.getPropertyValue('--sk-chart-text') || '').trim() || (isDark ? '#93A1B3' : '#55675F'),
            grid: (styles.getPropertyValue('--sk-chart-grid') || '').trim() || (isDark ? 'rgba(255, 255, 255, 0.07)' : 'rgba(19, 33, 27, 0.08)'),
            barBg: (styles.getPropertyValue('--sk-chart-bar-bg') || '').trim() || (isDark ? 'rgba(16, 185, 129, 0.72)' : 'rgba(5, 150, 105, 0.78)'),
            barBorder: (styles.getPropertyValue('--sk-chart-bar-border') || '').trim() || (isDark ? '#34D399' : '#047857')
        };
    }

    const palette = chartThemeColors();
    const chart = new Chart(canvas, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: chartDatasetLabel,
                data: data,
                backgroundColor: palette.barBg,
                borderColor: palette.barBorder,
                borderWidth: 1,
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    labels: { color: palette.text }
                }
            },
            scales: {
                x: {
                    ticks: { color: palette.text },
                    grid: { color: palette.grid }
                },
                y: {
                    beginAtZero: true,
                    ticks: { color: palette.text },
                    grid: { color: palette.grid },
                    title: {
                        display: true,
                        text: chartYAxisTitle,
                        color: palette.text
                    }
                }
            }
        }
    });

    window.addEventListener('setorku:theme-changed', function () {
        const next = chartThemeColors();
        chart.data.datasets[0].backgroundColor = next.barBg;
        chart.data.datasets[0].borderColor = next.barBorder;
        chart.options.plugins.legend.labels.color = next.text;
        chart.options.scales.x.ticks.color = next.text;
        chart.options.scales.x.grid.color = next.grid;
        chart.options.scales.y.ticks.color = next.text;
        chart.options.scales.y.grid.color = next.grid;
        chart.options.scales.y.title.color = next.text;
        chart.update();
    });
});
</script>
@endpush

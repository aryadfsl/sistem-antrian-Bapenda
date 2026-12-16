@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $stats = $dashboard['stats'];
        $statusLabels = [
            \App\Models\Antrian::MENUNGGU => 'Menunggu',
            \App\Models\Antrian::DIPANGGIL => 'Dipanggil',
            \App\Models\Antrian::SKIP => 'Skip',
            \App\Models\Antrian::SELESAI => 'Selesai',
        ];
        $statusColors = [
            \App\Models\Antrian::MENUNGGU => '#F4C430',
            \App\Models\Antrian::DIPANGGIL => '#2E8B57',
            \App\Models\Antrian::SKIP => '#DC3545',
            \App\Models\Antrian::SELESAI => '#0B4EA2',
        ];
        $totalToday = max(1, $stats['totalHariIni']);
        $donutStart = 0;
        $donutSegments = [];

        foreach ($stats['chart'] as $status => $value) {
            $percent = $stats['totalHariIni'] > 0 ? round(($value / $stats['totalHariIni']) * 100) : 0;
            $donutEnd = $donutStart + $percent;
            $donutSegments[] = "{$statusColors[$status]} {$donutStart}% {$donutEnd}%";
            $donutStart = $donutEnd;
        }

        $rollingMonthItems = $dashboard['rollingMonths']['items'];
        $defaultBarItems = $dashboard['periods']['7d']['items'];
        $defaultBarMax = max(1, $defaultBarItems->max('value') ?? 0);
        $lineWidth = 640;
        $lineHeight = 190;
        $linePaddingX = 18;
        $linePaddingY = 18;
        $linePlotWidth = $lineWidth - ($linePaddingX * 2);
        $linePlotHeight = $lineHeight - ($linePaddingY * 2);
        $lineCount = max(1, $rollingMonthItems->count() - 1);
        $linePoints = $rollingMonthItems->values()->map(function ($item, $index) use ($dashboard, $linePaddingX, $linePaddingY, $linePlotWidth, $linePlotHeight, $lineCount) {
            $x = $linePaddingX + (($index / $lineCount) * $linePlotWidth);
            $y = $linePaddingY + ($linePlotHeight - (($item['value'] / $dashboard['rollingMonths']['max']) * $linePlotHeight));

            return round($x, 2).','.round($y, 2);
        })->implode(' ');
    @endphp

    <div class="page-header dashboard-header">
        <div>
            <h1 class="h3 fw-black mb-1">Dashboard Admin</h1>
            <p class="text-muted mb-0">Monitoring pelayanan antrean BAPENDA Kota Bandung.</p>
        </div>
    </div>

    <div class="dashboard-monitor-grid">
        <section class="dashboard-metrics">
            @foreach ([
                ['Total Antrean Hari Ini', 'totalHariIni', 'bi-people-fill', 'metric-blue'],
                ['Menunggu', 'menunggu', 'bi-hourglass-split', 'metric-yellow'],
                ['Dipanggil', 'dipanggil', 'bi-megaphone-fill', 'metric-green'],
                ['Skip', 'skip', 'bi-skip-forward-fill', 'metric-red'],
                ['Selesai', 'selesai', 'bi-check-circle-fill', 'metric-blue'],
            ] as [$label, $key, $icon, $tone])
                <article class="metric-card dashboard-metric {{ $tone }}">
                    <div class="metric-icon"><i class="bi {{ $icon }}"></i></div>
                    <div>
                        <div class="text-muted small">{{ $label }}</div>
                        <div class="metric-value" data-dashboard-stat="{{ $key }}">{{ $stats[$key] }}</div>
                    </div>
                </article>
            @endforeach
        </section>

        <div class="dashboard-chart-toolbar">
            <label for="dashboardPeriod">Periode Statistik</label>
            <select id="dashboardPeriod" class="form-select">
                @foreach ($dashboard['periods'] as $key => $period)
                    <option value="{{ $key }}">{{ $period['label'] }}</option>
                @endforeach
            </select>
        </div>

        <section class="content-panel dashboard-card dashboard-donut-card">
            <h2 class="dashboard-card-title">Persentase Status Antrean Hari Ini</h2>
            <div class="donut-layout">
                <div
                    class="status-donut"
                    style="background: {{ $stats['totalHariIni'] > 0 ? 'conic-gradient('.implode(', ', $donutSegments).')' : '#edf3f7' }};"
                    aria-label="Persentase status antrean hari ini"
                    title="@foreach ($stats['chart'] as $status => $value){{ $statusLabels[$status] }}: {{ $value }} antrean ({{ $stats['totalHariIni'] > 0 ? round(($value / $stats['totalHariIni']) * 100) : 0 }}%)&#10;@endforeach"
                >
                    <div>
                        <strong>{{ $stats['totalHariIni'] }}</strong>
                        <span>Total Antrean</span>
                    </div>
                </div>
                <div class="donut-legend">
                    @foreach ($stats['chart'] as $status => $value)
                        @php
                            $percent = $stats['totalHariIni'] > 0 ? round(($value / $stats['totalHariIni']) * 100) : 0;
                        @endphp
                        <div title="{{ $statusLabels[$status] }}&#10;{{ $value }} Antrean&#10;{{ $percent }}%">
                            <span class="legend-dot" style="background: {{ $statusColors[$status] }}"></span>
                            <strong>{{ $statusLabels[$status] }}</strong>
                            <small>{{ $value }} ({{ $percent }}%)</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="content-panel dashboard-card dashboard-weekly-card">
            <h2 class="dashboard-card-title" id="barChartTitle">{{ $dashboard['periods']['7d']['title'] }}</h2>
            <div class="weekly-bars" id="barChartBars">
                @foreach ($defaultBarItems as $item)
                    <div class="weekly-bar-item">
                        <div class="weekly-bar-value">{{ $item['value'] }}</div>
                        <div class="weekly-bar-track">
                            <div class="weekly-bar-fill" style="height: {{ max(8, ($item['value'] / $defaultBarMax) * 100) }}%"></div>
                        </div>
                        <span>{{ $item['short_label'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="content-panel dashboard-card dashboard-line-card">
            <h2 class="dashboard-card-title">Tren Antrean 12 Bulan Terakhir</h2>
            <div class="monthly-line-chart">
                <svg viewBox="0 0 {{ $lineWidth }} {{ $lineHeight }}" role="img" aria-label="Tren antrean 12 bulan terakhir">
                    <polyline class="line-chart-area" points="{{ $linePaddingX }},{{ $lineHeight - $linePaddingY }} {{ $linePoints }} {{ $lineWidth - $linePaddingX }},{{ $lineHeight - $linePaddingY }}"></polyline>
                    <polyline class="line-chart-line" points="{{ $linePoints }}"></polyline>
                    @foreach ($rollingMonthItems as $index => $item)
                        @php
                            $x = $linePaddingX + (($index / max(1, $rollingMonthItems->count() - 1)) * $linePlotWidth);
                            $y = $linePaddingY + ($linePlotHeight - (($item['value'] / $dashboard['rollingMonths']['max']) * $linePlotHeight));
                            $labelY = max(12, $y - 10);
                        @endphp
                        <text class="line-chart-value" x="{{ $x }}" y="{{ $labelY }}">{{ $item['value'] }}</text>
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="4"></circle>
                    @endforeach
                </svg>
                <div class="line-axis">
                    @foreach ($rollingMonthItems as $item)
                        <span>{{ $item['short_label'] }}</span>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="content-panel dashboard-card dashboard-loket-card">
            <h2 class="dashboard-card-title">Aktivitas Loket Hari Ini</h2>
            <div class="loket-activity-list" id="dashboardLoketActivity">
                @forelse ($dashboard['lokets'] as $loket)
                    <article>
                        <div>
                            <strong>{{ $loket['label'] }}</strong>
                            <span>{{ $loket['name'] }}</span>
                        </div>
                        <p>{{ $loket['value'] }} antrean dilayani</p>
                    </article>
                @empty
                    <div class="text-muted">Belum ada data loket.</div>
                @endforelse
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const dashboardPeriods = @json($dashboard['periods']);
        const barChartTitle = document.getElementById('barChartTitle');
        const barChartBars = document.getElementById('barChartBars');
        const dashboardPeriod = document.getElementById('dashboardPeriod');
        const dashboardLoketActivity = document.getElementById('dashboardLoketActivity');
        const dashboardDataUrl = @json(route('admin.dashboard'));

        function renderBarChart(periodKey) {
            const period = dashboardPeriods[periodKey] || dashboardPeriods['7d'];
            const items = period.items || [];
            const max = Math.max(1, ...items.map((item) => Number(item.value || 0)));

            barChartTitle.textContent = period.title;
            barChartBars.style.gridTemplateColumns = `repeat(${items.length || 1}, minmax(0, 1fr))`;
            barChartBars.classList.toggle('is-dense', items.length > 12);
            barChartBars.innerHTML = items.map((item) => {
                const value = Number(item.value || 0);
                const height = Math.max(8, (value / max) * 100);

                return `
                    <div class="weekly-bar-item" title="${item.label}: ${value} antrean">
                        <div class="weekly-bar-value">${value}</div>
                        <div class="weekly-bar-track">
                            <div class="weekly-bar-fill" style="height: ${height}%"></div>
                        </div>
                        <span>${item.short_label}</span>
                    </div>
                `;
            }).join('');
        }

        dashboardPeriod?.addEventListener('change', function () {
            renderBarChart(dashboardPeriod.value);
        });

        function renderLoketActivity(lokets = []) {
            dashboardLoketActivity.replaceChildren();

            if (!lokets.length) {
                const empty = document.createElement('div');
                empty.className = 'text-muted';
                empty.textContent = 'Belum ada data loket.';
                dashboardLoketActivity.appendChild(empty);
                return;
            }

            lokets.forEach((loket) => {
                const article = document.createElement('article');
                const text = document.createElement('div');
                const label = document.createElement('strong');
                const name = document.createElement('span');
                const value = document.createElement('p');

                label.textContent = loket.label || loket.name || '-';
                name.textContent = loket.name || '-';
                value.textContent = `${Number(loket.value || 0)} antrean dilayani`;

                text.append(label, name);
                article.append(text, value);
                dashboardLoketActivity.appendChild(article);
            });
        }

        function updateDashboardStats(stats = {}) {
            document.querySelectorAll('[data-dashboard-stat]').forEach((item) => {
                const key = item.dataset.dashboardStat;

                if (Object.prototype.hasOwnProperty.call(stats, key)) {
                    item.textContent = Number(stats[key] || 0);
                }
            });
        }

        async function refreshDashboardData() {
            try {
                const response = await fetch(dashboardDataUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const dashboard = await response.json();
                renderLoketActivity(dashboard.lokets || []);
                updateDashboardStats(dashboard.stats || {});
            } catch (error) {
            }
        }

        setInterval(refreshDashboardData, 3000);
    </script>
@endpush

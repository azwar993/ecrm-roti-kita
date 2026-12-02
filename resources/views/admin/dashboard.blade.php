@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('breadcrumb', 'Dashboard')
@section('content')
@php
    $statusLabels = ['pending' => 'Menunggu', 'confirmed' => 'Dikonfirmasi', 'preparing' => 'Diproses', 'ready' => 'Siap diambil', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $statusColors = ['pending' => 'gold', 'confirmed' => 'terra', 'preparing' => 'cocoa', 'ready' => 'sage', 'completed' => 'green', 'cancelled' => 'muted'];
    $chartValues = array_values($revenueChart);
    $safeChartValues = $chartValues ?: [0];
    $hasChartRevenue = count($chartValues) > 0 && array_sum(array_map('abs', $chartValues)) > 0;
    $chartMin = min(0, min($safeChartValues));
    $chartMaxValue = max(1, max($safeChartValues));
    $chartRange = max(1, $chartMaxValue - $chartMin);
    $chartPoints = [];
    $chartCount = max(1, count($chartValues) - 1);
    foreach ($chartValues as $index => $amount) {
        $x = 20 + ($index * 560 / $chartCount);
        $y = 190 - (((float) $amount - $chartMin) / $chartRange * 148);
        $chartPoints[] = round($x, 1).','.round($y, 1);
    }
    $chartPointList = implode(' ', $chartPoints);
    $chartAreaPoints = '20,198 '.$chartPointList.' 580,198';
    $periodLabels = array_keys($revenueChart);
@endphp

<div class="rk-admin-dashboard-page">
<div class="rk-rebuild-heading rk-dashboard-heading">
    <div><p class="rk-eyebrow">RUANG KERJA ADMIN</p><h1>Dashboard</h1><p>Pantau kinerja penjualan, aktivitas pelanggan, dan operasional RotiKita dalam satu tampilan.</p><span class="rk-dashboard-date">Per {{ now()->format('d/m/Y') }}</span></div>
    <div class="rk-rebuild-heading-tools rk-dashboard-actions">
        <a class="rk-btn rk-btn-small rk-dashboard-primary" href="{{ route('admin.orders') }}">Lihat Pesanan <span aria-hidden="true">→</span></a>
        <a class="rk-btn rk-btn-small rk-dashboard-secondary" href="{{ route('admin.reports.revenue') }}">Laporan Pendapatan <span aria-hidden="true">↗</span></a>
    </div>
</div>

<section class="rk-dashboard-kpis" aria-label="Indikator utama">
    <x-dashboard.kpi-card label="Total pendapatan terkonfirmasi" :value="'Rp '.number_format((float) $totalRevenue, 0, ',', '.')" meta="Bersih setelah refund" icon="Rp" tone="terra" />
    <x-dashboard.kpi-card label="Pendapatan bulan ini" :value="'Rp '.number_format((float) $monthRevenue, 0, ',', '.')" meta="Pembayaran pada bulan berjalan" icon="↗" tone="gold" />
    <x-dashboard.kpi-card label="Menunggu verifikasi" :value="number_format($pendingVerificationCount)" :meta="'Rp '.number_format((float) $pendingVerificationAmount, 0, ',', '.').' menunggu pemeriksaan'" icon="◷" tone="cocoa" />
    <x-dashboard.kpi-card label="Menunggu pembayaran" :value="number_format($pendingPaymentCount)" meta="Belum ada pembayaran tercatat" icon="○" tone="sage" />
    <x-dashboard.kpi-card label="Total pelanggan" :value="number_format($customerCount)" meta="Profil pelanggan di CRM" icon="♙" tone="cocoa" />
    <x-dashboard.kpi-card label="Pesanan bulan ini" :value="number_format($monthOrderCount)" meta="Berdasarkan tanggal pesanan" icon="▤" tone="gold" />
    <x-dashboard.kpi-card label="Feedback pelanggan" :value="number_format($feedbackCount)" meta="Seluruh feedback yang tercatat" icon="♡" tone="terra" />
    <x-dashboard.kpi-card label="Transaksi berhasil" :value="number_format($monthSuccessfulTransactions)" meta="Pembayaran berhasil bulan ini" icon="✓" tone="sage" />
    <x-dashboard.kpi-card label="Customer pembeli" :value="number_format($monthActiveCustomers)" meta="Pelanggan dengan transaksi lunas bulan ini" icon="♧" tone="cocoa" />
    <x-dashboard.kpi-card label="Repeat purchase rate" :value="number_format($monthRepeatPurchaseRate, 1, ',', '.').'%'" meta="Pembeli berulang bulan ini" icon="↻" tone="terra" />
    <x-dashboard.kpi-card label="Rata-rata order paid" :value="'Rp '.number_format((float) $monthAverageOrderValue, 0, ',', '.')" meta="Nilai pembayaran paid rata-rata bulan ini" icon="Rp" tone="gold" />
    <x-dashboard.kpi-card label="Tiket terbuka" :value="number_format($openSupportTicketCount)" meta="Perlu tindak lanjut layanan" icon="?" tone="sage" />
</section>

<section class="rk-rebuild-panel rk-dashboard-followup" aria-labelledby="rk-dashboard-followup-title">
    <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">RINGKASAN OPERASIONAL</p><h2 id="rk-dashboard-followup-title">Perlu ditindaklanjuti</h2><p>Angka berasal dari data pembayaran dan operasional.</p></div></div>
    <div class="rk-dashboard-followup-list">
        <a href="{{ route('admin.inbox') }}"><span class="rk-dashboard-followup-icon" aria-hidden="true">↗</span><span><strong>Inbox pembayaran</strong><small>Bukti menunggu pemeriksaan.</small></span><b>{{ number_format($pendingVerificationCount) }}</b></a>
        <a href="{{ route('admin.orders') }}"><span class="rk-dashboard-followup-icon" aria-hidden="true">▤</span><span><strong>Pesanan berjalan</strong><small>Menunggu proses atau siap.</small></span><b>{{ number_format($pendingOrders) }}</b></a>
        <a href="{{ route('admin.feedback') }}"><span class="rk-dashboard-followup-icon" aria-hidden="true">♡</span><span><strong>Feedback belum selesai</strong><small>Baru atau sedang ditangani.</small></span><b>{{ number_format($unresolvedFeedbackCount) }}</b></a>
        <a href="{{ route('admin.products') }}"><span class="rk-dashboard-followup-icon" aria-hidden="true">□</span><span><strong>Produk stok rendah</strong><small>Stok produk aktif lima unit atau kurang.</small></span><b>{{ number_format($lowStockCount) }}</b></a>
    </div>
</section>

<section class="rk-dashboard-analysis" aria-label="Grafik penjualan dan produk terlaris">
    <article class="rk-rebuild-panel rk-dashboard-sales">
        <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">KINERJA TOKO</p><h2>Grafik penjualan</h2><p>Pendapatan bersih berdasarkan tanggal pembayaran.</p></div>
            <form action="{{ route('admin.dashboard') }}" method="GET" class="rk-dashboard-period"><label for="admin-dashboard-period">Periode</label><select id="admin-dashboard-period" name="period" class="rk-select" onchange="this.form.submit()"><option value="7" @selected($revenueChartPeriod === 7)>7 hari</option><option value="30" @selected($revenueChartPeriod === 30)>30 hari</option></select><noscript><button class="rk-btn rk-btn-small" type="submit">Terapkan</button></noscript></form>
        </div>
        @if($hasChartRevenue)
            <div class="rk-rebuild-chart-wrap"><svg class="rk-rebuild-line-chart" viewBox="0 0 600 220" role="img" aria-label="Grafik pendapatan bersih {{ $revenueChartPeriod }} hari">
                <defs><linearGradient id="revenue-fill" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#A6472D" stop-opacity=".2"/><stop offset="100%" stop-color="#A6472D" stop-opacity="0"/></linearGradient></defs>
                <path d="M20 52H580M20 100H580M20 148H580M20 198H580" class="rk-rebuild-chart-gridline" />
                <polygon points="{{ $chartAreaPoints }}" fill="url(#revenue-fill)" />
                <polyline points="{{ $chartPointList }}" class="rk-rebuild-chart-line" />
                @foreach($chartValues as $index => $amount)
                    @php($pointX = 20 + ($index * 560 / $chartCount))
                    @php($pointY = 190 - (((float) $amount - $chartMin) / $chartRange * 148))
                    <circle cx="{{ round($pointX, 1) }}" cy="{{ round($pointY, 1) }}" r="{{ count($chartValues) > 14 && $index % 4 !== 0 ? 2.4 : 4 }}" class="rk-rebuild-chart-point"><title>{{ \Illuminate\Support\Carbon::parse($periodLabels[$index])->translatedFormat('d M') }} · Rp {{ number_format((float) $amount, 0, ',', '.') }}</title></circle>
                @endforeach
            </svg></div>
            <div class="rk-rebuild-chart-axis"><span>{{ \Illuminate\Support\Carbon::parse($periodLabels[0])->translatedFormat('d M') }}</span><span>{{ \Illuminate\Support\Carbon::parse($periodLabels[(int) floor((count($periodLabels) - 1) / 2)])->translatedFormat('d M') }}</span><span>{{ \Illuminate\Support\Carbon::parse(end($periodLabels))->translatedFormat('d M') }}</span></div>
            <div class="rk-rebuild-chart-foot"><span><i></i>Akumulasi periode</span><strong>Rp {{ number_format((float) array_sum($revenueChart), 0, ',', '.') }}</strong></div>
        @else
            <div class="rk-rebuild-empty"><span aria-hidden="true">↗</span><strong>Belum ada penjualan</strong><p>Grafik akan mengikuti pembayaran berhasil yang tercatat.</p></div>
        @endif
    </article>
    <article class="rk-rebuild-panel rk-dashboard-best-sellers">
        <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">PILIHAN PELANGGAN</p><h2>Produk terlaris</h2><p>Diurutkan dari unit pada transaksi berhasil.</p></div></div>
        <div class="rk-dashboard-product-list">
            @forelse($topSellingProducts as $product)
                <div class="rk-dashboard-product-row">
                    <span class="rk-dashboard-product-rank">{{ sprintf('%02d', $loop->iteration) }}</span>
                    @if($product->image_path)
                        <img class="rk-dashboard-product-image" src="{{ asset('storage/'.$product->image_path) }}" alt="" loading="lazy">
                    @else
                        <span class="rk-dashboard-product-image rk-dashboard-product-placeholder" aria-hidden="true">R.</span>
                    @endif
                    <span class="rk-dashboard-product-copy"><strong>{{ $product->item_name }}</strong><small>{{ number_format($product->units_sold) }} unit terjual</small></span>
                    <b>Rp {{ number_format((float) $product->sales_total, 0, ',', '.') }}</b>
                </div>
            @empty
                <div class="rk-rebuild-empty"><strong>Belum ada transaksi berhasil</strong><p>Produk terlaris akan muncul setelah pembayaran tercatat berhasil.</p></div>
            @endforelse
        </div>
    </article>
</section>

<section class="rk-rebuild-panel rk-dashboard-status-panel" aria-labelledby="rk-dashboard-status-title">
    <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">ALUR PESANAN</p><h2 id="rk-dashboard-status-title">Status pesanan</h2><p>Jumlah pesanan pada setiap status saat ini.</p></div><a href="{{ route('admin.orders') }}" class="rk-rebuild-text-link">Lihat pesanan →</a></div>
    <div class="rk-dashboard-status-list">
        @foreach($statusLabels as $status => $label)
            <a href="{{ route('admin.orders', ['status' => $status]) }}"><span class="rk-dashboard-status-label"><i class="is-{{ $statusColors[$status] }}"></i>{{ $label }}</span><strong>{{ number_format($orderStatusCounts[$status]) }}</strong></a>
        @endforeach
    </div>
</section>

<section class="rk-dashboard-operations" aria-label="Informasi operasional">
    <article class="rk-rebuild-panel rk-rebuild-orders-panel">
        <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">OPERASIONAL</p><h2>Pesanan terbaru</h2><p>Periksa pesanan yang baru masuk.</p></div><a href="{{ route('admin.orders') }}" class="rk-rebuild-text-link">Semua pesanan →</a></div>
        <div class="rk-rebuild-table-scroll"><table class="rk-rebuild-table"><thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Total</th><th>Status</th><th></th></tr></thead><tbody>
            @forelse($recentOrders as $order)
                @php($statusTone = match($order->status) { 'completed' => 'green', 'cancelled' => 'muted', 'ready' => 'sage', 'preparing' => 'cocoa', 'confirmed' => 'terra', default => 'gold' })
                <tr><td><strong>{{ $order->order_number }}</strong><small>{{ $order->created_at->format('d M Y · H:i') }}</small></td><td>{{ $order->customer_name_snapshot ?? $order->customer?->full_name ?? 'Pelanggan' }}</td><td><strong>Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong></td><td><span class="rk-rebuild-badge is-{{ $statusTone }}">{{ $statusLabels[$order->status] ?? ucfirst(str_replace('_', ' ', $order->status)) }}</span></td><td><a class="rk-rebuild-row-action" href="{{ route('admin.orders.show', $order) }}" aria-label="Detail {{ $order->order_number }}">→</a></td></tr>
            @empty<tr><td colspan="5"><div class="rk-rebuild-empty rk-rebuild-empty-inline"><strong>Belum ada pesanan</strong><span>Pesanan yang tercatat akan muncul di sini.</span></div></td></tr>@endforelse
        </tbody></table></div>
    </article>
    <article class="rk-rebuild-panel rk-rebuild-stock-panel">
        <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">PERSEDIAAN</p><h2>Stok perlu diperiksa</h2><p>{{ number_format($lowStockCount) }} produk aktif dengan stok maksimal lima unit.</p></div><a href="{{ route('admin.products') }}" class="rk-rebuild-text-link">Kelola →</a></div>
        <div class="rk-rebuild-stock-list">
            @forelse($lowStockProducts as $product)
                <a class="rk-rebuild-stock-item" href="{{ route('admin.products.show', $product) }}">
                    @if($product->displayImagePath())<img src="{{ asset('storage/'.$product->displayImagePath()) }}" alt="" loading="lazy">@else<span class="rk-rebuild-stock-placeholder" aria-hidden="true">R.</span>@endif
                    <span class="rk-rebuild-stock-copy"><strong>{{ $product->name }}</strong><small>{{ $product->sku }}</small></span><b class="{{ $product->stock_qty <= 2 ? 'is-critical' : '' }}">{{ number_format($product->stock_qty) }}<small>unit</small></b>
                </a>
            @empty<div class="rk-rebuild-empty"><span aria-hidden="true">✓</span><strong>Stok aman</strong><p>Tidak ada produk aktif yang perlu segera diisi ulang.</p></div>@endforelse
        </div>
    </article>
</section>

<section class="rk-rebuild-panel rk-admin-recent-customers">
    <div class="rk-rebuild-panel-head"><div><p class="rk-eyebrow">HUBUNGAN PELANGGAN</p><h2>Pelanggan terbaru</h2><p>Profil pelanggan yang paling baru terdaftar.</p></div><a href="{{ route('admin.customers') }}" class="rk-rebuild-text-link">Buka CRM →</a></div>
    <div class="rk-admin-customer-list">
        @forelse($recentCustomers as $customer)
            <a href="{{ route('admin.customers') }}" class="rk-admin-customer-item"><span class="rk-admin-customer-avatar" aria-hidden="true">{{ strtoupper(substr($customer->full_name, 0, 1)) }}</span><span><strong>{{ $customer->full_name }}</strong><small>{{ $customer->created_at?->format('d M Y') ?? 'Tanggal tidak tersedia' }}</small></span><b>{{ number_format($customer->orders_count) }} pesanan</b></a>
        @empty
            <div class="rk-rebuild-empty"><strong>Belum ada pelanggan terdaftar</strong><p>Data pelanggan akan tampil setelah tersedia.</p></div>
        @endforelse
    </div>
</section>

<footer class="rk-dashboard-group-identity">
    <p>Kelola hubungan, bukan hanya transaksi.</p>
    <ul><li>Ahmad Syah Rizal <span>241011401704</span></li><li>Muhammad Haikal Nawwar <span>241011401889</span></li><li>Selva Nur Anggraeni <span>241011400407</span></li></ul>
</footer>
</div>
@endsection

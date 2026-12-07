@extends('layouts.app')

@section('title', 'PDF Report Center & Research Library — Blackswan Farms and General Enterprises')
@section('page_heading', 'PDF Report Center & Research Library')
@section('page_subheading', 'Download complete multi-page PDFs of every live farm ledger, and read or study your veterinary & farming textbooks.')

@section('content')
@php
    $fin = $wholeFarmFinancials ?? [];
    $prodList = $productionBatches ?? [];
    $incList = $incubationBatches ?? [];
    $invList = $inventoryItems ?? [];
    $wasteList = $inventoryWasteLogs ?? [];
    $eggsOv = $layersOverview ?? ['flocks' => [], 'egg_sources' => [], 'collection_logs' => [], 'transfers' => [], 'sales' => [], 'summary' => []];
    $genExpList = $generalExpenses ?? [];
    $books = $libraryItems ?? [];
    $initialTab = (($_GET['tab'] ?? '') === 'library') ? 'library' : 'reports';

    // Aggregate Production Totals
    $totProdInit = 0;
    $totProdDead = 0;
    $totProdSold = 0;
    $totProdLive = 0;
    $totProdDocCost = 0.0;
    $totProdFeedKg = 0.0;
    $totProdWastedG = 0.0;
    $totProdFeedCost = 0.0;
    $totProdMedCost = 0.0;
    $totProdOpsCost = 0.0;
    $totProdVarCost = 0.0;
    $totProdRev = 0.0;
    $totProdPaid = 0.0;
    $totProdDue = 0.0;
    $activeProdCount = 0;
    $archivedProdCount = 0;

    $allSalesEnriched = [];
    foreach ($prodList as $_pb) {
        $_m = $_pb['metrics'] ?? [];
        $_rem = (int) ($_m['current_in_house_birds'] ?? 0);
        $_sold = (int) ($_m['total_birds_sold'] ?? 0);
        $_rev = (float) ($_m['realized_revenue'] ?? 0);
        $_due = (float) ($_m['total_receivables'] ?? 0);
        $_paid = max(0.0, round($_rev - $_due, 2));

        if (($_pb['status'] ?? '') === 'Active' && $_rem > 0) {
            $activeProdCount++;
        } else {
            $archivedProdCount++;
        }
        $totProdInit += (int) ($_m['initial_birds'] ?? 0);
        $totProdDead += (int) ($_m['total_mortality'] ?? 0);
        $totProdSold += $_sold;
        $totProdLive += $_rem;
        $totProdDocCost += (float) ($_m['incubation_cost'] ?? 0);
        $totProdFeedKg += (float) ($_m['total_feed_kg'] ?? 0);
        $totProdWastedG += (float) ($_m['total_wasted_feed_grams'] ?? 0);
        $totProdFeedCost += (float) ($_m['total_feed_cost'] ?? 0);
        $totProdMedCost += (float) ($_m['total_med_cost'] ?? 0);
        $totProdOpsCost += (float) ($_m['total_labor_cost'] ?? 0) + (float) ($_m['total_sanitation_cost'] ?? 0) + (float) ($_m['total_water_other_cost'] ?? 0);
        $totProdVarCost += (float) ($_m['total_accumulated_cost'] ?? 0);
        $totProdRev += $_rev;
        $totProdPaid += $_paid;
        $totProdDue += $_due;

        foreach ($_pb['sales'] ?? [] as $_sl) {
            $_sl['batch_code'] = $_pb['batch_code'] ?? '';
            $_sl['flock_type'] = $_pb['flock_type'] ?? '';
            $_sl['batch_label'] = ($_pb['batch_code'] ?? '') . ' • ' . ($_pb['flock_type'] ?? '');
            $allSalesEnriched[] = $_sl;
        }
    }
    usort($allSalesEnriched, fn($a, $b) => strcmp($b['sale_date'] ?? '', $a['sale_date'] ?? '') ?: ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0)));

    // Aggregate Incubator Totals, Candling Logs, Expenses & Client Batches
    $totIncEggsSet = 0;
    $totIncRemoved = 0;
    $totIncViable = 0;
    $totIncHatched = 0;
    $totIncEggCost = 0.0;
    $totIncGasCost = 0.0;
    $totIncRepairCost = 0.0;
    $totIncTotalSpend = 0.0;
    $totClientFee = 0.0;
    $totClientPaid = 0.0;
    $totClientDue = 0.0;
    $allIncCandling = [];
    $allIncExpenses = [];
    $allIncBreakouts = [];
    $clientIncBatches = [];

    foreach ($incList as $_ib) {
        $_im = $_ib['metrics'] ?? [];
        $totIncEggsSet += (int) ($_ib['eggs_set'] ?? 0);
        $totIncRemoved += (int) ($_im['total_removed'] ?? 0);
        $totIncViable += (int) ($_im['viable_eggs_remaining'] ?? 0);
        $totIncHatched += (int) ($_im['live_chicks'] ?? 0);
        $totIncEggCost += (float) ($_ib['egg_cost'] ?? 0);
        $totIncGasCost += (float) ($_im['gas_cost'] ?? 0);
        $totIncRepairCost += (float) ($_im['repair_cost'] ?? 0);
        $totIncTotalSpend += (float) ($_im['total_incubation_cost'] ?? 0);

        if (($_ib['ownership_type'] ?? 'Farm') === 'Client') {
            $totClientFee += (float) ($_ib['service_fee'] ?? 0);
            $totClientPaid += (float) ($_ib['amount_paid'] ?? 0);
            $totClientDue += (float) ($_ib['balance_due'] ?? 0);
            $clientIncBatches[] = $_ib;
        }
        foreach ($_ib['logs'] ?? [] as $_cl) {
            $_cl['_batch_code'] = $_ib['batch_code'] ?? '';
            $_cl['_species'] = $_ib['species_label'] ?? ucfirst($_ib['species'] ?? 'Poultry');
            $allIncCandling[] = $_cl;
        }
        foreach ($_ib['expenses'] ?? [] as $_ex) {
            $_ex['_batch_code'] = $_ib['batch_code'] ?? '';
            $allIncExpenses[] = $_ex;
        }
        if (!empty($_ib['breakout']) && is_array($_ib['breakout'])) {
            $_bk = $_ib['breakout'];
            $_bk['_batch_code'] = $_ib['batch_code'] ?? '';
            $_bk['_eggs_set'] = (int) ($_ib['eggs_set'] ?? 0);
            $allIncBreakouts[] = $_bk;
        }
    }
    usort($allIncCandling, fn($a, $b) => strcmp($b['log_date'] ?? '', $a['log_date'] ?? '') ?: ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0)));
    usort($allIncExpenses, fn($a, $b) => strcmp($b['expense_date'] ?? '', $a['expense_date'] ?? '') ?: ((int) ($b['id'] ?? 0) <=> (int) ($a['id'] ?? 0)));

    // Aggregate Inventory Totals & Full Stock / Restock History
    $totInvCumCost = 0.0;
    $totInvRemVal = 0.0;
    $totInvFeedVal = 0.0;
    $totInvMedVal = 0.0;
    $lowStockCount = 0;
    $allPurchaseAndRestockRows = [];
    foreach ($invList as $_it) {
        $totInvCumCost += (float) ($_it['total_cost'] ?? 0);
        $totInvRemVal += (float) ($_it['remaining_value'] ?? 0);
        if (($_it['category'] ?? '') === 'medicine') {
            $totInvMedVal += (float) ($_it['remaining_value'] ?? 0);
        } else {
            $totInvFeedVal += (float) ($_it['remaining_value'] ?? 0);
        }
        if (!empty($_it['low_stock']) || (float) ($_it['total_quantity_g_or_ml'] ?? 0) <= 0) {
            $lowStockCount++;
        }
        foreach ($_it['restock_records'] ?? [] as $_rr) {
            $_rr['_item_name'] = $_it['item_name'] ?? '';
            $_rr['_category'] = strtoupper((string) ($_it['category'] ?? ''));
            $_rr['_unit_label'] = $_it['unit_label'] ?? 'g';
            $allPurchaseAndRestockRows[] = $_rr;
        }
    }
    usort($allPurchaseAndRestockRows, fn($a, $b) => strcmp($b['date'] ?? '', $a['date'] ?? ''));

    $totWasteCost = 0.0;
    foreach ($wasteList as $_wl) {
        $totWasteCost += (float) ($_wl['waste_cost'] ?? 0);
    }

    $totGenExp = 0.0;
    foreach ($genExpList as $_ge) {
        $totGenExp += (float) ($_ge['amount'] ?? 0);
    }
@endphp

<div class="space-y-6">
    <!-- Clean Header & 2-Tab Switcher -->
    <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-500 dark:text-emerald-400">
                <i class="fa-solid fa-file-pdf text-lg"></i>
            </div>
            <div>
                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">PDF Report Center &amp; Veterinary Research Library</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Complete multi-page PDF exports for every module + in-app library for reading &amp; research.</p>
            </div>
        </div>

        <div class="inline-flex rounded-xl p-1 bg-slate-200/80 dark:bg-slate-900/80 border border-slate-300/80 dark:border-slate-800">
            <button type="button" id="tabBtnReports" onclick="switchReportsLibraryTab('reports')"
                    class="px-4 py-2 rounded-lg text-xs font-mono font-bold transition cursor-pointer flex items-center gap-1.5 {{ $initialTab === 'reports' ? 'bg-emerald-500 text-slate-950 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                <i class="fa-solid fa-file-arrow-down"></i>
                <span>1. Download PDF Reports</span>
            </button>
            <button type="button" id="tabBtnLibrary" onclick="switchReportsLibraryTab('library')"
                    class="px-4 py-2 rounded-lg text-xs font-mono font-bold transition cursor-pointer flex items-center gap-1.5 {{ $initialTab === 'library' ? 'bg-emerald-500 text-slate-950 shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white' }}">
                <i class="fa-solid fa-book-open-reader"></i>
                <span>2. Research &amp; PDF Library ({{ count($books) }})</span>
            </button>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 1: PDF REPORT DOWNLOAD CENTER                                     -->
    <!-- ===================================================================== -->
    <div id="panelReportsCenter" class="{{ $initialTab === 'reports' ? '' : 'hidden' }} space-y-6">
        <!-- Featured Master All-In-One PDF Banner -->
        <div class="glass-card rounded-2xl p-5 sm:p-6 border border-emerald-500/40 bg-emerald-500/10 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold uppercase bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                    Complete Farm Dossier
                </span>
                <h3 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                    Complete Master Farm Report (Everything in One PDF)
                </h3>
                <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                    Combines Whole-Farm Net Worth, Gross → Net Waterfall, Every Active &amp; Sold-Out Production Flock + Telemetry Logs, Incubator Batches + Candling + Gas, Feed &amp; Medication Stock + Restocks + Waste, All Sales &amp; Client Receivables, Eggs Stockroom, Fixed Assets, and General Overhead into one complete multi-page PDF.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="downloadSectionAsPdf('pdfTpl_master', 'Blackswan_Complete_Master_Report_{{ date('Y-m-d') }}.pdf', this, 'Complete Master Farm Audit & Financial Dossier')"
                        class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-xs font-mono font-bold shadow-md shadow-emerald-500/25 transition cursor-pointer flex items-center gap-2">
                    <i class="fa-solid fa-download"></i>
                    <span>Download Everything PDF</span>
                </button>
                <button type="button" onclick="openReportPreviewModal('pdfTpl_master', 'Complete Master Farm Report', 'Blackswan_Complete_Master_Report_{{ date('Y-m-d') }}.pdf')"
                        class="px-3.5 py-2.5 rounded-xl bg-white/80 dark:bg-slate-900/80 hover:bg-white dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-xs font-mono font-semibold transition cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-eye"></i>
                    <span>Preview / Print</span>
                </button>
            </div>
        </div>

        <!-- Individual Module PDF Report Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @php
                $reportCards = [
                    [
                        'tpl' => 'pdfTpl_finance',
                        'file' => 'Blackswan_Financial_Statement_' . date('Y-m-d') . '.pdf',
                        'title' => 'Whole-Farm Financial Statement',
                        'icon' => 'fa-scale-balanced',
                        'accent' => 'emerald',
                        'stat' => 'Net Worth: ₦' . number_format((float)($fin['total_net_worth'] ?? 0), 0),
                        'desc' => 'Complete balance sheet (at cost & market value), itemized Gross → Net profit waterfall, overhead by category, and all-batch P&L ledger.',
                    ],
                    [
                        'tpl' => 'pdfTpl_production',
                        'file' => 'Blackswan_Production_Flocks_Report_' . date('Y-m-d') . '.pdf',
                        'title' => 'Production Flocks & Telemetry',
                        'icon' => 'fa-kiwi-bird',
                        'accent' => 'cyan',
                        'stat' => count($prodList) . ' Flocks • ' . number_format($totProdLive) . ' Live Birds',
                        'desc' => 'Every active & sold-out flock, bird counts, feed eaten/wasted, variable cost/bird, PLUS full sales & daily telemetry logs for each flock.',
                    ],
                    [
                        'tpl' => 'pdfTpl_incubator',
                        'file' => 'Blackswan_Incubator_Hatchery_Report_' . date('Y-m-d') . '.pdf',
                        'title' => 'Incubator & Hatchery Report',
                        'icon' => 'fa-egg',
                        'accent' => 'amber',
                        'stat' => count($incList) . ' Batches • ' . number_format($totIncEggsSet) . ' Eggs Set',
                        'desc' => 'All Farm & Client egg batches, setter/hatcher timelines, candling logs, shared/batch gas expenses, breakouts, and client service balances.',
                    ],
                    [
                        'tpl' => 'pdfTpl_inventory',
                        'file' => 'Blackswan_Inventory_Stock_Audit_' . date('Y-m-d') . '.pdf',
                        'title' => 'Feed & Medication Inventory Audit',
                        'icon' => 'fa-boxes-stacked',
                        'accent' => 'emerald',
                        'stat' => count($invList) . ' Items • ₦' . number_format($totInvRemVal, 0) . ' Left',
                        'desc' => 'Live g/ml & kg/L balances, unit costs, complete purchase & restock history records, and store damaged/wasted stock ledger.',
                    ],
                    [
                        'tpl' => 'pdfTpl_sales',
                        'file' => 'Blackswan_Sales_And_Receivables_' . date('Y-m-d') . '.pdf',
                        'title' => 'Commercial Sales & Receivables',
                        'icon' => 'fa-receipt',
                        'accent' => 'cyan',
                        'stat' => count($allSalesEnriched) . ' Bird Sales • ₦' . number_format((float)($fin['total_sales_billed'] ?? 0), 0),
                        'desc' => 'All commercial bird sales, customer payments & balances due, Client Hatchery service invoices (e.g. RAJI), and Egg sales ledger.',
                    ],
                    [
                        'tpl' => 'pdfTpl_eggs_assets',
                        'file' => 'Blackswan_Eggs_And_Fixed_Assets_' . date('Y-m-d') . '.pdf',
                        'title' => 'Eggs Stockroom & Fixed Assets',
                        'icon' => 'fa-vault',
                        'accent' => 'amber',
                        'stat' => number_format((int)($eggsOv['summary']['available_eggs'] ?? 0)) . ' Eggs • ' . count($fin['fixed_assets'] ?? []) . ' Fixed Assets',
                        'desc' => 'Available egg crates & sources, egg transfers, complete Fixed Assets register with depreciation, Annual Rent, and General Overhead ledger.',
                    ],
                ];
            @endphp

            @foreach ($reportCards as $rc)
                <div class="glass-card rounded-2xl p-5 flex flex-col justify-between border border-slate-200/80 dark:border-slate-800/80 space-y-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="w-9 h-9 rounded-xl bg-{{ $rc['accent'] }}-500/15 border border-{{ $rc['accent'] }}-500/30 flex items-center justify-center text-{{ $rc['accent'] }}-600 dark:text-{{ $rc['accent'] }}-400">
                                <i class="fa-solid {{ $rc['icon'] }}"></i>
                            </div>
                            <span class="text-[10px] font-mono px-2.5 py-0.5 rounded-full bg-slate-200/70 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold">
                                {{ $rc['stat'] }}
                            </span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white pt-1">{{ $rc['title'] }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">{{ $rc['desc'] }}</p>
                    </div>
                    <div class="flex items-center gap-2 pt-2 border-t border-slate-200/70 dark:border-slate-800/70">
                        <button type="button" onclick="downloadSectionAsPdf('{{ $rc['tpl'] }}', '{{ $rc['file'] }}', this, '{{ addslashes($rc['title']) }}')"
                                class="flex-1 py-2 px-3 rounded-xl bg-slate-900 dark:bg-emerald-500 hover:bg-slate-800 dark:hover:bg-emerald-400 text-white dark:text-slate-950 text-xs font-mono font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>Download PDF</span>
                        </button>
                        <button type="button" onclick="openReportPreviewModal('{{ $rc['tpl'] }}', '{{ addslashes($rc['title']) }}', '{{ $rc['file'] }}')"
                                class="py-2 px-3 rounded-xl bg-slate-200/80 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold transition cursor-pointer" title="Preview & Print">
                            <i class="fa-solid fa-eye"></i>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Single Specific Batch Detailed PDF Selectors (Production + Incubator) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="glass-card rounded-2xl p-5 border border-cyan-500/30 flex flex-col justify-between gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-900 dark:text-white mb-1">
                        <i class="fa-solid fa-kiwi-bird text-cyan-500 mr-1"></i> Single Production Batch Complete Dossier PDF
                    </label>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-2">Select any active or sold-out flock to download its complete P&amp;L, sales history, and every daily telemetry log.</p>
                    <select id="singleBatchPdfSelect" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs font-mono">
                        @forelse ($prodList as $pb)
                            <option value="pdfTpl_batch_{{ (int)$pb['id'] }}" data-code="{{ $pb['batch_code'] }}">
                                {{ $pb['batch_code'] }} — {{ $pb['flock_type'] }} ({{ $pb['status'] }} • {{ number_format((int)$pb['metrics']['current_in_house_birds']) }} live / {{ number_format((int)$pb['metrics']['total_birds_sold']) }} sold)
                            </option>
                        @empty
                            <option value="">No production batches recorded yet</option>
                        @endforelse
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="downloadSelectedBatchPdf(this)"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-mono font-bold shadow-sm transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Flock PDF</span>
                    </button>
                    <button type="button" onclick="previewSelectedBatchPdf()"
                            class="px-3.5 py-2.5 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold cursor-pointer flex items-center gap-1">
                        <i class="fa-solid fa-eye"></i> Preview / Print
                    </button>
                </div>
            </div>

            <div class="glass-card rounded-2xl p-5 border border-amber-500/30 flex flex-col justify-between gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-900 dark:text-white mb-1">
                        <i class="fa-solid fa-egg text-amber-500 mr-1"></i> Single Incubator / Client Hatchery Batch PDF
                    </label>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-2">Download a complete setter/hatcher report or client receipt (candling logs, gas share, breakout &amp; client service fee).</p>
                    <select id="singleIncBatchPdfSelect" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs font-mono">
                        @forelse ($incList as $ib)
                            <option value="pdfTpl_inc_batch_{{ (int)$ib['id'] }}" data-code="{{ $ib['batch_code'] }}">
                                {{ $ib['batch_code'] }} — {{ $ib['species_label'] ?? ucfirst($ib['species'] ?? 'Poultry') }} • {{ ($ib['ownership_type'] ?? 'Farm') === 'Client' ? ('Client: ' . ($ib['client_name'] ?: ($ib['parent_flock_info'] ?? 'Customer'))) : ($ib['parent_flock_info'] ?? 'Farm') }} ({{ number_format((int)$ib['eggs_set']) }} eggs • {{ $ib['status'] }})
                            </option>
                        @empty
                            <option value="">No incubator batches recorded yet</option>
                        @endforelse
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="downloadSelectedIncBatchPdf(this)"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-mono font-bold shadow-sm transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Hatchery PDF</span>
                    </button>
                    <button type="button" onclick="previewSelectedIncBatchPdf()"
                            class="px-3.5 py-2.5 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold cursor-pointer flex items-center gap-1">
                        <i class="fa-solid fa-eye"></i> Preview / Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB 2: RESEARCH & VETERINARY PDF LIBRARY                              -->
    <!-- ===================================================================== -->
    <div id="panelResearchLibrary" class="{{ $initialTab === 'library' ? '' : 'hidden' }} space-y-5">
        <!-- Search, Filter Pills & Upload Bar -->
        <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 flex-1 min-w-[240px]">
                <div class="relative flex-1 min-w-[200px] max-w-sm">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                    <input type="text" id="librarySearchInput" oninput="filterLibraryBooks()" placeholder="Search textbooks, diseases, turkeys, dosing..."
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 pl-9 pr-3 py-2 text-xs text-slate-900 dark:text-white focus:border-emerald-500 focus:outline-none">
                </div>
                <select id="libraryCategoryFilter" onchange="filterLibraryBooks()"
                        class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 px-3 py-2 text-xs text-slate-800 dark:text-slate-200 focus:border-emerald-500 focus:outline-none">
                    <option value="ALL">All Categories</option>
                    <option value="Poultry & Broilers">Poultry &amp; Broilers</option>
                    <option value="Turkeys">Turkeys</option>
                    <option value="Veterinary & Clinical">Veterinary &amp; Clinical</option>
                    <option value="Mixed Livestock">Mixed Livestock</option>
                    <option value="Research & Custom">Research &amp; Custom</option>
                </select>
            </div>

            <button type="button" onclick="openModal('uploadLibraryPdfModal')"
                    class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-xs font-mono font-bold shadow-md shadow-emerald-500/20 transition cursor-pointer flex items-center gap-1.5">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <span>+ Upload PDF Book</span>
            </button>
        </div>

        <!-- Books Grid -->
        <div id="libraryBooksGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($books as $bk)
                <div class="library-book-card glass-card rounded-2xl p-5 flex flex-col justify-between border border-slate-200/80 dark:border-slate-800/80 space-y-4"
                     data-title="{{ strtolower($bk['title'] . ' ' . $bk['description'] . ' ' . $bk['author']) }}"
                     data-category="{{ $bk['category'] }}">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                {{ $bk['category'] }}
                            </span>
                            <span class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ $bk['size_label'] }}</span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900 dark:text-white leading-snug pt-1">
                            {{ $bk['title'] }}
                        </h3>
                        <p class="text-[11px] font-mono text-cyan-700 dark:text-cyan-300">{{ $bk['author'] }}</p>
                        @if (!empty($bk['description']))
                            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $bk['description'] }}</p>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-200/70 dark:border-slate-800/70 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-1">
                            <button type="button"
                                    onclick="openInAppPdfReader('{{ addslashes($bk['pdf_url']) }}', '{{ addslashes($bk['title']) }}')"
                                    class="flex-1 py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-mono font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-book-open"></i>
                                <span>Read PDF</span>
                            </button>
                            <a href="{{ $bk['pdf_url'] }}" download
                               class="py-2 px-3 rounded-xl bg-slate-200/80 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-mono font-semibold transition flex items-center gap-1"
                               title="Download PDF">
                                <i class="fa-solid fa-download"></i>
                            </a>
                            <a href="{{ $bk['pdf_url'] }}" target="_blank" rel="noopener"
                               class="py-2 px-3 rounded-xl bg-slate-200/80 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 text-xs font-mono font-semibold transition flex items-center gap-1"
                               title="Open in New Tab">
                                <i class="fa-solid fa-up-right-from-square"></i>
                            </a>
                        </div>

                        @if (empty($bk['is_builtin']))
                            <form method="POST" action="/?page=reports&amp;tab=library" class="inline" onsubmit="return confirm('Remove this uploaded PDF from the library?');">
                                @csrf
                                <input type="hidden" name="action" value="delete_library_pdf">
                                <input type="hidden" name="library_id" value="{{ (int)$bk['id'] }}">
                                <button type="submit" class="py-2 px-2.5 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 text-rose-600 dark:text-rose-400 text-xs cursor-pointer" title="Delete">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: IN-APP LIVE REPORT PREVIEW & PRINT / DOWNLOAD                      -->
<!-- ========================================================================= -->
<div id="inAppReportPreviewModal" class="fixed inset-0 z-50 hidden flex-col bg-slate-950/90 backdrop-blur-md">
    <div class="px-4 sm:px-6 py-3 bg-slate-900 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 text-white">
        <div class="flex items-center gap-2.5 min-w-0">
            <i class="fa-solid fa-file-pdf text-emerald-400"></i>
            <h3 id="reportPreviewTitle" class="text-xs sm:text-sm font-bold truncate">Report Preview</h3>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <button type="button" id="reportPreviewDownloadBtn"
                    class="px-3.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-mono font-bold flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-download"></i> <span>Download PDF</span>
            </button>
            <button type="button" id="reportPreviewPrintBtn"
                    class="px-3.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-mono font-semibold flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-print"></i> <span>Print / Save PDF</span>
            </button>
            <button type="button" onclick="closeReportPreviewModal()"
                    class="px-3 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 text-xs font-mono font-bold cursor-pointer">
                ✕ Close
            </button>
        </div>
    </div>
    <div class="flex-1 overflow-y-auto p-4 sm:p-8 flex justify-center bg-slate-900/60">
        <div id="reportPreviewBody" class="w-full max-w-[1080px] bg-white text-slate-900 rounded-xl shadow-2xl p-6 sm:p-8 h-fit"></div>
    </div>
</div>

<!-- ========================================================================= -->
<!-- MODAL: FULL-SCREEN IN-APP PDF READER (RESEARCH LIBRARY)                   -->
<!-- ========================================================================= -->
<div id="inAppPdfReaderModal" class="fixed inset-0 z-50 hidden flex-col bg-slate-950/95 backdrop-blur-md">
    <div class="px-4 sm:px-6 py-3 bg-slate-900 border-b border-slate-800 flex items-center justify-between gap-3 text-white">
        <div class="flex items-center gap-2.5 min-w-0">
            <i class="fa-solid fa-book-open-reader text-emerald-400"></i>
            <h3 id="pdfReaderTitle" class="text-xs sm:text-sm font-bold truncate">Research Reader</h3>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a id="pdfReaderDownloadBtn" href="#" download class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-mono font-bold flex items-center gap-1.5">
                <i class="fa-solid fa-download"></i> Download
            </a>
            <a id="pdfReaderNewTabBtn" href="#" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-mono">
                New Tab ↗
            </a>
            <button type="button" onclick="closeInAppPdfReader()" class="px-3 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 text-rose-300 text-xs font-mono font-bold cursor-pointer">
                ✕ Close
            </button>
        </div>
    </div>
    <iframe id="pdfReaderFrame" src="about:blank" class="w-full flex-1 bg-slate-900 border-0"></iframe>
</div>

<!-- ========================================================================= -->
<!-- MODAL: UPLOAD / ADD NEW RESEARCH PDF                                      -->
<!-- ========================================================================= -->
<div id="uploadLibraryPdfModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-md hidden opacity-0 transition-opacity duration-300">
    <div id="uploadLibraryPdfModalBox" class="glass-card max-w-md w-full rounded-3xl p-6 border border-emerald-500/40 relative transform scale-95 transition-transform duration-300 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500/20 text-emerald-500 flex items-center justify-center">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Add PDF to Research Library</h3>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Upload a `.pdf` file or paste a direct PDF link.</p>
                </div>
            </div>
            <button type="button" onclick="closeModal('uploadLibraryPdfModal')" class="text-slate-400 hover:text-slate-900 dark:hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form method="POST" action="/?page=reports&amp;tab=library" enctype="multipart/form-data" class="space-y-3.5 text-xs">
            @csrf
            <input type="hidden" name="action" value="upload_library_pdf">

            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-1">Book / Document Title</label>
                <input type="text" name="title" placeholder="e.g. Broiler Nutrition Manual 2026"
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs focus:border-emerald-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-1">Category</label>
                    <select name="category" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs">
                        <option value="Veterinary & Clinical">Veterinary &amp; Clinical</option>
                        <option value="Poultry & Broilers">Poultry &amp; Broilers</option>
                        <option value="Turkeys">Turkeys</option>
                        <option value="Mixed Livestock">Mixed Livestock</option>
                        <option value="Research & Custom">Research &amp; Custom</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-1">Author / Source</label>
                    <input type="text" name="author" placeholder="e.g. FAO / Vet Guide"
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs">
                </div>
            </div>

            <div>
                <label class="block text-[11px] font-medium text-emerald-700 dark:text-emerald-300 mb-1">Choose PDF File (Max ~4 MB on Vercel)</label>
                <input type="file" name="pdf_file" accept="application/pdf,.pdf"
                       class="w-full rounded-xl border border-emerald-500/40 bg-emerald-500/10 text-slate-900 dark:text-white px-3 py-2 text-xs">
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-1">Or Direct PDF URL (Optional for huge PDFs)</label>
                <input type="url" name="pdf_url" placeholder="https://..."
                       class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs font-mono">
            </div>

            <div>
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300 mb-1">Summary / Research Notes</label>
                <textarea name="description" rows="2" placeholder="Short summary of key topics inside this PDF..."
                          class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeModal('uploadLibraryPdfModal')" class="px-4 py-2 rounded-xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 text-slate-950 font-mono font-bold shadow-md cursor-pointer">
                    + Save to Library
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================================================= -->
<!-- HIDDEN PRINT / PDF EXPORT TEMPLATES (EXHAUSTIVE MULTI-PAGE A4 TABLES)     -->
<!-- ========================================================================= -->
<div class="hidden" aria-hidden="true">

    <!-- ===================================================================== -->
    <!-- 1. WHOLE-FARM FINANCIAL STATEMENT TEMPLATE                            -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_finance">
        <div class="pdf-chunk">
            <h2>1. Whole-Farm Financial Statement, Balance Sheet &amp; Gross → Net Waterfall</h2>
            <h3>1A. Executive Balance Sheet &amp; Farm Net Worth Valuation</h3>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Live Flocks Value (At Cost):</strong><br>₦{{ number_format((float)($fin['live_flock_asset_value'] ?? 0), 2) }}</td>
                    <td><strong>Live Flocks Projected Market:</strong><br>₦{{ number_format((float)($fin['projected_live_flock_market_value'] ?? 0), 2) }}</td>
                    <td><strong>Farm Incubator Eggs Value:</strong><br>₦{{ number_format((float)($fin['incubator_egg_asset_value'] ?? 0), 2) }}</td>
                    <td><strong>Feed &amp; Medicine Store Stock:</strong><br>₦{{ number_format((float)($fin['store_inventory_value'] ?? 0), 2) }} (Feed: ₦{{ number_format((float)($fin['store_feed_value'] ?? 0), 2) }} | Meds: ₦{{ number_format((float)($fin['store_med_value'] ?? 0), 2) }})</td>
                </tr>
                <tr>
                    <td><strong>Egg Stockroom Value ({{ number_format((int)($fin['egg_stockroom_pcs'] ?? 0)) }} pcs):</strong><br>₦{{ number_format((float)($fin['egg_stockroom_value'] ?? 0), 2) }}</td>
                    <td><strong>Cash Collected (All Sales):</strong><br>₦{{ number_format((float)($fin['cash_collected'] ?? 0), 2) }}</td>
                    <td><strong>Accounts Receivable (Unpaid):</strong><br>₦{{ number_format((float)($fin['accounts_receivable'] ?? 0), 2) }}</td>
                    <td><strong>Fixed Capital Assets ({{ count($fin['fixed_assets'] ?? []) }}):</strong><br>₦{{ number_format((float)($fin['fixed_capital_total'] ?? 0), 2) }}</td>
                </tr>
                <tr class="pdf-highlight-row">
                    <td colspan="2"><strong>TOTAL FARM NET WORTH (AT COST):</strong> <span style="font-size:13px;font-weight:800;">₦{{ number_format((float)($fin['total_net_worth'] ?? 0), 2) }}</span></td>
                    <td colspan="2"><strong>PROJECTED MARKET NET WORTH:</strong> <span style="font-size:13px;font-weight:800;">₦{{ number_format((float)($fin['projected_market_net_worth'] ?? 0), 2) }}</span></td>
                </tr>
            </table>

            <h3>1B. Gross Profit vs Whole-Farm Net Profit Waterfall &amp; Itemized Cost Breakdown</h3>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Total Sales Billed (Birds + Hatch + Eggs):</strong><br><strong>₦{{ number_format((float)($fin['total_sales_billed'] ?? 0), 2) }}</strong></td>
                    <td><strong>Direct DOC / Layer Flock Purchases:</strong><br>₦{{ number_format((float)($fin['spend_direct_flock_purchases'] ?? 0), 2) }}</td>
                    <td><strong>Incubator Eggs + Gas + Repairs:</strong><br>₦{{ number_format((float)($fin['spend_incubator_eggs'] ?? 0) + (float)($fin['spend_incubator_gas'] ?? 0) + (float)($fin['spend_incubator_repairs'] ?? 0), 2) }}</td>
                    <td><strong>Feed Consumed + Meds/Vaccines:</strong><br>₦{{ number_format((float)($fin['spend_feed_consumed'] ?? 0), 2) }} + ₦{{ number_format((float)($fin['spend_meds_vaccines'] ?? 0), 2) }}</td>
                </tr>
                <tr>
                    <td><strong>Direct Labor + Sanit. + Water:</strong><br>₦{{ number_format((float)($fin['spend_labor_sanit_other'] ?? 0), 2) }}</td>
                    <td><strong>Total Variable Chicken Costs:</strong><br><strong>₦{{ number_format((float)($fin['total_variable_cost'] ?? 0), 2) }}</strong></td>
                    <td style="background:#ecfdf5;"><strong>WHOLE-FARM GROSS PROFIT:</strong><br><strong>₦{{ number_format((float)($fin['gross_farm_profit'] ?? 0), 2) }}</strong> ({{ number_format((float)($fin['gross_margin_pct'] ?? 0), 1) }}%)</td>
                    <td><strong>Fixed Assets + Annual Rent + Overhead:</strong><br>₦{{ number_format((float)($fin['fixed_capital_total'] ?? 0), 2) }} + ₦{{ number_format((float)($fin['annual_farm_rent'] ?? 0), 2) }} + ₦{{ number_format((float)($fin['total_general_expenses_logged'] ?? 0), 2) }} = <strong>₦{{ number_format((float)($fin['total_fixed_costs_and_assets'] ?? 0), 2) }}</strong></td>
                </tr>
                <tr class="pdf-highlight-row">
                    <td colspan="2"><strong>Cumulative All-In Capital &amp; Operating Outlay:</strong> ₦{{ number_format((float)($fin['grand_total_all_costs'] ?? 0), 2) }}</td>
                    <td colspan="2"><strong>WHOLE-FARM NET PROFIT (Gross − Fixed Assets, Rent &amp; Overhead):</strong> <span style="font-size:13px;font-weight:800;">₦{{ number_format((float)($fin['net_farm_profit'] ?? 0), 2) }}</span></td>
                </tr>
            </table>
        </div>

        @php
            $finBatches = $fin['batches'] ?? [];
            $finBatchChunks = array_chunk($finBatches, 30);
            $sumBase = 0.0; $sumFeedMed = 0.0; $sumOps = 0.0; $sumVar = 0.0; $sumBilled = 0.0; $sumColl = 0.0; $sumRec = 0.0; $sumGross = 0.0;
            foreach ($finBatches as $_fb) {
                $sumBase += (float)($_fb['base_cost'] ?? 0);
                $sumFeedMed += (float)($_fb['feed_med_cost'] ?? 0);
                $sumOps += (float)($_fb['overhead_other'] ?? 0);
                $sumVar += (float)($_fb['variable_cost'] ?? $_fb['total_cost'] ?? 0);
                $sumBilled += (float)($_fb['revenue_billed'] ?? 0);
                $sumColl += (float)($_fb['cash_collected'] ?? 0);
                $sumRec += (float)($_fb['receivables'] ?? 0);
                $sumGross += (float)($_fb['gross_profit'] ?? $_fb['net_profit'] ?? 0);
            }
        @endphp
        @forelse ($finBatchChunks as $cIdx => $chunkRows)
            <div class="pdf-chunk">
                <h3>1C. Complete All-Batch Financial P&amp;L Ledger {{ count($finBatchChunks) > 1 ? '(Part ' . ($cIdx + 1) . ' of ' . count($finBatchChunks) . ')' : '' }}</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Batch Code &amp; Description</th>
                            <th>Stage / Status</th>
                            <th>Units / Headcount</th>
                            <th class="num">Base / Egg Cost</th>
                            <th class="num">Feed &amp; Meds</th>
                            <th class="num">Gas / Ops</th>
                            <th class="num">Variable Cost</th>
                            <th class="num">Billed Rev</th>
                            <th class="num">Collected</th>
                            <th class="num">Receivable</th>
                            <th class="num">Gross Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($chunkRows as $row)
                            <tr>
                                <td><strong>{{ $row['batch_code'] }}</strong><br><span class="muted">{{ $row['label'] }}</span></td>
                                <td>{{ $row['stage'] }} ({{ $row['status'] }})</td>
                                <td>{{ $row['units_label'] }}</td>
                                <td class="num">₦{{ number_format((float)$row['base_cost'], 2) }}</td>
                                <td class="num">₦{{ number_format((float)$row['feed_med_cost'], 2) }}</td>
                                <td class="num">₦{{ number_format((float)($row['overhead_other'] ?? 0), 2) }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($row['variable_cost'] ?? $row['total_cost']), 2) }}</strong></td>
                                <td class="num">₦{{ number_format((float)$row['revenue_billed'], 2) }}</td>
                                <td class="num">₦{{ number_format((float)($row['cash_collected'] ?? 0), 2) }}</td>
                                <td class="num">₦{{ number_format((float)($row['receivables'] ?? 0), 2) }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($row['gross_profit'] ?? $row['net_profit']), 2) }}</strong></td>
                            </tr>
                        @endforeach
                        @if ($cIdx === count($finBatchChunks) - 1)
                            <tr class="pdf-total-row">
                                <td colspan="3"><strong>ALL-BATCH TOTALS ({{ count($finBatches) }} Batches)</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumBase, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumFeedMed, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumOps, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumVar, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumBilled, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumColl, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumRec, 2) }}</strong></td>
                                <td class="num"><strong>₦{{ number_format($sumGross, 2) }}</strong></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        @empty
            <div class="pdf-chunk"><p class="muted">No batches recorded yet.</p></div>
        @endforelse
    </div>

    <!-- ===================================================================== -->
    <!-- 2. PRODUCTION FLOCKS & TELEMETRY TEMPLATE (COMPLETE + ALL LOGS)       -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_production">
        <div class="pdf-chunk">
            <h2>2. Complete Production Flocks &amp; Daily Telemetry Report (Active + Sold-Out Archive)</h2>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Flocks Count:</strong><br>{{ count($prodList) }} Total ({{ $activeProdCount }} Active / {{ $archivedProdCount }} Sold-Out)</td>
                    <td><strong>Bird Headcount Accounting:</strong><br>{{ number_format($totProdInit) }} Init → {{ number_format($totProdDead) }} Dead | {{ number_format($totProdSold) }} Sold | <strong>{{ number_format($totProdLive) }} Live</strong></td>
                    <td><strong>Total Feed Consumed / Wasted:</strong><br>{{ number_format($totProdFeedKg, 2) }} kg eaten ({{ number_format($totProdWastedG / 1000, 2) }} kg wasted)</td>
                    <td><strong>Total Variable Spend vs Revenue:</strong><br>Spend: <strong>₦{{ number_format($totProdVarCost, 2) }}</strong> | Rev: <strong>₦{{ number_format($totProdRev, 2) }}</strong> (Gross: ₦{{ number_format($totProdRev - $totProdVarCost, 2) }})</td>
                </tr>
            </table>

            <h3>2A. Master Production Flocks Ledger</h3>
            <table>
                <thead>
                    <tr>
                        <th>Batch Code &amp; Start</th>
                        <th>Breed / Status / Age</th>
                        <th class="num">Init / Dead / Sold / Live</th>
                        <th class="num">Feed (kg)</th>
                        <th class="num">DOC Base</th>
                        <th class="num">Feed Cost</th>
                        <th class="num">Meds + Ops</th>
                        <th class="num">Variable Cost</th>
                        <th class="num">Cost/Bird</th>
                        <th class="num">Billed Rev</th>
                        <th class="num">Paid / Due</th>
                        <th class="num">Gross Profit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prodList as $pb)
                        @php
                            $pm = $pb['metrics'];
                            $pbRev = (float)($pm['realized_revenue'] ?? 0);
                            $pbDue = (float)($pm['total_receivables'] ?? 0);
                            $pbPaid = max(0.0, round($pbRev - $pbDue, 2));
                            $pbOps = (float)($pm['total_labor_cost'] ?? 0) + (float)($pm['total_sanitation_cost'] ?? 0) + (float)($pm['total_water_other_cost'] ?? 0);
                        @endphp
                        <tr>
                            <td><strong>{{ $pb['batch_code'] }}</strong><br><span class="muted">Start: {{ $pb['start_date'] }}</span></td>
                            <td>{{ $pb['flock_type'] }}<br><span class="muted">{{ $pb['status'] }} • Day {{ $pb['age_days'] }} (Wk {{ $pb['age_weeks'] }})</span></td>
                            <td class="num">{{ $pm['initial_birds'] }} / {{ $pm['total_mortality'] }} / {{ $pm['total_birds_sold'] }} / <strong>{{ $pm['current_in_house_birds'] }}</strong></td>
                            <td class="num">{{ number_format((float)($pm['total_feed_kg'] ?? 0), 2) }} kg</td>
                            <td class="num">₦{{ number_format((float)$pm['incubation_cost'], 2) }}</td>
                            <td class="num">₦{{ number_format((float)$pm['total_feed_cost'], 2) }}</td>
                            <td class="num">₦{{ number_format((float)$pm['total_med_cost'] + $pbOps, 2) }}</td>
                            <td class="num"><strong>₦{{ number_format((float)$pm['total_accumulated_cost'], 2) }}</strong></td>
                            <td class="num">₦{{ number_format((float)$pm['cost_per_bird'], 2) }}</td>
                            <td class="num">₦{{ number_format($pbRev, 2) }}</td>
                            <td class="num">₦{{ number_format($pbPaid, 2) }} / ₦{{ number_format($pbDue, 2) }}</td>
                            <td class="num"><strong>₦{{ number_format($pbRev - (float)$pm['total_accumulated_cost'], 2) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="12" style="text-align:center;">No production flocks recorded yet.</td></tr>
                    @endforelse
                    @if (!empty($prodList))
                        <tr class="pdf-total-row">
                            <td colspan="2"><strong>PRODUCTION TOTALS ({{ count($prodList) }} Flocks)</strong></td>
                            <td class="num"><strong>{{ $totProdInit }} / {{ $totProdDead }} / {{ $totProdSold }} / {{ $totProdLive }}</strong></td>
                            <td class="num"><strong>{{ number_format($totProdFeedKg, 2) }} kg</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdDocCost, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdFeedCost, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdMedCost + $totProdOpsCost, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdVarCost, 2) }}</strong></td>
                            <td class="num">—</td>
                            <td class="num"><strong>₦{{ number_format($totProdRev, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdPaid, 2) }} / ₦{{ number_format($totProdDue, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdRev - $totProdVarCost, 2) }}</strong></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        <!-- Per-Flock Sales & Daily Telemetry Logs inside Full Production Report -->
        @foreach ($prodList as $pb)
            @php
                $pbLogs = $pb['logs'] ?? [];
                $pbLogChunks = !empty($pbLogs) ? array_chunk($pbLogs, 30) : [[]];
            @endphp
            @foreach ($pbLogChunks as $lIdx => $logChunk)
                <div class="pdf-chunk">
                    <h3>Flock Telemetry &amp; Activity — {{ $pb['batch_code'] }} ({{ $pb['flock_type'] }} • {{ $pb['status'] }}) {{ count($pbLogChunks) > 1 ? '— Logs Part ' . ($lIdx + 1) . '/' . count($pbLogChunks) : '' }}</h3>
                    @if ($lIdx === 0 && !empty($pb['sales']))
                        <p class="subnote"><strong>Sales Recorded ({{ count($pb['sales']) }}):</strong>
                            @foreach ($pb['sales'] as $sIdx => $sItem)
                                {{ $sItem['sale_date'] }}: {{ (int)$sItem['birds_sold'] }} birds to {{ $sItem['buyer_name'] }} @ ₦{{ number_format((float)$sItem['unit_price'], 0) }} (Total ₦{{ number_format((float)$sItem['total_amount'], 2) }}, {{ $sItem['payment_status'] ?? 'Paid' }}){{ $sIdx < count($pb['sales']) - 1 ? ' • ' : '' }}
                            @endforeach
                        </p>
                    @endif
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="num">Mort.</th>
                                <th class="num">Water (L)</th>
                                <th>Feed Item &amp; Qty (Wasted)</th>
                                <th class="num">Feed Cost</th>
                                <th>Medications / Vaccines</th>
                                <th class="num">Med + Ops Cost</th>
                                <th class="num">Daily Total</th>
                                <th>Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($logChunk as $lg)
                                @php
                                    $lgOps = (float)($lg['med_cost_calculated'] ?? 0) + (float)($lg['labor_cost'] ?? 0) + (float)($lg['sanitation_cost'] ?? 0) + (float)($lg['water_other_cost'] ?? 0);
                                @endphp
                                <tr>
                                    <td>{{ $lg['log_date'] }}</td>
                                    <td class="num">{{ (int)$lg['mortality_count'] }}</td>
                                    <td class="num">{{ \App\Core\FarmService::fmtQty((float)$lg['water_liters']) }} L</td>
                                    <td>
                                        {{ $lg['feed_item_name'] ?? 'None' }} ({{ \App\Core\FarmService::fmtQty((float)$lg['feed_grams']) }}g)
                                        @if ((float)($lg['wasted_feed_grams'] ?? 0) > 0)
                                            <span class="muted"> + {{ \App\Core\FarmService::fmtQty((float)$lg['wasted_feed_grams']) }}g wasted</span>
                                        @endif
                                    </td>
                                    <td class="num">₦{{ number_format((float)$lg['feed_cost_calculated'] + (float)($lg['wasted_feed_cost'] ?? 0), 2) }}</td>
                                    <td>{{ $lg['med_item_name'] ?? 'None' }}</td>
                                    <td class="num">₦{{ number_format($lgOps, 2) }}</td>
                                    <td class="num"><strong>₦{{ number_format((float)$lg['daily_total_cost'], 2) }}</strong></td>
                                    <td>{{ $lg['notes'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" style="text-align:center;">No daily telemetry logs recorded for {{ $pb['batch_code'] }}.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        @endforeach
    </div>

    <!-- ===================================================================== -->
    <!-- 3. INCUBATOR & HATCHERY TEMPLATE (ALL BATCHES + CANDLING + GAS)       -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_incubator">
        <div class="pdf-chunk">
            <h2>3. Complete Incubator &amp; Hatchery Operations Report</h2>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Total Batches / Eggs Set:</strong><br>{{ count($incList) }} Batches • <strong>{{ number_format($totIncEggsSet) }} Eggs Set</strong></td>
                    <td><strong>Candled Out / Viable / Hatched:</strong><br>{{ number_format($totIncRemoved) }} Removed | <strong>{{ number_format($totIncViable) }} Viable</strong> | {{ number_format($totIncHatched) }} Hatched</td>
                    <td><strong>Hatchery Cost Breakdown:</strong><br>Eggs: ₦{{ number_format($totIncEggCost, 2) }} | Gas &amp; Maint: ₦{{ number_format($totIncGasCost + $totIncRepairCost, 2) }} | <strong>Total: ₦{{ number_format($totIncTotalSpend, 2) }}</strong></td>
                    <td><strong>Client Hatching Service Billing:</strong><br>Billed: <strong>₦{{ number_format($totClientFee, 2) }}</strong> | Paid: ₦{{ number_format($totClientPaid, 2) }} | Due: <strong>₦{{ number_format($totClientDue, 2) }}</strong></td>
                </tr>
            </table>

            <h3>3A. Setter &amp; Hatcher Batches Master Ledger</h3>
            <table>
                <thead>
                    <tr>
                        <th>Batch Code</th>
                        <th>Intake &amp; Stage</th>
                        <th>Species &amp; Owner / Client</th>
                        <th class="num">Eggs Set</th>
                        <th class="num">Removed</th>
                        <th class="num">Viable</th>
                        <th class="num">Hatched</th>
                        <th class="num">Fert. / Hatch %</th>
                        <th class="num">Egg Cost</th>
                        <th class="num">Gas &amp; Maint.</th>
                        <th class="num">Total Spend</th>
                        <th class="num">Client Fee / Due</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incList as $ib)
                        @php
                            $im = $ib['metrics'];
                            $isClient = (($ib['ownership_type'] ?? 'Farm') === 'Client');
                        @endphp
                        <tr>
                            <td><strong>{{ $ib['batch_code'] }}</strong><br><span class="muted">{{ $ib['setter_id'] ?? 'Setter A' }} • {{ $ib['status'] }}</span></td>
                            <td>{{ $ib['start_date'] }}<br><span class="muted">Day {{ $ib['incubation_day'] }}/{{ $ib['total_days'] }} ({{ $ib['current_stage'] }}) • Hatch {{ $ib['expected_hatch_date'] }}</span></td>
                            <td>
                                <strong>{{ $ib['species_label'] ?? ucfirst($ib['species'] ?? 'Poultry') }}</strong><br>
                                @if ($isClient)
                                    <span style="color:#0284c7;font-weight:700;">Client: {{ $ib['client_name'] ?: ($ib['parent_flock_info'] ?? 'Customer') }}</span> {{ !empty($ib['client_phone']) ? '(' . $ib['client_phone'] . ')' : '' }}
                                @else
                                    <span class="muted">Farm • {{ $ib['parent_flock_info'] ?? '' }}</span>
                                @endif
                            </td>
                            <td class="num">{{ number_format((int)$ib['eggs_set']) }}</td>
                            <td class="num">{{ number_format((int)$im['total_removed']) }}</td>
                            <td class="num"><strong>{{ number_format((int)$im['viable_eggs_remaining']) }}</strong></td>
                            <td class="num">{{ number_format((int)$im['live_chicks']) }}</td>
                            <td class="num">{{ number_format((float)$im['fertility_rate'], 1) }}% / {{ number_format((float)$im['hatchability_rate'], 1) }}%</td>
                            <td class="num">₦{{ number_format((float)$ib['egg_cost'], 2) }}</td>
                            <td class="num">₦{{ number_format((float)$im['gas_cost'] + (float)$im['repair_cost'], 2) }}</td>
                            <td class="num"><strong>₦{{ number_format((float)$im['total_incubation_cost'], 2) }}</strong></td>
                            <td class="num">
                                @if ($isClient)
                                    <strong>₦{{ number_format((float)$ib['service_fee'], 2) }}</strong><br>
                                    <span class="muted">Due: ₦{{ number_format((float)$ib['balance_due'], 2) }} ({{ $ib['payment_status'] }})</span>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="12" style="text-align:center;">No incubator batches recorded yet.</td></tr>
                    @endforelse
                    @if (!empty($incList))
                        <tr class="pdf-total-row">
                            <td colspan="3"><strong>HATCHERY TOTALS ({{ count($incList) }} Batches)</strong></td>
                            <td class="num"><strong>{{ number_format($totIncEggsSet) }}</strong></td>
                            <td class="num"><strong>{{ number_format($totIncRemoved) }}</strong></td>
                            <td class="num"><strong>{{ number_format($totIncViable) }}</strong></td>
                            <td class="num"><strong>{{ number_format($totIncHatched) }}</strong></td>
                            <td class="num">—</td>
                            <td class="num"><strong>₦{{ number_format($totIncEggCost, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totIncGasCost + $totIncRepairCost, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totIncTotalSpend, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totClientFee, 2) }} (Due: ₦{{ number_format($totClientDue, 2) }})</strong></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if (!empty($allIncCandling))
            <div class="pdf-chunk">
                <h3>3B. All Candling &amp; Fertility Inspection Logs ({{ count($allIncCandling) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Batch Code</th>
                            <th>Species</th>
                            <th class="num">Infertiles (Clear)</th>
                            <th class="num">Early Deaths</th>
                            <th class="num">Cracked</th>
                            <th class="num">Dead-in-Shell</th>
                            <th>Inspection Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allIncCandling as $cl)
                            <tr>
                                <td>{{ $cl['log_date'] ?? '' }}</td>
                                <td><strong>{{ $cl['_batch_code'] }}</strong></td>
                                <td>{{ $cl['_species'] }}</td>
                                <td class="num">{{ (int)($cl['infertiles'] ?? 0) }}</td>
                                <td class="num">{{ (int)($cl['early_deaths'] ?? 0) }}</td>
                                <td class="num">{{ (int)($cl['cracked'] ?? 0) }}</td>
                                <td class="num">{{ (int)($cl['dead_in_shell'] ?? 0) }}</td>
                                <td>{{ $cl['notes'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (!empty($allIncExpenses))
            <div class="pdf-chunk">
                <h3>3C. Incubator Gas &amp; Operational Expenses Ledger ({{ count($allIncExpenses) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Batch Code</th>
                            <th>Type</th>
                            <th class="num">Gas Weight</th>
                            <th>Description</th>
                            <th class="num">Amount (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allIncExpenses as $ex)
                            <tr>
                                <td>{{ $ex['expense_date'] ?? '' }}</td>
                                <td><strong>{{ $ex['_batch_code'] }}</strong></td>
                                <td>{{ strtoupper((string)($ex['expense_type'] ?? 'gas')) }}</td>
                                <td class="num">{{ (float)($ex['gas_weight_kg'] ?? 0) > 0 ? (number_format((float)$ex['gas_weight_kg'], 2) . ' kg') : '—' }}</td>
                                <td>{{ $ex['description'] ?? '' }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($ex['amount'] ?? 0), 2) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (!empty($allIncBreakouts))
            <div class="pdf-chunk">
                <h3>3D. Final Hatch Breakout Records ({{ count($allIncBreakouts) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Breakout Date</th>
                            <th>Batch Code</th>
                            <th class="num">Eggs Set</th>
                            <th class="num">Live Chicks</th>
                            <th class="num">Culls</th>
                            <th class="num">Dead-in-Shell</th>
                            <th class="num">Fertility %</th>
                            <th class="num">Hatchability %</th>
                            <th class="num">Cost / Chick</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allIncBreakouts as $bk)
                            <tr>
                                <td>{{ $bk['breakout_date'] ?? '' }}</td>
                                <td><strong>{{ $bk['_batch_code'] }}</strong></td>
                                <td class="num">{{ number_format((int)$bk['_eggs_set']) }}</td>
                                <td class="num"><strong>{{ number_format((int)($bk['live_chicks'] ?? 0)) }}</strong></td>
                                <td class="num">{{ (int)($bk['culls'] ?? 0) }}</td>
                                <td class="num">{{ (int)($bk['dead_in_shell'] ?? 0) }}</td>
                                <td class="num">{{ number_format((float)($bk['fertility_rate'] ?? 0), 1) }}%</td>
                                <td class="num">{{ number_format((float)($bk['hatchability_rate'] ?? 0), 1) }}%</td>
                                <td class="num"><strong>₦{{ number_format((float)($bk['cost_per_chick'] ?? 0), 2) }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- ===================================================================== -->
    <!-- 4. INVENTORY STOCK, RESTOCKS & WASTE TEMPLATE                         -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_inventory">
        <div class="pdf-chunk">
            <h2>4. Feed &amp; Medication Inventory Stock, Restock &amp; Waste Audit</h2>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Cumulative Purchases:</strong><br>₦{{ number_format($totInvCumCost, 2) }} ({{ count($invList) }} Stock Items)</td>
                    <td><strong>Remaining Feed Stock Value:</strong><br>₦{{ number_format($totInvFeedVal, 2) }}</td>
                    <td><strong>Remaining Medication Value:</strong><br>₦{{ number_format($totInvMedVal, 2) }}</td>
                    <td><strong>Total Store Value / Waste Loss:</strong><br><strong>₦{{ number_format($totInvRemVal, 2) }}</strong> Left | Waste: ₦{{ number_format($totWasteCost, 2) }} ({{ $lowStockCount }} Low/Empty)</td>
                </tr>
            </table>

            <h3>4A. Complete Feed &amp; Medication Balances</h3>
            <table>
                <thead>
                    <tr>
                        <th>Last Purchase</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th class="num">Initial Qty</th>
                        <th class="num">Consumed</th>
                        <th class="num">Remaining Qty</th>
                        <th class="num">Stock %</th>
                        <th class="num">Cumulative Cost</th>
                        <th class="num">Unit Cost</th>
                        <th class="num">Remaining Value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invList as $it)
                        <tr>
                            <td>{{ $it['purchase_date'] ?? '' }}</td>
                            <td><strong>{{ $it['item_name'] }}</strong></td>
                            <td>{{ strtoupper($it['category']) }}</td>
                            <td class="num">{{ number_format((float)$it['initial_bulk'], 2) }} {{ $it['bulk_unit_label'] }}<br><span class="muted">({{ number_format((float)$it['initial_quantity_g_or_ml'], 0) }} {{ $it['unit_label'] }})</span></td>
                            <td class="num">{{ number_format((float)($it['total_consumed'] ?? 0) / 1000, 2) }} {{ $it['bulk_unit_label'] }}</td>
                            <td class="num"><strong>{{ number_format((float)$it['remaining_bulk'], 2) }} {{ $it['bulk_unit_label'] }}</strong><br><span class="muted">({{ number_format((float)$it['total_quantity_g_or_ml'], 0) }} {{ $it['unit_label'] }})</span></td>
                            <td class="num">{{ number_format((float)$it['stock_pct'], 1) }}%</td>
                            <td class="num">₦{{ number_format((float)$it['total_cost'], 2) }}</td>
                            <td class="num">₦{{ number_format((float)$it['cost_per_kg_or_l'], 2) }}/{{ $it['bulk_unit_label'] }}<br><span class="muted">(₦{{ number_format((float)$it['unit_cost_per_g_or_ml'], 4) }}/{{ $it['unit_label'] }})</span></td>
                            <td class="num"><strong>₦{{ number_format((float)$it['remaining_value'], 2) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" style="text-align:center;">No inventory items recorded yet.</td></tr>
                    @endforelse
                    @if (!empty($invList))
                        <tr class="pdf-total-row">
                            <td colspan="7"><strong>STORE INVENTORY TOTALS ({{ count($invList) }} Items)</strong></td>
                            <td class="num"><strong>₦{{ number_format($totInvCumCost, 2) }}</strong></td>
                            <td class="num">—</td>
                            <td class="num"><strong>₦{{ number_format($totInvRemVal, 2) }}</strong></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if (!empty($allPurchaseAndRestockRows))
            <div class="pdf-chunk">
                <h3>4B. Complete Stock Purchase &amp; Restock History Ledger ({{ count($allPurchaseAndRestockRows) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Type</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th class="num">Quantity Added</th>
                            <th class="num">Amount Paid</th>
                            <th class="num">Balance After</th>
                            <th class="num">Weighted Unit Cost</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($allPurchaseAndRestockRows as $_rl)
                            <tr>
                                <td>{{ $_rl['date'] ?? '' }}</td>
                                <td><strong>{{ $_rl['type'] ?? 'Restock' }}</strong></td>
                                <td><strong>{{ $_rl['_item_name'] }}</strong></td>
                                <td>{{ $_rl['_category'] }}</td>
                                <td class="num">+{{ $_rl['display_qty'] ?? '' }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($_rl['amount_paid'] ?? 0), 2) }}</strong></td>
                                <td class="num">{{ number_format((float)($_rl['balance_after'] ?? 0), 1) }} {{ $_rl['_unit_label'] }}</td>
                                <td class="num">₦{{ number_format((float)($_rl['unit_cost_after'] ?? 0), 4) }}/{{ $_rl['_unit_label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (!empty($wasteList))
            <div class="pdf-chunk">
                <h3>4C. Store Damaged / Wasted Stock Ledger ({{ count($wasteList) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Item Name</th>
                            <th>Reason / Incident</th>
                            <th class="num">Wasted Quantity</th>
                            <th class="num">Loss Value (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($wasteList as $_wl)
                            <tr>
                                <td>{{ $_wl['waste_date'] ?? '' }}</td>
                                <td><strong>{{ $_wl['item_name'] ?? '' }}</strong></td>
                                <td>{{ $_wl['reason'] ?? '' }}</td>
                                <td class="num">{{ number_format((float)($_wl['quantity_g_or_ml'] ?? 0), 1) }} {{ $_wl['unit_label'] ?? '' }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($_wl['waste_cost'] ?? 0), 2) }}</strong></td>
                            </tr>
                        @endforeach
                        <tr class="pdf-total-row">
                            <td colspan="4"><strong>TOTAL DAMAGED / WASTED STOCK LOSS</strong></td>
                            <td class="num"><strong>₦{{ number_format($totWasteCost, 2) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- ===================================================================== -->
    <!-- 5. COMMERCIAL SALES & RECEIVABLES TEMPLATE                            -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_sales">
        <div class="pdf-chunk">
            <h2>5. Commercial Bird Sales, Client Hatchery Billing &amp; Receivables Ledger</h2>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Bird Sales ({{ count($allSalesEnriched) }} Invoices):</strong><br>Billed: ₦{{ number_format($totProdRev, 2) }} | Paid: ₦{{ number_format($totProdPaid, 2) }} | Due: ₦{{ number_format($totProdDue, 2) }}</td>
                    <td><strong>Client Hatching Service ({{ count($clientIncBatches) }}):</strong><br>Billed: ₦{{ number_format($totClientFee, 2) }} | Paid: ₦{{ number_format($totClientPaid, 2) }} | Due: ₦{{ number_format($totClientDue, 2) }}</td>
                    <td><strong>Egg Stockroom Sales ({{ count($eggsOv['sales'] ?? []) }}):</strong><br>Billed: ₦{{ number_format((float)($eggsOv['summary']['egg_sales_billed'] ?? 0), 2) }} | Due: ₦{{ number_format((float)($eggsOv['summary']['egg_sales_receivables'] ?? 0), 2) }}</td>
                    <td><strong>Combined Whole-Farm Totals:</strong><br>Billed: <strong>₦{{ number_format((float)($fin['total_sales_billed'] ?? 0), 2) }}</strong> | Collected: <strong>₦{{ number_format((float)($fin['cash_collected'] ?? 0), 2) }}</strong> | Due: <strong>₦{{ number_format((float)($fin['accounts_receivable'] ?? 0), 2) }}</strong></td>
                </tr>
            </table>

            <h3>5A. Commercial Bird Sales Invoices ({{ count($allSalesEnriched) }})</h3>
            <table>
                <thead>
                    <tr>
                        <th>Sale Date</th>
                        <th>Batch &amp; Breed</th>
                        <th>Customer &amp; Contact</th>
                        <th class="num">Birds Sold</th>
                        <th class="num">Unit Price</th>
                        <th class="num">Total Invoice</th>
                        <th class="num">Amount Paid</th>
                        <th class="num">Balance Due</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($allSalesEnriched as $sl)
                        @php
                            $slTot = (float)($sl['total_amount'] ?? 0);
                            $slPaid = isset($sl['amount_paid']) ? (float)$sl['amount_paid'] : (($sl['payment_status'] ?? '') === 'Paid' ? $slTot : 0.0);
                            $slDue = isset($sl['balance_due']) ? (float)$sl['balance_due'] : max(0.0, $slTot - $slPaid);
                        @endphp
                        <tr>
                            <td>{{ $sl['sale_date'] ?? '' }}</td>
                            <td><strong>{{ $sl['batch_code'] ?? '' }}</strong><br><span class="muted">{{ $sl['flock_type'] ?? '' }}</span></td>
                            <td><strong>{{ $sl['buyer_name'] ?? 'Customer' }}</strong> {{ !empty($sl['buyer_contact']) ? '(' . $sl['buyer_contact'] . ')' : '' }}</td>
                            <td class="num">{{ number_format((int)($sl['birds_sold'] ?? 0)) }}</td>
                            <td class="num">₦{{ number_format((float)($sl['unit_price'] ?? 0), 2) }}</td>
                            <td class="num"><strong>₦{{ number_format($slTot, 2) }}</strong></td>
                            <td class="num">₦{{ number_format($slPaid, 2) }}</td>
                            <td class="num">₦{{ number_format($slDue, 2) }}</td>
                            <td>{{ $sl['payment_status'] ?? 'Paid' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" style="text-align:center;">No commercial bird sales recorded yet.</td></tr>
                    @endforelse
                    @if (!empty($allSalesEnriched))
                        <tr class="pdf-total-row">
                            <td colspan="3"><strong>BIRD SALES TOTALS</strong></td>
                            <td class="num"><strong>{{ number_format($totProdSold) }}</strong></td>
                            <td class="num">—</td>
                            <td class="num"><strong>₦{{ number_format($totProdRev, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdPaid, 2) }}</strong></td>
                            <td class="num"><strong>₦{{ number_format($totProdDue, 2) }}</strong></td>
                            <td>—</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if (!empty($clientIncBatches))
            <div class="pdf-chunk">
                <h3>5B. Client Hatchery Service Contracts &amp; Receivables ({{ count($clientIncBatches) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Intake Date</th>
                            <th>Batch Code</th>
                            <th>Client Name &amp; Contact</th>
                            <th>Species</th>
                            <th class="num">Eggs Set</th>
                            <th class="num">Rate / Egg</th>
                            <th class="num">Service Fee</th>
                            <th class="num">Amount Paid</th>
                            <th class="num">Balance Due</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clientIncBatches as $cb)
                            @php
                                $cbEggs = max(1, (int)($cb['eggs_set'] ?? 1));
                                $cbFee = (float)($cb['service_fee'] ?? 0);
                            @endphp
                            <tr>
                                <td>{{ $cb['start_date'] }}</td>
                                <td><strong>{{ $cb['batch_code'] }}</strong> ({{ $cb['status'] }})</td>
                                <td><strong>{{ $cb['client_name'] ?: ($cb['parent_flock_info'] ?? 'Client') }}</strong> {{ !empty($cb['client_phone']) ? '(' . $cb['client_phone'] . ')' : '' }}</td>
                                <td>{{ $cb['species_label'] ?? ucfirst($cb['species'] ?? 'Poultry') }}</td>
                                <td class="num">{{ number_format((int)$cb['eggs_set']) }}</td>
                                <td class="num">₦{{ number_format($cbFee / $cbEggs, 2) }}</td>
                                <td class="num"><strong>₦{{ number_format($cbFee, 2) }}</strong></td>
                                <td class="num">₦{{ number_format((float)$cb['amount_paid'], 2) }}</td>
                                <td class="num"><strong>₦{{ number_format((float)$cb['balance_due'], 2) }}</strong></td>
                                <td>{{ $cb['payment_status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if (!empty($eggsOv['sales']))
            <div class="pdf-chunk">
                <h3>5C. Commercial Egg Sales Ledger ({{ count($eggsOv['sales']) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Source</th>
                            <th>Customer</th>
                            <th class="num">Eggs Sold</th>
                            <th class="num">Total Invoice</th>
                            <th class="num">Paid</th>
                            <th class="num">Balance Due</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($eggsOv['sales'] as $es)
                            <tr>
                                <td>{{ $es['sale_date'] ?? '' }}</td>
                                <td>{{ $es['flock_code'] ?? 'POOL' }} ({{ $es['flock_name'] ?? '' }})</td>
                                <td><strong>{{ $es['buyer_name'] ?? 'Customer' }}</strong></td>
                                <td class="num">{{ number_format((int)($es['total_eggs'] ?? 0)) }} pcs ({{ (int)($es['crates'] ?? 0) }} cr)</td>
                                <td class="num"><strong>₦{{ number_format((float)($es['total_amount'] ?? 0), 2) }}</strong></td>
                                <td class="num">₦{{ number_format((float)($es['amount_paid'] ?? 0), 2) }}</td>
                                <td class="num">₦{{ number_format((float)($es['balance_due'] ?? 0), 2) }}</td>
                                <td>{{ $es['payment_status'] ?? 'Paid' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- ===================================================================== -->
    <!-- 6. EGGS STOCKROOM, FIXED ASSETS & GENERAL OVERHEAD TEMPLATE           -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_eggs_assets">
        <div class="pdf-chunk">
            <h2>6. Eggs Stockroom, Fixed Assets Capital Register &amp; General Farm Overhead</h2>
            <table class="pdf-kpi-table">
                <tr>
                    <td><strong>Eggs Available in Stockroom:</strong><br>{{ number_format((int)($eggsOv['summary']['available_eggs'] ?? 0)) }} pcs ({{ number_format((int)($eggsOv['summary']['available_crates'] ?? 0)) }} crates, {{ (int)($eggsOv['summary']['available_loose'] ?? 0) }} loose)</td>
                    <td><strong>Eggs Collected / Set / Sold:</strong><br>{{ number_format((int)($eggsOv['summary']['total_good_eggs'] ?? 0)) }} Collected | {{ number_format((int)($eggsOv['summary']['total_transferred_eggs'] ?? 0)) }} to Incubator | {{ number_format((int)($eggsOv['summary']['total_sold_eggs'] ?? 0)) }} Sold</td>
                    <td><strong>Fixed Capital Assets ({{ count($fin['fixed_assets'] ?? []) }}):</strong><br><strong>₦{{ number_format((float)($fin['fixed_capital_total'] ?? 0), 2) }}</strong> (Dep: ₦{{ number_format((float)($fin['monthly_depreciation'] ?? 0), 2) }}/mo)</td>
                    <td><strong>Annual Rent &amp; General Overhead:</strong><br>Rent: <strong>₦{{ number_format((float)($fin['annual_farm_rent'] ?? 0), 2) }}/yr</strong> | Overhead: <strong>₦{{ number_format($totGenExp, 2) }}</strong></td>
                </tr>
            </table>

            <h3>6A. Fixed Assets Capital Register ({{ count($fin['fixed_assets'] ?? []) }})</h3>
            <table>
                <thead>
                    <tr>
                        <th>Acquisition Date</th>
                        <th>Fixed Asset Name</th>
                        <th>Category</th>
                        <th class="num">Useful Life</th>
                        <th class="num">Monthly Dep.</th>
                        <th>Notes / Source</th>
                        <th class="num">Purchase Cost (₦)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($fin['fixed_assets'] ?? [] as $fa)
                        <tr>
                            <td>{{ $fa['acquisition_date'] ?? '' }}</td>
                            <td><strong>{{ $fa['asset_name'] ?? '' }}</strong></td>
                            <td>{{ $fa['category'] ?? '' }}</td>
                            <td class="num">{{ (int)($fa['useful_life_months'] ?? 36) }} mos</td>
                            <td class="num">₦{{ number_format((float)($fa['monthly_depreciation'] ?? 0), 2) }}</td>
                            <td>{{ $fa['notes'] ?? '' }}</td>
                            <td class="num"><strong>₦{{ number_format((float)($fa['purchase_cost'] ?? 0), 2) }}</strong></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="text-align:center;">No fixed assets registered yet.</td></tr>
                    @endforelse
                    @if (!empty($fin['fixed_assets']))
                        <tr class="pdf-total-row">
                            <td colspan="4"><strong>TOTAL FIXED CAPITAL ASSETS ({{ count($fin['fixed_assets']) }} Assets)</strong></td>
                            <td class="num"><strong>₦{{ number_format((float)($fin['monthly_depreciation'] ?? 0), 2) }}/mo</strong></td>
                            <td>—</td>
                            <td class="num"><strong>₦{{ number_format((float)($fin['fixed_capital_total'] ?? 0), 2) }}</strong></td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        @if (!empty($genExpList))
            <div class="pdf-chunk">
                <h3>6B. General Farm Overhead Expenses Ledger ({{ count($genExpList) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th class="num">Amount (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($genExpList as $_ge)
                            <tr>
                                <td>{{ $_ge['expense_date'] ?? '' }}</td>
                                <td>{{ $_ge['category'] ?? '' }}</td>
                                <td>{{ $_ge['description'] ?? '' }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($_ge['amount'] ?? 0), 2) }}</strong></td>
                            </tr>
                        @endforeach
                        <tr class="pdf-total-row">
                            <td colspan="3"><strong>TOTAL GENERAL FARM OVERHEAD (Plus Annual Farm Rent: ₦{{ number_format((float)($fin['annual_farm_rent'] ?? 0), 2) }})</strong></td>
                            <td class="num"><strong>₦{{ number_format($totGenExp, 2) }}</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif

        @if (!empty($eggsOv['egg_sources']))
            <div class="pdf-chunk">
                <h3>6C. Egg Stockroom Flock Sources ({{ count($eggsOv['egg_sources']) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Batch / Flock</th>
                            <th>Species</th>
                            <th class="num">Good Eggs Collected</th>
                            <th class="num">Cracked</th>
                            <th class="num">Sent to Incubator</th>
                            <th class="num">Sold</th>
                            <th class="num">Available in Store</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($eggsOv['egg_sources'] as $esrc)
                            <tr>
                                <td><strong>{{ $esrc['batch_code'] }}</strong> ({{ $esrc['flock_name'] }})</td>
                                <td>{{ $esrc['species_label'] ?? '' }}</td>
                                <td class="num">{{ number_format((int)$esrc['total_good_eggs']) }}</td>
                                <td class="num">{{ number_format((int)$esrc['total_cracked_eggs']) }}</td>
                                <td class="num">{{ number_format((int)$esrc['transferred_eggs']) }}</td>
                                <td class="num">{{ number_format((int)$esrc['sold_eggs']) }}</td>
                                <td class="num"><strong>{{ number_format((int)$esrc['available_eggs']) }} pcs ({{ (int)$esrc['available_crates'] }} cr)</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- ===================================================================== -->
    <!-- 7. MASTER ALL-IN-ONE TEMPLATE (Assembled dynamically from 1..6)       -->
    <!-- ===================================================================== -->
    <div id="pdfTpl_master"></div>

    <!-- ===================================================================== -->
    <!-- 8. SINGLE PRODUCTION BATCH COMPLETE DOSSIER TEMPLATES                 -->
    <!-- ===================================================================== -->
    @foreach ($prodList as $pb)
        @php
            $bm = $pb['metrics'];
            $bRev = (float)($bm['realized_revenue'] ?? 0);
            $bDue = (float)($bm['total_receivables'] ?? 0);
            $bPaid = max(0.0, round($bRev - $bDue, 2));
            $bLogs = $pb['logs'] ?? [];
            $bLogChunks = !empty($bLogs) ? array_chunk($bLogs, 32) : [[]];
        @endphp
        <div id="pdfTpl_batch_{{ (int)$pb['id'] }}">
            <div class="pdf-chunk">
                <h2>Production Flock Complete Dossier — {{ $pb['batch_code'] }} ({{ $pb['flock_type'] }})</h2>
                <p class="subnote">
                    Status: <strong>{{ $pb['status'] }}</strong> • Start Date: <strong>{{ $pb['start_date'] }}</strong> • Current Age: <strong>Day {{ $pb['age_days'] }} (Week {{ $pb['age_weeks'] }})</strong> •
                    Initial Birds: <strong>{{ number_format((int)$bm['initial_birds']) }}</strong> | Mortality: <strong>{{ number_format((int)$bm['total_mortality']) }}</strong> ({{ number_format((float)($bm['mortality_pct'] ?? 0), 1) }}%) |
                    Birds Sold: <strong>{{ number_format((int)$bm['total_birds_sold']) }}</strong> | Live In-House: <strong>{{ number_format((int)$bm['current_in_house_birds']) }}</strong>
                </p>
                <table class="pdf-kpi-table">
                    <tr>
                        <td><strong>DOC / Incubation Base Cost:</strong><br>₦{{ number_format((float)$bm['incubation_cost'], 2) }}</td>
                        <td><strong>Feed Consumed ({{ number_format((float)($bm['total_feed_kg'] ?? 0), 2) }} kg):</strong><br>₦{{ number_format((float)$bm['total_feed_cost'], 2) }} (Wasted: {{ \App\Core\FarmService::fmtQty((float)($bm['total_wasted_feed_grams'] ?? 0)) }}g)</td>
                        <td><strong>Medications &amp; Vaccines:</strong><br>₦{{ number_format((float)$bm['total_med_cost'], 2) }}</td>
                        <td><strong>Labor + Sanitation + Water:</strong><br>₦{{ number_format((float)($bm['total_labor_cost'] ?? 0) + (float)($bm['total_sanitation_cost'] ?? 0) + (float)($bm['total_water_other_cost'] ?? 0), 2) }} ({{ number_format((float)($bm['total_water_liters'] ?? 0), 1) }} L water)</td>
                    </tr>
                    <tr class="pdf-highlight-row">
                        <td><strong>Total Variable Flock Cost:</strong><br><strong>₦{{ number_format((float)$bm['total_accumulated_cost'], 2) }}</strong></td>
                        <td><strong>Live Cost / Target Price:</strong><br>₦{{ number_format((float)$bm['cost_per_bird'], 2) }} / ₦{{ number_format((float)($bm['target_selling_price'] ?? $bm['recommended_selling_price'] ?? 0), 2) }}</td>
                        <td><strong>Sales Billed (Paid / Due):</strong><br><strong>₦{{ number_format($bRev, 2) }}</strong> (₦{{ number_format($bPaid, 2) }} / ₦{{ number_format($bDue, 2) }})</td>
                        <td><strong>Realized Batch Gross Profit:</strong><br><strong>₦{{ number_format($bRev - (float)$bm['total_accumulated_cost'], 2) }}</strong></td>
                    </tr>
                </table>

                @if (!empty($pb['sales']))
                    <h3>Commercial Sales History ({{ count($pb['sales']) }})</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer &amp; Contact</th>
                                <th class="num">Birds Sold</th>
                                <th class="num">Unit Price</th>
                                <th class="num">Total Invoice</th>
                                <th class="num">Paid</th>
                                <th class="num">Balance Due</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pb['sales'] as $bsl)
                                @php
                                    $bsTot = (float)($bsl['total_amount'] ?? 0);
                                    $bsPaid = isset($bsl['amount_paid']) ? (float)$bsl['amount_paid'] : (($bsl['payment_status'] ?? '') === 'Paid' ? $bsTot : 0.0);
                                    $bsDue = isset($bsl['balance_due']) ? (float)$bsl['balance_due'] : max(0.0, $bsTot - $bsPaid);
                                @endphp
                                <tr>
                                    <td>{{ $bsl['sale_date'] ?? '' }}</td>
                                    <td><strong>{{ $bsl['buyer_name'] ?? 'Customer' }}</strong> {{ !empty($bsl['buyer_contact']) ? '(' . $bsl['buyer_contact'] . ')' : '' }}</td>
                                    <td class="num">{{ number_format((int)($bsl['birds_sold'] ?? 0)) }}</td>
                                    <td class="num">₦{{ number_format((float)($bsl['unit_price'] ?? 0), 2) }}</td>
                                    <td class="num"><strong>₦{{ number_format($bsTot, 2) }}</strong></td>
                                    <td class="num">₦{{ number_format($bsPaid, 2) }}</td>
                                    <td class="num">₦{{ number_format($bsDue, 2) }}</td>
                                    <td>{{ $bsl['payment_status'] ?? 'Paid' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @foreach ($bLogChunks as $blIdx => $bChunk)
                <div class="pdf-chunk">
                    <h3>Daily Telemetry Logs ({{ count($bLogs) }} Total){{ count($bLogChunks) > 1 ? ' — Part ' . ($blIdx + 1) . ' of ' . count($bLogChunks) : '' }}</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="num">Mort.</th>
                                <th class="num">Water (L)</th>
                                <th>Feed Consumed (&amp; Wasted)</th>
                                <th class="num">Feed Cost</th>
                                <th>Medications / Vaccines</th>
                                <th class="num">Med + Ops</th>
                                <th class="num">Daily Total</th>
                                <th>Clinical / House Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bChunk as $lg)
                                @php
                                    $bLgOps = (float)($lg['med_cost_calculated'] ?? 0) + (float)($lg['labor_cost'] ?? 0) + (float)($lg['sanitation_cost'] ?? 0) + (float)($lg['water_other_cost'] ?? 0);
                                @endphp
                                <tr>
                                    <td>{{ $lg['log_date'] }}</td>
                                    <td class="num">{{ (int)$lg['mortality_count'] }}</td>
                                    <td class="num">{{ \App\Core\FarmService::fmtQty((float)$lg['water_liters']) }} L</td>
                                    <td>
                                        {{ $lg['feed_item_name'] ?? 'None' }} ({{ \App\Core\FarmService::fmtQty((float)$lg['feed_grams']) }}g)
                                        @if ((float)($lg['wasted_feed_grams'] ?? 0) > 0)
                                            <span class="muted"> + {{ \App\Core\FarmService::fmtQty((float)$lg['wasted_feed_grams']) }}g wasted</span>
                                        @endif
                                    </td>
                                    <td class="num">₦{{ number_format((float)$lg['feed_cost_calculated'] + (float)($lg['wasted_feed_cost'] ?? 0), 2) }}</td>
                                    <td>{{ $lg['med_item_name'] ?? 'None' }}</td>
                                    <td class="num">₦{{ number_format($bLgOps, 2) }}</td>
                                    <td class="num"><strong>₦{{ number_format((float)$lg['daily_total_cost'], 2) }}</strong></td>
                                    <td>{{ $lg['notes'] ?? '' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="9" style="text-align:center;">No daily telemetry logs recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    @endforeach

    <!-- ===================================================================== -->
    <!-- 9. SINGLE INCUBATOR / CLIENT HATCHERY BATCH DOSSIER TEMPLATES         -->
    <!-- ===================================================================== -->
    @foreach ($incList as $ib)
        @php
            $im = $ib['metrics'];
            $isClientIb = (($ib['ownership_type'] ?? 'Farm') === 'Client');
            $ibEggsCount = max(1, (int)($ib['eggs_set'] ?? 1));
        @endphp
        <div id="pdfTpl_inc_batch_{{ (int)$ib['id'] }}">
            <div class="pdf-chunk">
                <h2>Incubator &amp; Hatchery Batch Dossier — {{ $ib['batch_code'] }} {{ $isClientIb ? '(CLIENT HATCHING CONTRACT)' : '(FARM HATCHERY BATCH)' }}</h2>
                <p class="subnote">
                    Species: <strong>{{ $ib['species_label'] ?? ucfirst($ib['species'] ?? 'Poultry') }}</strong> •
                    Setter Machine: <strong>{{ $ib['setter_id'] ?? 'Setter A' }}</strong> •
                    Ownership:
                    @if ($isClientIb)
                        <strong>Client — {{ $ib['client_name'] ?: ($ib['parent_flock_info'] ?? 'Customer') }}</strong> {{ !empty($ib['client_phone']) ? '(' . $ib['client_phone'] . ')' : '' }}
                    @else
                        <strong>Farm ({{ $ib['parent_flock_info'] ?? 'Blackswan Breeder' }})</strong>
                    @endif
                    <br>
                    Intake Date: <strong>{{ $ib['start_date'] }}</strong> • Progress: <strong>Day {{ $ib['incubation_day'] }} of {{ $ib['total_days'] }} ({{ $ib['current_stage'] }})</strong> •
                    Transfer Date: <strong>{{ $ib['expected_transfer_date'] }}</strong> • Expected Hatch Date: <strong>{{ $ib['expected_hatch_date'] }}</strong> • Status: <strong>{{ $ib['status'] }}</strong>
                </p>

                <table class="pdf-kpi-table">
                    <tr>
                        <td><strong>Eggs Set in Setter:</strong><br><strong>{{ number_format((int)$ib['eggs_set']) }} eggs</strong></td>
                        <td><strong>Candling Removals ({{ (int)$im['total_removed'] }}):</strong><br>Clear: {{ (int)$im['infertiles'] }} | Early Dead: {{ (int)$im['early_deaths'] }} | Cracked: {{ (int)$im['cracked'] }} | DIS: {{ (int)$im['candling_dis'] }}</td>
                        <td><strong>Viable Eggs Remaining:</strong><br><strong>{{ number_format((int)$im['viable_eggs_remaining']) }} viable eggs</strong></td>
                        <td><strong>Fertility / Hatchability:</strong><br>{{ number_format((float)$im['fertility_rate'], 1) }}% Fertility / {{ number_format((float)$im['hatchability_rate'], 1) }}% Hatch ({{ (int)$im['live_chicks'] }} chicks)</td>
                    </tr>
                    <tr class="pdf-highlight-row">
                        <td><strong>Egg Purchase Cost:</strong><br>₦{{ number_format((float)$ib['egg_cost'], 2) }}</td>
                        <td><strong>Gas ({{ number_format((float)$im['gas_weight_kg'], 1) }} kg) &amp; Maintenance:</strong><br>Gas: ₦{{ number_format((float)$im['gas_cost'], 2) }} | Maint: ₦{{ number_format((float)$im['repair_cost'], 2) }}</td>
                        <td><strong>Total Farm Incubation Spend:</strong><br><strong>₦{{ number_format((float)$im['total_incubation_cost'], 2) }}</strong> (₦{{ number_format((float)$im['cost_per_chick'], 2) }}/unit)</td>
                        <td>
                            @if ($isClientIb)
                                <strong>Client Service Invoice (@ ₦{{ number_format((float)$ib['service_fee'] / $ibEggsCount, 2) }}/egg):</strong><br>
                                Fee: <strong>₦{{ number_format((float)$ib['service_fee'], 2) }}</strong> | Paid: ₦{{ number_format((float)$ib['amount_paid'], 2) }} | Due: <strong>₦{{ number_format((float)$ib['balance_due'], 2) }}</strong> ({{ $ib['payment_status'] }})
                            @else
                                <strong>Linked Production Transfer:</strong><br>
                                {{ !empty($ib['linked_production_batch']) ? ($ib['linked_production_batch']['batch_code'] . ' (' . $ib['linked_production_batch']['flock_type'] . ')') : 'Not yet transferred to production' }}
                            @endif
                        </td>
                    </tr>
                </table>

                @if (!empty($ib['breakout']) && is_array($ib['breakout']))
                    @php $brk = $ib['breakout']; @endphp
                    <h3>Final Hatch Breakout Summary ({{ $brk['breakout_date'] ?? '' }})</h3>
                    <table>
                        <thead>
                            <tr>
                                <th>Breakout Date</th>
                                <th class="num">Live Chicks Hatched</th>
                                <th class="num">Culls</th>
                                <th class="num">Dead-in-Shell</th>
                                <th class="num">Unhatched Fertile</th>
                                <th class="num">Fertility %</th>
                                <th class="num">Hatchability %</th>
                                <th class="num">Final Cost / Chick</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>{{ $brk['breakout_date'] ?? '' }}</td>
                                <td class="num"><strong>{{ number_format((int)($brk['live_chicks'] ?? 0)) }}</strong></td>
                                <td class="num">{{ (int)($brk['culls'] ?? 0) }}</td>
                                <td class="num">{{ (int)($brk['dead_in_shell'] ?? 0) }}</td>
                                <td class="num">{{ (int)($brk['unhatched_fertile'] ?? 0) }}</td>
                                <td class="num">{{ number_format((float)($brk['fertility_rate'] ?? 0), 1) }}%</td>
                                <td class="num">{{ number_format((float)($brk['hatchability_rate'] ?? 0), 1) }}%</td>
                                <td class="num"><strong>₦{{ number_format((float)($brk['cost_per_chick'] ?? 0), 2) }}</strong></td>
                            </tr>
                        </tbody>
                    </table>
                @endif

                <h3>Candling &amp; Fertility Inspection Logs ({{ count($ib['logs'] ?? []) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Inspection Date</th>
                            <th class="num">Infertiles (Clear)</th>
                            <th class="num">Early Deaths</th>
                            <th class="num">Cracked</th>
                            <th class="num">Dead-in-Shell</th>
                            <th>Candling Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ib['logs'] ?? [] as $cl)
                            <tr>
                                <td>{{ $cl['log_date'] ?? '' }}</td>
                                <td class="num">{{ (int)($cl['infertiles'] ?? 0) }}</td>
                                <td class="num">{{ (int)($cl['early_deaths'] ?? 0) }}</td>
                                <td class="num">{{ (int)($cl['cracked'] ?? 0) }}</td>
                                <td class="num">{{ (int)($cl['dead_in_shell'] ?? 0) }}</td>
                                <td>{{ $cl['notes'] ?? '' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align:center;">No candling inspections logged yet for {{ $ib['batch_code'] }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>

                <h3>Batch Gas &amp; Operational Expenses ({{ count($ib['expenses'] ?? []) }})</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Expense Date</th>
                            <th>Type</th>
                            <th class="num">Gas Weight</th>
                            <th>Description</th>
                            <th class="num">Amount (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ib['expenses'] ?? [] as $ex)
                            <tr>
                                <td>{{ $ex['expense_date'] ?? '' }}</td>
                                <td>{{ strtoupper((string)($ex['expense_type'] ?? 'gas')) }}</td>
                                <td class="num">{{ (float)($ex['gas_weight_kg'] ?? 0) > 0 ? (number_format((float)$ex['gas_weight_kg'], 2) . ' kg') : '—' }}</td>
                                <td>{{ $ex['description'] ?? '' }}</td>
                                <td class="num"><strong>₦{{ number_format((float)($ex['amount'] ?? 0), 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="text-align:center;">No gas or maintenance expenses allocated to {{ $ib['batch_code'] }} yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>

<script>
const BS_PDF_STYLES = `
    * { box-sizing: border-box; }
    html, body {
        margin: 0;
        padding: 0;
        background: #ffffff !important;
        color: #0f172a !important;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-size: 10.5px;
        line-height: 1.42;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .bs-report-root {
        width: 1040px;
        margin: 0 auto;
        padding: 10px 14px;
        background: #ffffff;
        color: #0f172a;
    }
    .bs-report-banner {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 2.5px solid #10b981;
        padding-bottom: 10px;
        margin-bottom: 14px;
    }
    .bs-report-brand {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.01em;
    }
    .bs-report-sub {
        font-size: 11.5px;
        font-weight: 600;
        color: #059669;
        margin-top: 2px;
    }
    .bs-report-meta {
        text-align: right;
        font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
        font-size: 10px;
        color: #475569;
    }
    .pdf-chunk {
        margin-bottom: 16px;
        background: #ffffff;
    }
    h2 {
        font-size: 14.5px;
        font-weight: 800;
        color: #0f172a;
        margin: 0 0 8px 0;
        padding: 6px 10px;
        background: #ecfdf5;
        border-left: 4px solid #10b981;
        border-radius: 4px;
    }
    h3 {
        font-size: 11.5px;
        font-weight: 800;
        color: #1e293b;
        margin: 12px 0 6px 0;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }
    p.subnote {
        font-size: 10.5px;
        color: #334155;
        margin: 0 0 10px 0;
        padding: 7px 10px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        font-size: 9.8px;
        background: #ffffff;
    }
    th, td {
        border: 1px solid #cbd5e1;
        padding: 5px 6px;
        vertical-align: top;
        text-align: left;
        color: #0f172a;
        word-break: break-word;
    }
    thead th {
        background: #f1f5f9;
        font-weight: 800;
        color: #0f172a;
        font-size: 9.5px;
    }
    tbody tr:nth-child(even) {
        background: #fcfcfd;
    }
    th.num, td.num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }
    .pdf-kpi-table td {
        width: 25%;
        padding: 7px 8px;
        font-size: 10px;
        background: #ffffff;
    }
    .pdf-highlight-row td {
        background: #ecfdf5 !important;
        border-color: #6ee7b7;
    }
    .pdf-total-row td {
        background: #f1f5f9 !important;
        border-top: 2px solid #64748b;
        font-weight: 800;
    }
    .muted {
        color: #64748b;
        font-size: 9px;
    }
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .bs-report-root { width: 100%; padding: 0; }
        tr { page-break-inside: avoid; break-inside: avoid; }
        h2, h3 { page-break-after: avoid; break-after: avoid; }
    }
`;

function switchReportsLibraryTab(tab) {
    const repPanel = document.getElementById('panelReportsCenter');
    const libPanel = document.getElementById('panelResearchLibrary');
    const repBtn = document.getElementById('tabBtnReports');
    const libBtn = document.getElementById('tabBtnLibrary');
    if (!repPanel || !libPanel || !repBtn || !libBtn) return;

    const activeCls = ['bg-emerald-500', 'text-slate-950', 'shadow-sm'];
    const idleCls = ['text-slate-600', 'dark:text-slate-300'];

    if (tab === 'library') {
        repPanel.classList.add('hidden');
        libPanel.classList.remove('hidden');
        libBtn.classList.add(...activeCls);
        libBtn.classList.remove(...idleCls);
        repBtn.classList.remove(...activeCls);
        repBtn.classList.add(...idleCls);
    } else {
        libPanel.classList.add('hidden');
        repPanel.classList.remove('hidden');
        repBtn.classList.add(...activeCls);
        repBtn.classList.remove(...idleCls);
        libBtn.classList.remove(...activeCls);
        libBtn.classList.add(...idleCls);
    }
}

function filterLibraryBooks() {
    const q = (document.getElementById('librarySearchInput')?.value || '').toLowerCase().trim();
    const cat = document.getElementById('libraryCategoryFilter')?.value || 'ALL';
    document.querySelectorAll('.library-book-card').forEach((card) => {
        const hay = card.dataset.title || '';
        const c = card.dataset.category || '';
        const matchQ = !q || hay.includes(q);
        const matchCat = (cat === 'ALL') || (c === cat);
        card.classList.toggle('hidden', !(matchQ && matchCat));
    });
}

function openInAppPdfReader(url, title) {
    const modal = document.getElementById('inAppPdfReaderModal');
    const frame = document.getElementById('pdfReaderFrame');
    const titleEl = document.getElementById('pdfReaderTitle');
    const dlBtn = document.getElementById('pdfReaderDownloadBtn');
    const tabBtn = document.getElementById('pdfReaderNewTabBtn');
    if (!modal || !frame) return;
    if (titleEl) titleEl.textContent = title || 'Research PDF';
    if (dlBtn) dlBtn.href = url;
    if (tabBtn) tabBtn.href = url;
    frame.src = url;
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeInAppPdfReader() {
    const modal = document.getElementById('inAppPdfReaderModal');
    const frame = document.getElementById('pdfReaderFrame');
    if (frame) frame.src = 'about:blank';
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function getRawTemplateBodyHtml(tplId) {
    if (tplId === 'pdfTpl_master') {
        const parts = ['pdfTpl_finance', 'pdfTpl_production', 'pdfTpl_incubator', 'pdfTpl_inventory', 'pdfTpl_sales', 'pdfTpl_eggs_assets'];
        return parts
            .map((id) => document.getElementById(id)?.innerHTML || '')
            .filter((s) => s.trim() !== '')
            .join('\n');
    }
    const el = document.getElementById(tplId);
    return el ? el.innerHTML : '';
}

function buildFullReportHtml(tplId, reportTitle) {
    const bodyHtml = getRawTemplateBodyHtml(tplId);
    const cleanTitle = reportTitle || 'Official Farm Audit & Financial Report';
    return `
        <div class="bs-report-root">
            <div class="bs-report-banner pdf-banner-block">
                <div>
                    <div class="bs-report-brand">Blackswan Farms and General Enterprises</div>
                    <div class="bs-report-sub">${cleanTitle}</div>
                </div>
                <div class="bs-report-meta">
                    Generated: {{ date('Y-m-d H:i') }} WAT<br>
                    Precision Hatchery &amp; Lifecycle Financial Ledger
                </div>
            </div>
            ${bodyHtml}
        </div>
    `;
}

function openReportPreviewModal(tplId, title, filename) {
    const raw = getRawTemplateBodyHtml(tplId);
    if (!raw || raw.trim() === '') {
        alert('No data found for the selected report.');
        return;
    }
    const modal = document.getElementById('inAppReportPreviewModal');
    const titleEl = document.getElementById('reportPreviewTitle');
    const bodyEl = document.getElementById('reportPreviewBody');
    const dlBtn = document.getElementById('reportPreviewDownloadBtn');
    const prBtn = document.getElementById('reportPreviewPrintBtn');
    if (!modal || !bodyEl) return;

    if (titleEl) titleEl.textContent = title || 'Report Preview';
    bodyEl.innerHTML = `<style>${BS_PDF_STYLES}</style>` + buildFullReportHtml(tplId, title);
    if (dlBtn) {
        dlBtn.onclick = () => downloadSectionAsPdf(tplId, filename || 'Blackswan_Report.pdf', dlBtn, title);
    }
    if (prBtn) {
        prBtn.onclick = () => printSectionReport(tplId, title);
    }
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeReportPreviewModal() {
    const modal = document.getElementById('inAppReportPreviewModal');
    const bodyEl = document.getElementById('reportPreviewBody');
    if (bodyEl) bodyEl.innerHTML = '';
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function loadExternalScript(src) {
    return new Promise((resolve, reject) => {
        const existing = Array.from(document.querySelectorAll('script')).find((s) => s.src === src);
        if (existing) {
            if (existing.dataset.loaded === '1') return resolve();
            existing.addEventListener('load', () => resolve(), { once: true });
            existing.addEventListener('error', () => reject(new Error('Failed loading ' + src)), { once: true });
            return;
        }
        const s = document.createElement('script');
        s.src = src;
        s.onload = () => { s.dataset.loaded = '1'; resolve(); };
        s.onerror = () => reject(new Error('Failed loading ' + src));
        document.head.appendChild(s);
    });
}

async function ensurePdfEnginesLoaded() {
    if (!window.html2canvas) {
        await loadExternalScript('https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js');
    }
    if (!(window.jspdf && window.jspdf.jsPDF)) {
        await loadExternalScript('https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js');
    }
    return { html2canvas: window.html2canvas, jsPDF: window.jspdf.jsPDF };
}

/**
 * Isolated zero-scroll iframe + row-aware multi-page PDF generator.
 * Immune to main-window scrollY, dark-mode inheritance, overflow-x-clip, and GPU canvas height limits.
 */
async function downloadSectionAsPdf(tplId, filename, btnEl, reportTitle) {
    const rawHtml = getRawTemplateBodyHtml(tplId);
    if (!rawHtml || rawHtml.trim() === '') {
        alert('No data available to export for this report yet.');
        return;
    }

    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Building PDF...</span>';
    }

    let iframe = null;
    try {
        const { html2canvas, jsPDF } = await ensurePdfEnginesLoaded();
        const title = reportTitle || (filename || 'Blackswan_Report').replace(/\.pdf$/i, '').replace(/_/g, ' ');

        // Create an in-viewport, zero-scroll, pure-white isolated iframe so scrollY is ALWAYS 0
        iframe = document.createElement('iframe');
        iframe.setAttribute('aria-hidden', 'true');
        iframe.style.cssText = 'position:fixed;left:0;top:0;width:1080px;height:800px;opacity:0.01;pointer-events:none;z-index:-1;border:0;background:#ffffff;';
        document.body.appendChild(iframe);

        const idoc = iframe.contentDocument || iframe.contentWindow.document;
        idoc.open();
        idoc.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><style>${BS_PDF_STYLES}</style></head><body>${buildFullReportHtml(tplId, title)}</body></html>`);
        idoc.close();

        if (idoc.fonts && idoc.fonts.ready) {
            await idoc.fonts.ready;
        }
        await new Promise((r) => setTimeout(r, 80));

        const root = idoc.querySelector('.bs-report-root');
        const banner = idoc.querySelector('.pdf-banner-block');
        const chunks = Array.from(idoc.querySelectorAll('.pdf-chunk'));
        const blocksToRender = [];
        if (banner) blocksToRender.push(banner.cloneNode(true));
        if (chunks.length > 0) {
            chunks.forEach((c) => blocksToRender.push(c.cloneNode(true)));
        } else if (root) {
            blocksToRender.push(root.cloneNode(true));
        }
        // Clear root so each rendered stage sits alone at exact (0, 0) in idoc.body
        idoc.body.innerHTML = '';

        const pdf = new jsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4', compress: true });
        const pageWidthMm = 297;
        const pageHeightMm = 210;
        const marginX = 10;
        const marginTop = 9;
        const marginBottom = 13;
        const usableWidthMm = pageWidthMm - (marginX * 2);   // 277 mm
        const usableHeightMm = pageHeightMm - marginTop - marginBottom; // 188 mm

        let cursorYMm = marginTop;
        const scale = 2;

        // Group consecutive blocks up to ~2400px CSS height so canvas stays small & crisp
        let idx = 0;
        while (idx < blocksToRender.length) {
            const stage = idoc.createElement('div');
            stage.style.cssText = 'width:1040px;background:#ffffff;padding:4px 12px;margin:0;';
            idoc.body.appendChild(stage);

            let stageHeight = 0;
            while (idx < blocksToRender.length) {
                const candidate = blocksToRender[idx];
                stage.appendChild(candidate);
                const newH = stage.scrollHeight;
                if (stage.childNodes.length > 1 && newH > 2400) {
                    stage.removeChild(candidate);
                    break;
                }
                stageHeight = newH;
                idx++;
                if (stageHeight >= 2400) break;
            }

            const totalCssW = stage.offsetWidth || 1040;
            const totalCssH = Math.max(stage.scrollHeight, stage.offsetHeight, 10);
            iframe.style.height = (totalCssH + 60) + 'px';
            await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));

            // Collect row & heading Y boundaries inside stage so page cuts never slice text in half
            const stageRect = stage.getBoundingClientRect();
            const atomicBoxes = [];
            stage.querySelectorAll('tr, h2, h3, p.subnote, .bs-report-banner').forEach((el) => {
                const r = el.getBoundingClientRect();
                const top = r.top - stageRect.top;
                const bottom = r.bottom - stageRect.top;
                if (bottom > top) {
                    atomicBoxes.push({
                        top,
                        bottom,
                        isHeading: el.tagName === 'H2' || el.tagName === 'H3'
                    });
                }
            });
            atomicBoxes.sort((a, b) => a.top - b.top);

            const pxPerMm = totalCssW / usableWidthMm;

            const canvas = await html2canvas(stage, {
                scale,
                useCORS: true,
                backgroundColor: '#ffffff',
                scrollX: 0,
                scrollY: 0,
                width: totalCssW,
                height: totalCssH,
                windowWidth: 1080,
                windowHeight: totalCssH + 60,
                logging: false
            });

            stage.remove();

            let curCssY = 0;
            while (curCssY < totalCssH - 2) {
                let availMm = (marginTop + usableHeightMm) - cursorYMm;
                if (availMm < 22) {
                    pdf.addPage();
                    cursorYMm = marginTop;
                    availMm = usableHeightMm;
                }

                const maxSliceCssH = availMm * pxPerMm;
                let targetEndCssY = Math.min(totalCssH, curCssY + maxSliceCssH);

                if (targetEndCssY < totalCssH - 1) {
                    // Snap above any row/box that straddles targetEndCssY
                    for (let b = 0; b < atomicBoxes.length; b++) {
                        const box = atomicBoxes[b];
                        if (box.top > curCssY + 16 && box.top < targetEndCssY && box.bottom > targetEndCssY) {
                            targetEndCssY = Math.min(targetEndCssY, Math.floor(box.top) - 1);
                        }
                    }
                    // Prevent orphaned heading at very bottom of page slice
                    for (let b = 0; b < atomicBoxes.length; b++) {
                        const box = atomicBoxes[b];
                        if (box.isHeading && box.top > curCssY + 24 && box.bottom <= targetEndCssY && (targetEndCssY - box.bottom) < 34) {
                            targetEndCssY = Math.min(targetEndCssY, Math.floor(box.top) - 1);
                        }
                    }
                }

                // If even a single box couldn't fit in remaining space on a partially used page, move to a fresh page
                if (targetEndCssY <= curCssY + 12) {
                    if (cursorYMm > marginTop + 5) {
                        pdf.addPage();
                        cursorYMm = marginTop;
                        continue;
                    }
                    targetEndCssY = Math.min(totalCssH, curCssY + maxSliceCssH);
                }

                const sliceCssH = targetEndCssY - curCssY;
                const srcY = Math.max(0, Math.round(curCssY * scale));
                const srcH = Math.min(canvas.height - srcY, Math.max(1, Math.round(sliceCssH * scale)));
                if (srcH <= 0) break;

                const sliceCanvas = document.createElement('canvas');
                sliceCanvas.width = canvas.width;
                sliceCanvas.height = srcH;
                const ctx = sliceCanvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, sliceCanvas.width, sliceCanvas.height);
                ctx.drawImage(canvas, 0, srcY, canvas.width, srcH, 0, 0, canvas.width, srcH);

                const sliceMmH = (srcH / scale) / pxPerMm;
                const imgData = sliceCanvas.toDataURL('image/jpeg', 0.95);
                pdf.addImage(imgData, 'JPEG', marginX, cursorYMm, usableWidthMm, sliceMmH, undefined, 'FAST');

                cursorYMm += sliceMmH + 2;
                curCssY = targetEndCssY;
            }
        }

        // Stamp crisp vector footer on every page
        const totalPages = pdf.getNumberOfPages();
        pdf.setFont('helvetica', 'normal');
        pdf.setFontSize(8);
        pdf.setTextColor(100, 116, 139);
        for (let p = 1; p <= totalPages; p++) {
            pdf.setPage(p);
            pdf.text('Blackswan Farms and General Enterprises — Official Lifecycle Financial & Operational Report', marginX, pageHeightMm - 5);
            pdf.text(`Page ${p} of ${totalPages}`, pageWidthMm - marginX, pageHeightMm - 5, { align: 'right' });
        }

        pdf.save(filename || 'Blackswan_Report.pdf');
    } catch (err) {
        console.error('PDF export fallback triggered:', err);
        printSectionReport(tplId, reportTitle || filename);
    } finally {
        if (iframe && iframe.parentNode) {
            iframe.parentNode.removeChild(iframe);
        }
        if (btnEl) {
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
        }
    }
}

function printSectionReport(tplId, title) {
    const html = buildFullReportHtml(tplId, title);
    const win = window.open('', '_blank', 'width=1120,height=820');
    if (!win) {
        openReportPreviewModal(tplId, title, 'Blackswan_Report.pdf');
        return;
    }
    win.document.open();
    win.document.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>${title || 'Blackswan Report'}</title><style>${BS_PDF_STYLES}</style></head><body>${html}<script>window.onload=()=>setTimeout(()=>window.print(),300);<\/script></body></html>`);
    win.document.close();
}

function downloadSelectedBatchPdf(btnEl) {
    const sel = document.getElementById('singleBatchPdfSelect');
    if (!sel || !sel.value) {
        alert('Please select a production batch first.');
        return;
    }
    const opt = sel.options[sel.selectedIndex];
    const code = opt?.getAttribute('data-code') || 'Batch';
    downloadSectionAsPdf(sel.value, `Blackswan_${code}_Flock_Dossier_{{ date('Y-m-d') }}.pdf`, btnEl, `Production Flock Complete Dossier — ${code}`);
}

function previewSelectedBatchPdf() {
    const sel = document.getElementById('singleBatchPdfSelect');
    if (!sel || !sel.value) return;
    const opt = sel.options[sel.selectedIndex];
    const code = opt?.getAttribute('data-code') || 'Batch';
    openReportPreviewModal(sel.value, `Production Flock Complete Dossier — ${code}`, `Blackswan_${code}_Flock_Dossier_{{ date('Y-m-d') }}.pdf`);
}

function downloadSelectedIncBatchPdf(btnEl) {
    const sel = document.getElementById('singleIncBatchPdfSelect');
    if (!sel || !sel.value) {
        alert('Please select an incubator batch first.');
        return;
    }
    const opt = sel.options[sel.selectedIndex];
    const code = opt?.getAttribute('data-code') || 'Hatchery_Batch';
    downloadSectionAsPdf(sel.value, `Blackswan_${code}_Hatchery_Report_{{ date('Y-m-d') }}.pdf`, btnEl, `Incubator & Hatchery Batch Dossier — ${code}`);
}

function previewSelectedIncBatchPdf() {
    const sel = document.getElementById('singleIncBatchPdfSelect');
    if (!sel || !sel.value) return;
    const opt = sel.options[sel.selectedIndex];
    const code = opt?.getAttribute('data-code') || 'Hatchery_Batch';
    openReportPreviewModal(sel.value, `Incubator & Hatchery Batch Dossier — ${code}`, `Blackswan_${code}_Hatchery_Report_{{ date('Y-m-d') }}.pdf`);
}
</script>
@endsection

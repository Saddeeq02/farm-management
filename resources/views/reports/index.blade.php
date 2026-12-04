@extends('layouts.app')

@section('title', 'PDF Report Center & Research Library — Blackswan Farms and General Enterprises')
@section('page_heading', 'PDF Report Center & Research Library')
@section('page_subheading', 'Download any live farm ledger or whole-farm audit in PDF, and read or study your veterinary & farming textbooks.')

@section('content')
@php
    $fin = $wholeFarmFinancials ?? [];
    $prodList = $productionBatches ?? [];
    $incList = $incubationBatches ?? [];
    $invList = $inventoryItems ?? [];
    $wasteList = $inventoryWasteLogs ?? [];
    $eggsOv = $layersOverview ?? ['egg_sources' => [], 'transfers' => [], 'sales' => [], 'summary' => []];
    $genExpList = $generalExpenses ?? [];
    $books = $libraryItems ?? [];
    $initialTab = (($_GET['tab'] ?? '') === 'library') ? 'library' : 'reports';

    $batchCodeMap = [];
    foreach ($prodList as $_pb) {
        $batchCodeMap[(int)($_pb['id'] ?? 0)] = ($_pb['batch_code'] ?? '') . ' (' . ($_pb['flock_type'] ?? '') . ')';
    }
    $allSalesEnriched = [];
    foreach ($prodList as $_pb) {
        foreach ($_pb['sales'] ?? [] as $_sl) {
            $_sl['batch_label'] = ($_pb['batch_code'] ?? '') . ' • ' . ($_pb['flock_type'] ?? '');
            $allSalesEnriched[] = $_sl;
        }
    }
    usort($allSalesEnriched, fn($a, $b) => strcmp($b['sale_date'] ?? '', $a['sale_date'] ?? '') ?: ((int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0)));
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
                <p class="text-xs text-slate-500 dark:text-slate-400">One-click PDF downloads for every module + in-app library for reading &amp; research.</p>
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
                    Combines Whole-Farm Net Worth, Gross → Net Waterfall, Active &amp; Sold-Out Production Flocks, Incubator Batches, Feed &amp; Medication Stock, Sales Receipts, Eggs Stockroom, and Fixed Assets into a single executive PDF.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="downloadSectionAsPdf('pdfTpl_master', 'Blackswan_Complete_Master_Report_{{ date('Y-m-d') }}.pdf', this)"
                        class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-400 hover:to-teal-400 text-slate-950 text-xs font-mono font-bold shadow-md shadow-emerald-500/25 transition cursor-pointer flex items-center gap-2">
                    <i class="fa-solid fa-download"></i>
                    <span>Download Everything PDF</span>
                </button>
                <button type="button" onclick="printSectionReport('pdfTpl_master', 'Complete Master Farm Report')"
                        class="px-3.5 py-2.5 rounded-xl bg-white/80 dark:bg-slate-900/80 hover:bg-white dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border border-slate-300 dark:border-slate-700 text-xs font-mono font-semibold transition cursor-pointer flex items-center gap-1.5">
                    <i class="fa-solid fa-print"></i>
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
                        'desc' => 'Net worth at cost & market value, Gross → Net profit waterfall, all-batch ledger, and fixed assets.',
                    ],
                    [
                        'tpl' => 'pdfTpl_production',
                        'file' => 'Blackswan_Production_Flocks_Report_' . date('Y-m-d') . '.pdf',
                        'title' => 'Production Flocks & Telemetry',
                        'icon' => 'fa-kiwi-bird',
                        'accent' => 'cyan',
                        'stat' => count($prodList) . ' Total Batches (Active + Archive)',
                        'desc' => 'Every active & sold-out flock, live bird counts, mortality, feed eaten/wasted, variable cost/bird, and daily logs.',
                    ],
                    [
                        'tpl' => 'pdfTpl_incubator',
                        'file' => 'Blackswan_Incubator_Hatchery_Report_' . date('Y-m-d') . '.pdf',
                        'title' => 'Incubator & Hatchery Report',
                        'icon' => 'fa-egg',
                        'accent' => 'amber',
                        'stat' => count($incList) . ' Setter / Hatcher Batches',
                        'desc' => 'Farm & client egg batches, setter/hatcher days, candling logs, shared gas expenses, and hatch breakouts.',
                    ],
                    [
                        'tpl' => 'pdfTpl_inventory',
                        'file' => 'Blackswan_Inventory_Stock_Audit_' . date('Y-m-d') . '.pdf',
                        'title' => 'Feed & Medication Inventory Audit',
                        'icon' => 'fa-boxes-stacked',
                        'accent' => 'emerald',
                        'stat' => count($invList) . ' Stock Items + Restock History',
                        'desc' => 'Remaining g/ml balances, unit costs, restock purchase records, and damaged/wasted store stock.',
                    ],
                    [
                        'tpl' => 'pdfTpl_sales',
                        'file' => 'Blackswan_Sales_And_Receivables_' . date('Y-m-d') . '.pdf',
                        'title' => 'Commercial Sales & Receivables',
                        'icon' => 'fa-receipt',
                        'accent' => 'cyan',
                        'stat' => count($allSalesEnriched) . ' Sales • ₦' . number_format((float)($fin['total_sales_billed'] ?? 0), 0),
                        'desc' => 'All customer bird sales, unit prices, paid amounts, outstanding customer balances, and batch margins.',
                    ],
                    [
                        'tpl' => 'pdfTpl_eggs_assets',
                        'file' => 'Blackswan_Eggs_And_Fixed_Assets_' . date('Y-m-d') . '.pdf',
                        'title' => 'Eggs Stockroom & Fixed Assets',
                        'icon' => 'fa-vault',
                        'accent' => 'amber',
                        'stat' => number_format((int)($eggsOv['summary']['available_eggs'] ?? 0)) . ' Eggs • ' . count($fin['fixed_assets'] ?? []) . ' Fixed Assets',
                        'desc' => 'Available egg crates, egg sales/transfers, complete fixed assets register, annual rent, and general overhead.',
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
                        <button type="button" onclick="downloadSectionAsPdf('{{ $rc['tpl'] }}', '{{ $rc['file'] }}', this)"
                                class="flex-1 py-2 px-3 rounded-xl bg-slate-900 dark:bg-emerald-500 hover:bg-slate-800 dark:hover:bg-emerald-400 text-white dark:text-slate-950 text-xs font-mono font-bold transition cursor-pointer flex items-center justify-center gap-1.5">
                            <i class="fa-solid fa-file-pdf"></i>
                            <span>Download PDF</span>
                        </button>
                        <button type="button" onclick="printSectionReport('{{ $rc['tpl'] }}', '{{ addslashes($rc['title']) }}')"
                                class="py-2 px-3 rounded-xl bg-slate-200/80 dark:bg-slate-800 hover:bg-slate-300 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold transition cursor-pointer" title="Preview / Print">
                            <i class="fa-solid fa-print"></i>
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
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-2">Select any active or sold-out flock to download its standalone P&amp;L, sales, and daily telemetry PDF.</p>
                    <select id="singleBatchPdfSelect" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs font-mono">
                        @foreach ($prodList as $pb)
                            <option value="{{ (int)$pb['id'] }}" data-code="{{ $pb['batch_code'] }}">
                                {{ $pb['batch_code'] }} — {{ $pb['flock_type'] }} ({{ $pb['status'] }} • {{ number_format((int)$pb['metrics']['current_in_house_birds']) }} live / {{ number_format((int)$pb['metrics']['total_birds_sold']) }} sold)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="downloadSelectedBatchPdf(this)"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-cyan-500 hover:bg-cyan-400 text-slate-950 text-xs font-mono font-bold shadow-sm transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Flock PDF</span>
                    </button>
                    <button type="button" onclick="printSelectedBatchPdf()"
                            class="px-3.5 py-2.5 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold cursor-pointer">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                </div>
            </div>

            <div class="glass-card rounded-2xl p-5 border border-amber-500/30 flex flex-col justify-between gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-900 dark:text-white mb-1">
                        <i class="fa-solid fa-egg text-amber-500 mr-1"></i> Single Incubator / Client Hatchery Batch PDF
                    </label>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-2">Download an individual setter/hatcher report or client receipt (candling, gas share, breakout &amp; fee).</p>
                    <select id="singleIncBatchPdfSelect" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white/90 dark:bg-slate-800/90 text-slate-900 dark:text-white px-3 py-2 text-xs font-mono">
                        @foreach ($incList as $ib)
                            <option value="{{ (int)$ib['id'] }}" data-code="{{ $ib['batch_code'] }}">
                                {{ $ib['batch_code'] }} — {{ ucfirst($ib['species'] ?? 'Poultry') }} • {{ $ib['parent_flock_info'] ?? '' }} ({{ number_format((int)$ib['eggs_set']) }} eggs • {{ $ib['status'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="downloadSelectedIncBatchPdf(this)"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-mono font-bold shadow-sm transition cursor-pointer flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-download"></i>
                        <span>Download Hatchery PDF</span>
                    </button>
                    <button type="button" onclick="printSelectedIncBatchPdf()"
                            class="px-3.5 py-2.5 rounded-xl bg-slate-200/80 dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-mono font-semibold cursor-pointer">
                        <i class="fa-solid fa-print"></i> Print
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
<!-- MODAL: FULL-SCREEN IN-APP PDF READER                                      -->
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
<!-- HIDDEN PRINT / PDF EXPORT TEMPLATES (CLEAN CRISP A4 TABLES)               -->
<!-- ========================================================================= -->
<div class="hidden" aria-hidden="true">
    <!-- 1. FINANCE TEMPLATE -->
    <div id="pdfTpl_finance">
        <h2 style="font-size:15px;font-weight:800;margin:0 0 8px 0;color:#0f172a;">1. Whole-Farm Financial Statement &amp; Gross → Net Waterfall</h2>
        <table style="width:100%;border-collapse:collapse;font-size:11px;margin-bottom:14px;">
            <tr>
                <td style="border:1px solid #cbd5e1;padding:7px;"><strong>Total Net Worth (At Cost):</strong><br>₦{{ number_format((float)($fin['total_net_worth'] ?? 0), 2) }}</td>
                <td style="border:1px solid #cbd5e1;padding:7px;"><strong>Projected Market Net Worth:</strong><br>₦{{ number_format((float)($fin['projected_market_net_worth'] ?? 0), 2) }}</td>
                <td style="border:1px solid #cbd5e1;padding:7px;"><strong>Total Sales Revenue:</strong><br>₦{{ number_format((float)($fin['total_sales_billed'] ?? 0), 2) }}</td>
                <td style="border:1px solid #cbd5e1;padding:7px;"><strong>Variable Flock Costs:</strong><br>₦{{ number_format((float)($fin['total_variable_cost'] ?? 0), 2) }}</td>
            </tr>
            <tr>
                <td style="border:1px solid #cbd5e1;padding:7px;background:#ecfdf5;"><strong>Whole-Farm Gross Profit:</strong><br>₦{{ number_format((float)($fin['gross_farm_profit'] ?? 0), 2) }} ({{ number_format((float)($fin['gross_margin_pct'] ?? 0), 1) }}%)</td>
                <td style="border:1px solid #cbd5e1;padding:7px;"><strong>Fixed Assets + Rent + Overhead:</strong><br>₦{{ number_format((float)($fin['total_fixed_costs_and_assets'] ?? 0), 2) }}</td>
                <td style="border:1px solid #cbd5e1;padding:7px;background:#f8fafc;" colspan="2"><strong>Whole-Farm Net Profit:</strong><br>₦{{ number_format((float)($fin['net_farm_profit'] ?? 0), 2) }}</td>
            </tr>
        </table>
        <table style="width:100%;border-collapse:collapse;font-size:10px;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Batch</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Stage</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Count</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Base Cost</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Feed &amp; Meds</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Variable Cost</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Billed Rev</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Gross Profit</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fin['batches'] ?? [] as $row)
                    <tr>
                        <td style="border:1px solid #cbd5e1;padding:5px;"><strong>{{ $row['batch_code'] }}</strong><br><span style="color:#64748b;">{{ $row['label'] }}</span></td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $row['stage'] }} ({{ $row['status'] }})</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $row['units_label'] }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$row['base_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$row['feed_med_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">₦{{ number_format((float)($row['variable_cost'] ?? $row['total_cost']), 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$row['revenue_billed'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">₦{{ number_format((float)($row['gross_profit'] ?? $row['net_profit']), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- 2. PRODUCTION TEMPLATE -->
    <div id="pdfTpl_production">
        <h2 style="font-size:15px;font-weight:800;margin:0 0 8px 0;color:#0f172a;">2. Production Flocks Summary (Active &amp; Sold-Out Archive)</h2>
        <table style="width:100%;border-collapse:collapse;font-size:10px;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Batch Code</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Breed / Status</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Init / Dead / Sold / Live</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">DOC Base</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Feed + Meds</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Var. Cost</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Cost/Bird</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Revenue</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($prodList as $pb)
                    @php $pm = $pb['metrics']; @endphp
                    <tr>
                        <td style="border:1px solid #cbd5e1;padding:5px;"><strong>{{ $pb['batch_code'] }}</strong><br><span style="color:#64748b;">Started {{ $pb['start_date'] }}</span></td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $pb['flock_type'] }} ({{ $pb['status'] }})</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">{{ $pm['initial_birds'] }} / {{ $pm['total_mortality'] }} / {{ $pm['total_birds_sold'] }} / <strong>{{ $pm['current_in_house_birds'] }}</strong></td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$pm['incubation_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$pm['total_feed_cost'] + (float)$pm['total_med_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">₦{{ number_format((float)$pm['total_accumulated_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$pm['cost_per_bird'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$pm['realized_revenue'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- 3. INCUBATOR TEMPLATE -->
    <div id="pdfTpl_incubator">
        <h2 style="font-size:15px;font-weight:800;margin:0 0 8px 0;color:#0f172a;">3. Incubator &amp; Hatchery Batches Report</h2>
        <table style="width:100%;border-collapse:collapse;font-size:10px;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Batch Code</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Intake Date</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Species / Owner</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Eggs Set</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Viable Left</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Egg Cost</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Gas &amp; Maint.</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Total / Svc Fee</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($incList as $ib)
                    @php $im = $ib['metrics']; @endphp
                    <tr>
                        <td style="border:1px solid #cbd5e1;padding:5px;"><strong>{{ $ib['batch_code'] }}</strong> ({{ $ib['status'] }})</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $ib['start_date'] }} (Day {{ $ib['incubation_day'] }})</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ ucfirst($ib['species'] ?? 'Poultry') }} • {{ $ib['parent_flock_info'] ?? '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">{{ number_format((int)$ib['eggs_set']) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">{{ number_format((int)$im['viable_eggs_remaining']) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$ib['egg_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$im['gas_cost'] + (float)$im['repair_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">
                            ₦{{ number_format((float)$im['total_incubation_cost'], 2) }}
                            @if (($ib['ownership_type'] ?? 'Farm') === 'Client')
                                <br><span style="color:#0284c7;">Fee: ₦{{ number_format((float)($ib['service_fee'] ?? 0), 2) }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- 4. INVENTORY TEMPLATE -->
    <div id="pdfTpl_inventory">
        <h2 style="font-size:15px;font-weight:800;margin:0 0 8px 0;color:#0f172a;">4. Feed &amp; Medication Inventory Stock &amp; Restock Audit</h2>
        <table style="width:100%;border-collapse:collapse;font-size:10px;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Item Name</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Category</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Initial Qty</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Remaining Qty</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Cumulative Cost</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Unit Cost</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Remaining Value</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invList as $it)
                    <tr>
                        <td style="border:1px solid #cbd5e1;padding:5px;"><strong>{{ $it['item_name'] }}</strong></td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ strtoupper($it['category']) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">{{ number_format((float)$it['initial_quantity_g_or_ml'], 1) }} {{ $it['unit_label'] }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">{{ number_format((float)$it['total_quantity_g_or_ml'], 1) }} {{ $it['unit_label'] }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$it['total_cost'], 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)$it['unit_cost_per_g_or_ml'], 4) }}/{{ $it['unit_label'] }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">₦{{ number_format((float)$it['remaining_value'], 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @php
            $allRestockRows = [];
            foreach ($invList as $_it) {
                foreach ($_it['restock_records'] ?? [] as $_rl) {
                    if (($_rl['type'] ?? '') === 'Restock') {
                        $_rl['_item_name'] = $_it['item_name'] ?? '';
                        $_rl['_unit_label'] = $_it['unit_label'] ?? '';
                        $allRestockRows[] = $_rl;
                    }
                }
            }
        @endphp
        @if (!empty($allRestockRows))
            <h3 style="font-size:12px;font-weight:700;margin:10px 0 4px 0;">Restock &amp; Purchase History ({{ count($allRestockRows) }})</h3>
            <table style="width:100%;border-collapse:collapse;font-size:9.5px;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Date</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Item</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Added Qty</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Amount Paid</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Balance After</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($allRestockRows as $_rl)
                        <tr>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $_rl['date'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;"><strong>{{ $_rl['_item_name'] }}</strong></td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">+{{ $_rl['display_qty'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;font-weight:700;">₦{{ number_format((float)($_rl['amount_paid'] ?? 0), 2) }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">{{ number_format((float)($_rl['balance_after'] ?? 0), 1) }} {{ $_rl['_unit_label'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        @if (!empty($wasteList))
            <h3 style="font-size:12px;font-weight:700;margin:10px 0 4px 0;">Store Damaged / Wasted Stock ({{ count($wasteList) }})</h3>
            <table style="width:100%;border-collapse:collapse;font-size:9.5px;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Date</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Item</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Reason</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Wasted Qty</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Loss Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($wasteList as $_wl)
                        <tr>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $_wl['waste_date'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;"><strong>{{ $_wl['item_name'] ?? '' }}</strong></td>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $_wl['reason'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">{{ number_format((float)($_wl['quantity_g_or_ml'] ?? 0), 1) }} {{ $_wl['unit_label'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;font-weight:700;">₦{{ number_format((float)($_wl['waste_cost'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <!-- 5. SALES TEMPLATE -->
    <div id="pdfTpl_sales">
        <h2 style="font-size:15px;font-weight:800;margin:0 0 8px 0;color:#0f172a;">5. Commercial Bird Sales &amp; Receivables Ledger</h2>
        <table style="width:100%;border-collapse:collapse;font-size:10px;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Date</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Batch</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Customer</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Birds Sold</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Unit Price</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Total Invoice</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Paid / Balance</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($allSalesEnriched as $sl)
                    <tr>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $sl['sale_date'] ?? '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $sl['batch_label'] ?? '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;"><strong>{{ $sl['buyer_name'] ?? 'Customer' }}</strong> {{ !empty($sl['buyer_contact']) ? '(' . $sl['buyer_contact'] . ')' : '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">{{ number_format((int)($sl['birds_sold'] ?? 0)) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)($sl['unit_price'] ?? 0), 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">₦{{ number_format((float)($sl['total_amount'] ?? 0), 2) }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;">₦{{ number_format((float)($sl['amount_paid'] ?? 0), 2) }} / ₦{{ number_format((float)($sl['balance_due'] ?? 0), 2) }} ({{ $sl['payment_status'] ?? 'Paid' }})</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="border:1px solid #cbd5e1;padding:8px;text-align:center;">No commercial bird sales recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- 6. EGGS & FIXED ASSETS TEMPLATE -->
    <div id="pdfTpl_eggs_assets">
        <h2 style="font-size:15px;font-weight:800;margin:0 0 8px 0;color:#0f172a;">6. Eggs Stockroom, Fixed Assets &amp; Farm Overhead Register</h2>
        <p style="font-size:11px;margin:0 0 8px 0;">
            <strong>Available Eggs:</strong> {{ number_format((int)($eggsOv['summary']['available_eggs'] ?? 0)) }} pcs ({{ number_format((int)($eggsOv['summary']['available_crates'] ?? 0)) }} crates) •
            <strong>Annual Farm Rent:</strong> ₦{{ number_format((float)($fin['annual_farm_rent'] ?? 0), 2) }} •
            <strong>Fixed Assets Total:</strong> ₦{{ number_format((float)($fin['fixed_capital_total'] ?? 0), 2) }}
        </p>
        <table style="width:100%;border-collapse:collapse;font-size:10px;">
            <thead>
                <tr style="background:#f1f5f9;">
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Date</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Fixed Asset Name</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Category</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:left;">Notes</th>
                    <th style="border:1px solid #cbd5e1;padding:5px;text-align:right;">Cost (₦)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($fin['fixed_assets'] ?? [] as $fa)
                    <tr>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $fa['acquisition_date'] ?? '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;"><strong>{{ $fa['asset_name'] ?? '' }}</strong></td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $fa['category'] ?? '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;">{{ $fa['notes'] ?? '' }}</td>
                        <td style="border:1px solid #cbd5e1;padding:5px;text-align:right;font-weight:700;">₦{{ number_format((float)($fa['purchase_cost'] ?? 0), 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if (!empty($genExpList))
            <h3 style="font-size:12px;font-weight:700;margin:10px 0 4px 0;">General Farm Overhead Expenses ({{ count($genExpList) }})</h3>
            <table style="width:100%;border-collapse:collapse;font-size:9.5px;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Date</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Category</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Description</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Amount (₦)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($genExpList as $_ge)
                        <tr>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $_ge['expense_date'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $_ge['category'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $_ge['description'] ?? '' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;font-weight:700;">₦{{ number_format((float)($_ge['amount'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <!-- 7. MASTER ALL-IN-ONE TEMPLATE (Assembled dynamically in JS from 1..6) -->
    <div id="pdfTpl_master"></div>

    <!-- 8. PER-BATCH INDIVIDUAL DOSSIER TEMPLATES -->
    @foreach ($prodList as $pb)
        @php $bm = $pb['metrics']; @endphp
        <div id="pdfTpl_batch_{{ (int)$pb['id'] }}">
            <h2 style="font-size:15px;font-weight:800;margin:0 0 6px 0;color:#0f172a;">Production Batch Dossier — {{ $pb['batch_code'] }} ({{ $pb['flock_type'] }})</h2>
            <p style="font-size:11px;margin:0 0 10px 0;color:#475569;">
                Status: <strong>{{ $pb['status'] }}</strong> • Started: {{ $pb['start_date'] }} • Age: Day {{ $pb['age_days'] }} (Wk {{ $pb['age_weeks'] }}) •
                Initial: {{ $bm['initial_birds'] }} | Dead: {{ $bm['total_mortality'] }} | Sold: {{ $bm['total_birds_sold'] }} | Live: <strong>{{ $bm['current_in_house_birds'] }}</strong>
            </p>
            <table style="width:100%;border-collapse:collapse;font-size:11px;margin-bottom:12px;">
                <tr>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>DOC / Incubation Base:</strong><br>₦{{ number_format((float)$bm['incubation_cost'], 2) }}</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Feed Consumed ({{ $bm['total_feed_kg'] }}kg):</strong><br>₦{{ number_format((float)$bm['total_feed_cost'], 2) }}</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Medications &amp; Vaccines:</strong><br>₦{{ number_format((float)$bm['total_med_cost'], 2) }}</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Total Variable Cost:</strong><br><strong>₦{{ number_format((float)$bm['total_accumulated_cost'], 2) }}</strong> (₦{{ number_format((float)$bm['cost_per_bird'], 2) }}/bird)</td>
                </tr>
                <tr>
                    <td style="border:1px solid #cbd5e1;padding:6px;" colspan="2"><strong>Realized Sales Revenue:</strong> ₦{{ number_format((float)$bm['realized_revenue'], 2) }}</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;" colspan="2"><strong>Realized Batch Gross Profit:</strong> <strong>₦{{ number_format((float)($bm['realized_gross_profit'] ?? ($bm['realized_revenue'] - $bm['total_accumulated_cost'])), 2) }}</strong></td>
                </tr>
            </table>
            <h3 style="font-size:12px;font-weight:700;margin:8px 0 4px 0;">Daily Telemetry Logs ({{ count($pb['logs'] ?? []) }})</h3>
            <table style="width:100%;border-collapse:collapse;font-size:9.5px;">
                <thead>
                    <tr style="background:#f1f5f9;">
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Date</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Mort.</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Water (L)</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Feed (g)</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Feed Cost</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Meds</th>
                        <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Daily Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pb['logs'] ?? [] as $lg)
                        <tr>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $lg['log_date'] }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">{{ (int)$lg['mortality_count'] }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">{{ \App\Core\FarmService::fmtQty((float)$lg['water_liters']) }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $lg['feed_item_name'] ?? 'None' }} ({{ \App\Core\FarmService::fmtQty((float)$lg['feed_grams']) }}g)</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">₦{{ number_format((float)$lg['feed_cost_calculated'] + (float)($lg['wasted_feed_cost'] ?? 0), 2) }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;">{{ $lg['med_item_name'] ?? 'None' }}</td>
                            <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;font-weight:700;">₦{{ number_format((float)$lg['daily_total_cost'], 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" style="border:1px solid #cbd5e1;padding:6px;text-align:center;">No daily telemetry logs recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endforeach

    <!-- 9. PER-INCUBATOR-BATCH INDIVIDUAL DOSSIER TEMPLATES -->
    @foreach ($incList as $ib)
        @php $im = $ib['metrics']; @endphp
        <div id="pdfTpl_inc_batch_{{ (int)$ib['id'] }}">
            <h2 style="font-size:15px;font-weight:800;margin:0 0 6px 0;color:#0f172a;">Incubator &amp; Hatchery Batch Dossier — {{ $ib['batch_code'] }}</h2>
            <p style="font-size:11px;margin:0 0 10px 0;color:#475569;">
                Species: <strong>{{ ucfirst($ib['species'] ?? 'Poultry') }}</strong> • Ownership: <strong>{{ $ib['ownership_type'] ?? 'Farm' }}</strong> ({{ $ib['parent_flock_info'] ?? '' }}) •
                Intake: {{ $ib['start_date'] }} • Day {{ $ib['incubation_day'] }} • Status: <strong>{{ $ib['status'] }}</strong>
            </p>
            <table style="width:100%;border-collapse:collapse;font-size:11px;margin-bottom:12px;">
                <tr>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Eggs Set:</strong><br>{{ number_format((int)$ib['eggs_set']) }} eggs</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Viable Remaining:</strong><br>{{ number_format((int)$im['viable_eggs_remaining']) }} eggs</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Egg Purchase Cost:</strong><br>₦{{ number_format((float)$ib['egg_cost'], 2) }}</td>
                    <td style="border:1px solid #cbd5e1;padding:6px;"><strong>Gas &amp; Maintenance:</strong><br>₦{{ number_format((float)$im['gas_cost'] + (float)$im['repair_cost'], 2) }}</td>
                </tr>
                <tr>
                    <td style="border:1px solid #cbd5e1;padding:6px;" colspan="2"><strong>Total Incubation Spend:</strong> <strong>₦{{ number_format((float)$im['total_incubation_cost'], 2) }}</strong></td>
                    <td style="border:1px solid #cbd5e1;padding:6px;" colspan="2">
                        @if (($ib['ownership_type'] ?? 'Farm') === 'Client')
                            <strong>Client Service Fee:</strong> ₦{{ number_format((float)($ib['service_fee'] ?? 0), 2) }} (Paid: ₦{{ number_format((float)($ib['amount_paid'] ?? 0), 2) }} • Balance: <strong>₦{{ number_format((float)($ib['balance_due'] ?? 0), 2) }}</strong>)
                        @else
                            <strong>Fertility / Hatchability:</strong> {{ number_format((float)($im['fertility_pct'] ?? 0), 1) }}% / {{ number_format((float)($im['hatchability_pct'] ?? 0), 1) }}%
                        @endif
                    </td>
                </tr>
            </table>
            @if (!empty($ib['candling_logs']))
                <h3 style="font-size:12px;font-weight:700;margin:8px 0 4px 0;">Candling Inspection Logs ({{ count($ib['candling_logs']) }})</h3>
                <table style="width:100%;border-collapse:collapse;font-size:9.5px;margin-bottom:10px;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Date</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Day</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Clear/Infertile</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Early Dead</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ib['candling_logs'] as $cl)
                            <tr>
                                <td style="border:1px solid #cbd5e1;padding:4px;">{{ $cl['log_date'] ?? '' }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Day {{ (int)($cl['incubation_day'] ?? 0) }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">{{ (int)($cl['infertile_clear'] ?? 0) }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;">{{ (int)($cl['early_dead'] ?? 0) }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;">{{ $cl['notes'] ?? '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            @if (!empty($ib['expenses']))
                <h3 style="font-size:12px;font-weight:700;margin:8px 0 4px 0;">Batch Gas &amp; Operational Expenses ({{ count($ib['expenses']) }})</h3>
                <table style="width:100%;border-collapse:collapse;font-size:9.5px;">
                    <thead>
                        <tr style="background:#f1f5f9;">
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Date</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Category</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:left;">Description</th>
                            <th style="border:1px solid #cbd5e1;padding:4px;text-align:right;">Amount (₦)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ib['expenses'] as $ex)
                            <tr>
                                <td style="border:1px solid #cbd5e1;padding:4px;">{{ $ex['expense_date'] ?? '' }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;">{{ strtoupper($ex['category'] ?? '') }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;">{{ $ex['description'] ?? '' }}</td>
                                <td style="border:1px solid #cbd5e1;padding:4px;text-align:right;font-weight:700;">₦{{ number_format((float)($ex['amount'] ?? 0), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    @endforeach
</div>

<script>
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

function buildReportWrapperHtml(tplId, reportTitle) {
    let bodyHtml = '';
    if (tplId === 'pdfTpl_master') {
        const parts = ['pdfTpl_finance', 'pdfTpl_production', 'pdfTpl_incubator', 'pdfTpl_inventory', 'pdfTpl_sales', 'pdfTpl_eggs_assets'];
        bodyHtml = parts.map((id) => `<div style="margin-bottom:20px;">${document.getElementById(id)?.innerHTML || ''}</div>`).join('');
    } else {
        bodyHtml = document.getElementById(tplId)?.innerHTML || '';
    }
    return `
        <div style="font-family:system-ui,-apple-system,sans-serif;color:#0f172a;padding:18px;background:#ffffff;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #10b981;padding-bottom:10px;margin-bottom:16px;">
                <div>
                    <div style="font-size:18px;font-weight:800;color:#0f172a;">Blackswan Farms and General Enterprises</div>
                    <div style="font-size:11px;color:#475569;">${reportTitle || 'Official Farm Audit & Financial Report'}</div>
                </div>
                <div style="text-align:right;font-family:monospace;font-size:10px;color:#475569;">
                    Generated: {{ date('Y-m-d H:i') }}<br>
                    Precision Lifecycle Ledger
                </div>
            </div>
            ${bodyHtml}
        </div>
    `;
}

function ensureHtml2PdfLoaded() {
    if (window.html2pdf) return Promise.resolve(window.html2pdf);
    return new Promise((resolve, reject) => {
        const s = document.createElement('script');
        s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        s.onload = () => resolve(window.html2pdf);
        s.onerror = () => reject(new Error('Failed to load PDF generator'));
        document.head.appendChild(s);
    });
}

async function downloadSectionAsPdf(tplId, filename, btnEl) {
    const origHtml = btnEl ? btnEl.innerHTML : '';
    if (btnEl) {
        btnEl.disabled = true;
        btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Generating PDF...</span>';
    }
    try {
        const html2pdfLib = await ensureHtml2PdfLoaded();
        const container = document.createElement('div');
        container.innerHTML = buildReportWrapperHtml(tplId, filename.replace(/\.pdf$/i, '').replace(/_/g, ' '));
        const opt = {
            margin: [8, 8, 8, 8],
            filename: filename || 'Blackswan_Report.pdf',
            image: { type: 'jpeg', quality: 0.96 },
            html2canvas: { scale: 2, useCORS: true },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'landscape' },
            pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
        };
        await html2pdfLib().set(opt).from(container).save();
    } catch (e) {
        printSectionReport(tplId, filename);
    } finally {
        if (btnEl) {
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
        }
    }
}

function printSectionReport(tplId, title) {
    const html = buildReportWrapperHtml(tplId, title);
    const win = window.open('', '_blank', 'width=1024,height=800');
    if (!win) { window.print(); return; }
    win.document.write(`<!DOCTYPE html><html><head><title>${title}</title></head><body style="margin:0;padding:16px;">${html}<script>setTimeout(()=>window.print(),350);<\/script></body></html>`);
    win.document.close();
}

function downloadSelectedBatchPdf(btnEl) {
    const sel = document.getElementById('singleBatchPdfSelect');
    if (!sel || !sel.value) return;
    const code = sel.selectedOptions[0]?.dataset?.code || ('Batch_' + sel.value);
    downloadSectionAsPdf('pdfTpl_batch_' + sel.value, 'Blackswan_' + code + '_Report_{{ date('Y-m-d') }}.pdf', btnEl);
}

function printSelectedBatchPdf() {
    const sel = document.getElementById('singleBatchPdfSelect');
    if (!sel || !sel.value) return;
    const code = sel.selectedOptions[0]?.dataset?.code || ('Batch ' + sel.value);
    printSectionReport('pdfTpl_batch_' + sel.value, 'Batch Dossier — ' + code);
}

function downloadSelectedIncBatchPdf(btnEl) {
    const sel = document.getElementById('singleIncBatchPdfSelect');
    if (!sel || !sel.value) return;
    const code = sel.selectedOptions[0]?.dataset?.code || ('IncBatch_' + sel.value);
    downloadSectionAsPdf('pdfTpl_inc_batch_' + sel.value, 'Blackswan_' + code + '_Hatchery_Report_{{ date('Y-m-d') }}.pdf', btnEl);
}

function printSelectedIncBatchPdf() {
    const sel = document.getElementById('singleIncBatchPdfSelect');
    if (!sel || !sel.value) return;
    const code = sel.selectedOptions[0]?.dataset?.code || ('Incubator Batch ' + sel.value);
    printSectionReport('pdfTpl_inc_batch_' + sel.value, 'Hatchery Dossier — ' + code);
}
</script>
@endsection

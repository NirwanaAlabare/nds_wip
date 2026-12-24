@extends('layouts.index', ["containerFluid" => true])

@section('custom-link')
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-responsive/css/responsive.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables-buttons/css/buttons.bootstrap4.min.css') }}">
    <style>
        .stat-box {
            display: flex;
            align-items: center;
            min-height: auto;
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }

        .stat-box:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.25rem 0.75rem rgba(0, 0, 0, 0.06) !important;
        }

        /* Memastikan kotak ikon tetap persegi & tidak gepeng */
        .stat-icon {
            width: 56px !important;
            height: 56px !important;
            min-width: 56px;
            font-size: 1.35rem !important;
            display: flex !important;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* Memperbaiki flex di header AdminLTE */
        .return-card-header {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
        }

        .return-card-header::after,
        .return-card-header::before {
            display: none !important;
            content: none !important;
        }

        /* Warna kartu mengikuti satuan roll (--c), sama seperti menu Retur Cutting */
        .return-item-card {
            --c: #041d3d;
            border: 1px solid color-mix(in srgb, var(--c) 22%, #fff) !important;
            border-left: 4px solid var(--c) !important;
            background: linear-gradient(150deg, #fff 45%, color-mix(in srgb, var(--c) 8%, #fff));
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .return-item-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 0.5rem 1rem color-mix(in srgb, var(--c) 20%, transparent);
        }

        .return-item-card .id-roll {
            color: color-mix(in srgb, var(--c) 80%, #18181b) !important;
        }

        .return-item-card .qty-roll {
            background: color-mix(in srgb, var(--c) 8%, #fff) !important;
            border-color: color-mix(in srgb, var(--c) 30%, #fff) !important;
            color: color-mix(in srgb, var(--c) 80%, #18181b) !important;
        }

        .udot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: var(--c);
            margin-right: 5px;
        }

        /* Header & qty modal ikut warna satuan roll */
        #cuttingReturnModal .modal-header {
            background: linear-gradient(135deg, var(--c, #041d3d), color-mix(in srgb, var(--c, #041d3d) 65%, #18181b)) !important;
        }

        /* Lingkaran putih di belakang roll supaya kontras dengan header berwarna */
        #cuttingReturnModal .modal-roll-icon {
            background: #fff;
            border-radius: 50%;
            padding: 2px;
        }

        #cuttingReturnModal #modal-id-roll,
        #cuttingReturnModal #modal-qty {
            color: color-mix(in srgb, var(--c, #041d3d) 80%, #18181b) !important;
        }

        #cuttingReturnModal .qty-box {
            border-color: color-mix(in srgb, var(--c, #041d3d) 40%, #fff) !important;
            background: color-mix(in srgb, var(--c, #041d3d) 7%, #fff) !important;
        }

        /* Hilangkan ruang kosong di bawah kartu (clearfix AdminLTE ikut terhitung gap) */
        .return-item-card .card-body::after {
            display: none !important;
        }

        .roll-icon {
            display: flex;
            line-height: 0;
        }

        .selected-items .card-body {
            background-color: #cae6ff;
        }

        .btn-sb.active {
            background-color: var(--light-color);
            color: var(--sb-color);
            border-color: var(--sb-color);
        }

        /* .selected-items-action {
            position: relative;
            margin: 10px;
            padding: 10px;
            background: var(--light-color);
            border-radius: 10px;
        } */

        .selected-items-action {
            position: sticky;
            bottom: 15px;
            z-index: 999; /* keeps it above table rows/content */
            margin: 10px 0px;
            padding: 10px;
            background: var(--light-color);
            border-radius: 10px;
            border-top: 1px solid #dee2e6;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08);
        }

        .table tr.selected-items {
            background-color: #cae6ff !important;
        }
    </style>
@endsection

@section('content')
    <!-- Header -->
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h5 class="fw-bold text-sb mb-0">
                <i class="fa-solid fa-thumbs-up me-2"></i>Approve Retur Fabric
            </h5>
            <small class="text-muted">Ringkasan dan daftar roll fabric yang diajukan retur</small>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
            <div class="info-box h-100 mb-0 shadow-none border rounded-3 p-3 stat-box">
                <span class="info-box-icon bg-sb rounded-3 shadow-sm stat-icon">
                    <i class="fa-solid fa-receipt"></i>
                </span>
                <div class="info-box-content ps-3">
                    <span class="info-box-text text-muted small fw-semibold text-uppercase">Total Retur</span>
                    <span class="info-box-number fs-3 fw-bold text-sb lh-1" id="total-qty">0</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="info-box h-100 mb-0 shadow-none border rounded-3 p-3 stat-box">
                <span class="info-box-icon bg-sb-secondary rounded-3 shadow-sm stat-icon">
                    <i class="fa-solid fa-shirt"></i>
                </span>
                <div class="info-box-content ps-3">
                    <span class="info-box-text text-muted small fw-semibold text-uppercase">Belum Approve</span>
                    <span class="info-box-number fs-3 fw-bold text-dark lh-1" id="pending-qty">0</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="info-box h-100 mb-0 shadow-none border rounded-3 p-3 stat-box">
                <span class="info-box-icon bg-sb rounded-3 shadow-sm stat-icon">
                    <i class="fa-solid fa-marker"></i>
                </span>
                <div class="info-box-content ps-3">
                    <span class="info-box-text text-muted small fw-semibold text-uppercase">Sudah Approve</span>
                    <span class="info-box-number fs-3 fw-bold text-sb lh-1" id="approved-qty">0</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="row g-2 mb-3">
        <div class="col-md-3">
            <div class="input-group input-group-sm flex-nowrap" style="min-width: 230px;">
                <input type="text" class="form-control bg-white" id="tanggal-filter" placeholder="Pilih Tanggal">
                <button type="button" class="btn btn-outline-secondary" onclick="clearTanggalDatePicker()"><i class="fa fa-times"></i></button>
            </div>
        </div>
        <div class="col-12 col-md-3">
            <select class="form-select form-select-sm" id="filter-status" onchange="applyFilter()">
                <option value="pending" selected>Belum Approve</option>
                <option value="approved">Sudah Approve</option>
                <option value="">Semua</option>
            </select>
        </div>
        <div class="col-12 col-md-3">
            <div class="input-group input-group-sm">
                <input type="text" class="form-control" id="filter-search" placeholder="Cari barcode, item, warna, user..." onchange="applyFilter()">
                <button class="btn btn-sb-secondary" onclick="applyFilter()"><i class="fa fa-magnifying-glass"></i></button>
            </div>
        </div>
        <div class="col-12 col-md-auto">
            <button class="btn btn-sb btn-sm" onclick="toggleSelectItems()" id="select-items-mode"><i class="fa fa-magnifying-glass"></i> Lihat Detail</button>
        </div>
        <div class="col-12 col-md-auto">
            <select class="form-select form-select-sm" name="return-list-mode" id="return-list-mode" onchange="toggleReturnList(this)">
                <option value="item">Tampilan : Item</option>
                <option value="table">Tampilan : Table</option>
            </select>
        </div>
    </div>

    <p class="badge bg-white text-dark text-end fw-normal ms-auto" id="mode-info">Klik item untuk detail</p>

    <!-- Return List Item -->
    <div class="mb-3" id="return-list-item-container">

        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3" id="return-list-container">
            <!-- Item Card (template, di-clone untuk setiap data) -->
            <div class="col d-none" id="return-list-template">
                <a href="javascript:void(0)" class="text-decoration-none d-block h-100">
                    <div class="card h-100 mb-0 border rounded-3 return-item-card">
                        <div class="card-body p-3 d-flex flex-column justify-content-between gap-3">
                            <div class="row align-items-center justify-content-between g-2">
                                <div class="col-7 col-md-8">
                                    <div class="d-flex align-items-center gap-2 overflow-hidden">
                                        <div class="roll-icon flex-shrink-0"></div>
                                        <div class="overflow-hidden min-w-0 flex-grow-1">
                                            <h6 class="fw-bold text-sb mb-0 text-truncate id-roll"> - </h6>
                                            <span class="d-block fw-semibold text-dark small text-truncate detail-roll"> - </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-5 col-md-auto">
                                    <div class="d-flex flex-column justify-content-center gap-1">
                                        <span class="badge border rounded-pill small flex-shrink-0 text-center status-roll"> - </span>
                                        <span class="rounded-2 bg-light text-dark border fw-bold px-2 py-1 flex-shrink-0 text-center qty-roll"> - </span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2 border-top d-flex align-items-center justify-content-between gap-2">
                                <div class="d-flex flex-column gap-1">
                                    <div class="small fw-bold text-secondary text-start mb-0">Tanggal retur</div>
                                    <div class="small fw-bold text-sb-secondary text-start mb-0 text-truncate tanggal">-</div>
                                </div>
                                <div class="d-flex flex-column gap-1">
                                    <div class="small fw-bold text-secondary text-end mb-0">Tanggal approve</div>
                                    <div class="small fw-bold text-sb-secondary text-end mb-0 text-truncate tanggal-approve">-</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
            <!-- End Item Card -->
        </div>

        <!-- Data kosong -->
        <div class="text-center text-muted py-4 d-none" id="return-list-empty">Tidak ada data retur.</div>

        <!-- Halaman -->
        <div class="d-flex align-items-center justify-content-end gap-2 mt-3">
            <small class="text-muted" id="page-info">-</small>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-prev-page" onclick="fetchReturnData(currentPage - 1)" disabled>
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-next-page" onclick="fetchReturnData(currentPage + 1)" disabled>
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>
    </div>

    <!-- Return List Table -->
    <div class="mb-3" id="return-list-table-container">
        <div class="card">
            <div class="card-body">
                <table class="table w-100" id="return-list-table">
                    <thead>
                        <tr>
                            <th></th>
                            <th>ID Roll</th>
                            <th>Nomer RI</th>
                            <th>Detail Item</th>
                            <th>Warna</th>
                            <th>Qty</th>
                            <th>Unit</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="6">Data tidak ada</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Detail Return Fabric -->
    <div class="modal fade" id="cuttingReturnModal" tabindex="-1" aria-labelledby="cuttingReturnModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow overflow-hidden">
                <!-- Header -->
                <div class="modal-header bg-sb text-white border-0 py-3 px-4 align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="roll-icon modal-roll-icon flex-shrink-0" id="modal-roll-icon"></div>
                        <div>
                            <h6 class="modal-title fw-bold mb-0" id="cuttingReturnModalLabel">Approval Return Fabric</h6>
                            <small class="text-white-75" id="modal-roll-subtitle">-</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <!-- Body -->
                <div class="modal-body p-4">
                    <!-- Info Utama -->
                    <div class="d-flex flex-wrap-reverse align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                        <div>
                            <div class="small text-muted">No. Roll</div>
                            <h5 class="fw-bold text-sb mb-0" id="modal-id-roll">-</h5>
                        </div>
                        <div>
                            <div class="small text-muted">Tanggal Return</div>
                            <h5 class="fw-bold text-sb mb-0" id="modal-tanggal">-</h5>
                        </div>
                        <div>
                            <div class="small text-muted">Tanggal Approve</div>
                            <h5 class="fw-bold text-sb mb-0" id="modal-tanggal-approve">-</h5>
                        </div>
                        <span class="badge border rounded-pill px-3 py-2" id="modal-status">
                            Pending
                        </span>
                    </div>

                    <!-- Grid Detail -->
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <div class="p-3 bg-light rounded-3 border h-100">
                                <div class="small text-muted mb-1">Detail Item</div>
                                <div class="fw-semibold text-dark" id="modal-detail-item">-</div>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="p-3 bg-light rounded-3 border h-100 qty-box">
                                <div class="small text-muted mb-1">Qty Retur</div>
                                <div class="d-flex g-1">
                                    <div class="fw-bold text-sb fs-5" id="modal-qty">-</div>
                                </div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="p-3 border rounded-3 h-100">
                                <div class="small text-muted mb-1">Lot</div>
                                <div class="fw-semibold text-dark" id="modal-lot">-</div>
                            </div>
                        </div>

                        <div class="col-6 col-md-4">
                            <div class="p-3 border rounded-3 h-100">
                                <div class="small text-muted mb-1">Warna</div>
                                <div class="fw-semibold text-dark" id="modal-color">-</div>
                            </div>
                        </div>

                        <div class="col-12 col-md-4">
                            <div class="p-3 border rounded-3 h-100">
                                <div class="small text-muted mb-1">Tanggal Retur</div>
                                <div class="fw-semibold text-dark" id="modal-date">-</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="p-3 border rounded-3 h-100">
                                <div class="small text-muted mb-1">Dikirim Oleh</div>
                                <div class="fw-semibold text-dark" id="modal-created-by">-</div>
                            </div>
                        </div>

                        <div class="col-6">
                            <div class="p-3 border rounded-3 h-100">
                                <div class="small text-muted mb-1">Di-approve Oleh</div>
                                <div class="fw-semibold text-dark" id="modal-approved-by">-</div>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="p-3 border rounded-3 h-100">
                                <div class="small text-muted mb-1">Tanggal Approve</div>
                                <div class="fw-semibold text-dark" id="modal-date-approve">-</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="modal-footer bg-light border-top px-4 py-3 justify-content-between gap-1">
                    <button type="button" class="btn btn-outline-secondary px-4" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark me-1"></i> Tutup
                    </button>
                    <div>
                        <div class="d-flex gap-3" id="modal-action">
                            <button type="button" class="btn btn-outline-danger px-3" id="btn-reject-return" onclick="rejectReturn()">
                                <i class="fa-solid fa-ban me-1"></i> Reject
                            </button>
                            <button type="button" class="btn btn-sb px-4" id="btn-approve-return" onclick="approveReturn()">
                                <i class="fa-solid fa-check me-1"></i> Approve
                            </button>
                            <button type="button" class="btn btn-sb-secondary px-4" id="btn-unapprove-return" onclick="unapproveReturn()">
                                <i class="fa-solid fa-reply me-1"></i> Batalkan Approve
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Select Items Action -->
    <div class="selected-items-action" id="selected-items-action">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-danger btn-sm" onclick="toggleSelectItems(false)">
                    <i class="fa fa-xmark"></i>
                </button>
                <div class="selected-item-summary" id="selected-item-summary">
                    <span class="fw-bold" id="selected-items-count">0</span> Item dipilih
                    <span>&middot;</span>
                    Total Qty <span class="fw-bold" id="selected-items-sum">0</span>
                    <button type="button" class="btn btn-outline-danger btn-sm text-nowrap d-none" id="clear-selected" onclick="selectedItemsClear()"><i class="fas fa-times fa-sm"></i> Batal pilih</button>
                </div>
            </div>
            <div class="d-flex justify-content-between flex-wrap gap-3">
                <button class="btn btn-no btn-sm" onclick="selectedItemsClear()" id="unselect-items-all">
                    <i class="fa fa-square-xmark"></i> Batalkan Pilihan
                </button>
                <button class="btn btn-dark btn-sm" onclick="selectItemsAll()" id="select-items-all">
                    <i class="fa fa-square-check "></i> Pilih Semua
                </button>
                <button class="btn btn-danger" id="mass-reject" onclick="massReject()">
                    <i class="fa fa-ban"></i> REJECT
                </button>
                <button class="btn btn-sb-secondary" id="mass-unapprove" onclick="massUnapprove()">
                    <i class="fa fa-reply"></i> BATALKAN APPROVE
                </button>
                <button class="btn btn-sb" id="mass-approve" onclick="massApprove()">
                    <i class="fa fa-thumbs-up"></i> APPROVE
                </button>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables  & Plugins -->
    <script src="{{ asset('plugins/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-responsive/js/responsive.bootstrap4.min.js') }}"></script>
    <script>
        // Warna per satuan roll, sama dengan menu Retur Cutting & Terima Retur Cutting
        const UNIT = {
            Y: { name: 'YARD',  color: '#2a78d6', dark: '#1d5ba6', max: 120 },
            M: { name: 'METER', color: '#eb6834', dark: '#b84a1c', max: 100 },
            K: { name: 'KG',    color: '#1baf7a', dark: '#12855c', max: 25 },
            O: { name: '-',     color: '#71717a', dark: '#3f3f46', max: 100 },
        };

        // Jari-jari roll mengikuti qty (makin banyak makin tebal), sama dengan menu Retur Cutting
        function radius(qty, u, min, max) {
            const ratio = Math.min(1, Math.max(0, qty) / UNIT[u].max);
            return min + (max - min) * Math.sqrt(ratio);
        }

        // Roll kecil tampak depan (untuk kartu), sama dengan menu Retur Cutting
        function miniRoll(u, qty, size = 44) {
            const c = UNIT[u], h = size / 2, R = radius(qty, u, size * 0.24, h - 1), r0 = size * 0.12;
            let rings = '';
            for (let k = 1; k <= 3; k++) {
                rings += `<circle cx="${h}" cy="${h}" r="${r0 + (R - r0) * k / 4}" fill="none" stroke="#ffffff55"/>`;
            }
            return `<svg width="${size}" height="${size}" viewBox="0 0 ${size} ${size}" style="flex:none">
                <circle cx="${h}" cy="${h}" r="${h - 1}" fill="none" stroke="#e4e4e0" stroke-dasharray="2 3"/>
                <circle cx="${h}" cy="${h}" r="${R}" fill="${c.color}"/>${rings}
                <circle cx="${h}" cy="${h}" r="${r0}" fill="#fff" stroke="${c.dark}" stroke-width="1.5"/></svg>`;
        }

        // Ubah unit dari database (YARD, YRD, METER, KGM) ke kode Y / M / K
        function unitCode(unit) {
            unit = String(unit || '').toUpperCase();
            if (unit == 'YARD' || unit == 'YRD') return 'Y';
            if (unit == 'METER') return 'M';
            if (unit == 'KGM' || unit == 'KG') return 'K';
            return 'O';
        }

        function unitColor(unit) {
            return UNIT[unitCode(unit)].color;
        }

        function escHtml(s) {
            return String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
        }

        let isTable = true;

        let selectItems = false;
        let selectedItems = [];
        let selectedItemStatus = "";

        let currentPage = 1;
        let currentReturn = null; // data retur yang sedang dibuka di modal
        let dataMap = [];

        let tanggalFrom = '';
        let tanggalTo = '';

        let tanggalDatePicker = flatpickr('#tanggal-filter', {
            mode: 'range',
            dateFormat: 'Y-m-d',
            locale: { rangeSeparator: ' s/d ' },
            onClose: (selectedDates, dateStr, instance) => {
                // Satu tanggal saja dianggap filter satu hari
                let [from = '', to = from] = selectedDates.map((date) => instance.formatDate(date, 'Y-m-d'));

                setTanggalDatePicker(from, to);
            }
        });

        function setTanggalDatePicker(from, to) {
            if (tanggalFrom === from && tanggalTo === to) {
                return;
            }

            tanggalFrom = from;
            tanggalTo = to;

            applyFilter();
        }

        function clearTanggalDatePicker() {
            tanggalDatePicker.clear();
            setTanggalDatePicker('', '');
        }

        document.addEventListener("DOMContentLoaded", () => {
            toggleSelectItems(false);
            toggleReturnList();
        });

        function applyFilter() {
            selectedItemsClear();

            if (isTable) {
                buildCuttingReturnTable();
            } else {
                fetchReturnData();
            }
        }

        // Ambil data retur sesuai filter
        function fetchReturnData(page = 1) {
            loading(true);

            $.ajax({
                type: "post",
                url: "{{ route('cutting-approve-return-data') }}",
                data: {
                    page: page,
                    status: document.getElementById("filter-status").value,
                    search: document.getElementById("filter-search").value,
                    tanggalFrom: tanggalFrom,
                    tanggalTo: tanggalTo,
                },
                dataType: "json",
                success: function (response) {
                    if (!response.data) {
                        showMessage("error", response.message ?? "Gagal memuat data retur.");
                        return;
                    }

                    // Halaman terakhir bisa berkurang setelah data di-approve / reject
                    if (page > response.last_page) {
                        fetchReturnData(response.last_page);
                        return;
                    }

                    currentPage = response.page;

                    document.getElementById("total-qty").innerText = response.count.total;
                    document.getElementById("pending-qty").innerText = response.count.pending;
                    document.getElementById("approved-qty").innerText = response.count.approved;

                    document.getElementById("page-info").innerText = "Halaman " + response.page + " / " + response.last_page + " (" + response.total + " data)";
                    document.getElementById("btn-prev-page").disabled = response.page <= 1;
                    document.getElementById("btn-next-page").disabled = response.page >= response.last_page;

                    document.querySelectorAll(".return-list-items").forEach((item) => item.remove());
                    document.getElementById("return-list-empty").classList.toggle("d-none", response.data.length > 0);

                    response.data.forEach((data) => {
                        buildCuttingReturnItem(data);
                    });

                    // dataMap = [...dataMap, ...response.data.filter((item) => !dataMap.some((d) => d.id == item.id) )];
                    dataMap = response.data;

                    selectedItemsClear();
                    selectedItemsHighlight();
                },
                error: function (jqXHR) {
                    showMessage("error", jqXHR.responseJSON?.message ?? "Gagal memuat data retur.");
                },
                complete: function () {
                    loading(false);
                }
            });
        }

        // Buat 1 kartu retur dari template
        function buildCuttingReturnItem(data) {
            let returnListItem = document.getElementById("return-list-template").cloneNode(true);

            returnListItem.setAttribute("data-id", data.id);
            returnListItem.id = "return-list-" + data.id;
            returnListItem.classList.remove("d-none");
            returnListItem.classList.add("return-list-items");

            returnListItem.querySelector(".id-roll").innerText = data.id_roll ?? "-";
            returnListItem.querySelector(".tanggal").innerText = data.created_at ?? "-";
            returnListItem.querySelector(".tanggal-approve").innerText = data.approved_at ?? "-";
            returnListItem.querySelector(".detail-roll").innerText = data.detail_item ?? "-";
            returnListItem.querySelector(".detail-roll").title = data.detail_item ?? "-";
            returnListItem.querySelector(".qty-roll").innerText = qtyText(data);
            returnListItem.querySelector(".return-item-card").style.setProperty("--c", unitColor(data.unit));
            returnListItem.querySelector(".roll-icon").innerHTML = miniRoll(unitCode(data.unit), Number(data.qty) || 0, 40);
            setStatus(returnListItem.querySelector(".status-roll"), data);

            returnListItem.addEventListener("click", (event) => {
                handleReturListItemClickEvent(returnListItem, data);
            });

            document.getElementById("return-list-container").append(returnListItem);
        }

        let dataMapTable = [];
        function buildCuttingReturnTable(refreshPage = true) {
            if (!DataTable.isDataTable('#return-list-table')) {
                $("#return-list-table").DataTable({
                    pageLength: 20,
                    ordering: false,
                    processing: true,
                    serverSide: true,
                    paging: true,
                    searching: true,
                    scrollY: '300px',
                    scrollX: '300px',
                    scrollCollapse: true,
                    ajax: {
                        method: 'post',
                        url: '{{ route('cutting-approve-return-data') }}',
                        dataType: 'json',
                        dataSrc: 'data',
                        data: function(d) {
                            d.table = true;
                            d.status = document.getElementById("filter-status").value;
                            d.search = document.getElementById("filter-search").value;
                            d.tanggalFrom = tanggalFrom;
                            d.tanggalTo = tanggalTo;
                        },
                    },
                    columns: [
                        { data:"id"},
                        { title: "ID Roll", data:"id_roll"},
                        { title: "Tanggal Return", data:"tanggal"},
                        { title: "Detail Item", data:"detail_item"},
                        { title: "Warna", data:"color"},
                        { title: "Qty", data:"qty"},
                        { title: "Unit", data:"unit"},
                        { title: "Status", data:"approved"},
                    ],
                    columnDefs: [
                        {
                            targets: [0],
                            render: (data, type, row, meta) => {
                                return `<button class="select-items-row btn btn-sb-secondary btn-sm" id="select-items-row-`+data+`" data-id="`+data+`"><i class="fa fa-search fa-sm"></button>`;
                            }
                        },
                        {
                            targets: [1],
                            render: (data, type, row, meta) => {
                                return `<i class="udot" style="--c:${unitColor(row.unit)}"></i>` + escHtml(data);
                            }
                        },
                        {
                            targets: [6],
                            render: (data, type, row, meta) => {
                                return `<b style="color:color-mix(in srgb, ${unitColor(row.unit)} 80%, #18181b)">` + escHtml(data) + `</b>`;
                            }
                        },
                        {
                            targets: [7],
                            render: (data, type, row, meta) => {
                                return `<span class="badge border rounded-pill px-3 py-2 `+(data ? 'bg-success-subtle text-success-emphasis' : 'bg-warning-subtle text-warning-emphasis')+`">`+(data ? "APPROVED" : "PENDING")+`</span>`;
                            }
                        }
                    ],
                    rowCallback: function (row, data) {
                        row.addEventListener("click", function (event) {
                            selectedItemsPopulate(String(data.id));
                        });

                        let selectItemsButton = row.querySelector("button.select-items-row");
                        if (selectItemsButton) {
                            selectItemsButton.onclick = function (event) {
                                event.stopPropagation(); // Prevent triggering row.onclick

                                openCuttingReturnModal(data);
                            };
                        }
                    },
                    drawCallback: function () {
                        selectedItemsClear();
                        selectedItemsHighlight();

                        // dataMap = [...dataMap, ...(this.api().rows().data().toArray()).filter((item) => !dataMap.some((d) => d.id == item.id) )];
                        dataMap = this.api().rows().data().toArray();
                    }
                });
            } else {
                $("#return-list-table").DataTable().ajax.reload(null, refreshPage);
            }
        }

        function handleReturListItemClickEvent(element, data = null) {
            let id = element.getAttribute("data-id");

            if (selectItems) {
                selectedItemsPopulate(id);
            } else {
                let currentData = data ? data : dataMap.find((item) => item.id == id);
                openCuttingReturnModal(data);
            }
        }

        function openCuttingReturnModal(data) {
            currentReturn = data;

            document.getElementById("cuttingReturnModal").style.setProperty("--c", unitColor(data.unit));
            document.getElementById("modal-roll-icon").innerHTML = miniRoll(unitCode(data.unit), Number(data.qty) || 0, 34);

            document.getElementById("modal-id-roll").innerText = data.id_roll ?? "-";
            document.getElementById("modal-tanggal").innerText = data.tanggal ?? "-";
            document.getElementById("modal-tanggal-approve").innerText = data.approved_at ? formatDate(data.approved_at) : "-";
            document.getElementById("modal-roll-subtitle").innerText = data.id_roll ?? "-";
            document.getElementById("modal-detail-item").innerText = data.detail_item ?? "-";
            document.getElementById("modal-qty").innerText = qtyText(data);
            document.getElementById("modal-lot").innerText = data.lot ?? "-";
            document.getElementById("modal-color").innerText = data.color ?? "-";
            document.getElementById("modal-date").innerText = data.created_at ?? data.tanggal ?? "-";
            document.getElementById("modal-date-approve").innerText = data.approved_at ?? "-";
            document.getElementById("modal-created-by").innerText = data.created_by_username ?? "-";
            document.getElementById("modal-approved-by").innerText = data.approved_by_username ?? "-";
            setStatus(document.getElementById("modal-status"), data);

            // Tombol hanya untuk retur yang masih pending. Reject tidak bisa kalau sudah diterima Warehouse
            document.getElementById("modal-action").classList.toggle("d-none", getStatus(data) != "Pending");
            document.getElementById("btn-reject-return").classList.toggle("d-none", data.received == 1);

            // Setting approve button
            document.getElementById("btn-approve-return").disabled = getStatus(data) == "Approved";
            document.getElementById("btn-approve-return").classList.toggle("d-none", getStatus(data) == "Approved");

            // Setting unapprove button
            document.getElementById("btn-unapprove-return").disabled = getStatus(data) != "Approved";
            document.getElementById("btn-unapprove-return").classList.toggle("d-none", getStatus(data) != "Approved");

            bootstrap.Modal.getOrCreateInstance(document.getElementById("cuttingReturnModal")).show();
        }

        function approveReturn() {
            processReturn("{{ route('approve-cutting-approve-return') }}", "Approve retur " + currentReturn.id_roll + "?", "Qty retur " + qtyText(currentReturn), "Approve");
        }

        function rejectReturn() {
            processReturn("{{ route('reject-cutting-approve-return') }}", "Reject retur " + currentReturn.id_roll + "?", "Data retur akan dihapus dan saldo roll dikembalikan ke Cutting.", "Reject");
        }

        function unapproveReturn() {
            processReturn("{{ route('unapprove-cutting-approve-return') }}", "Batalkan approve retur " + currentReturn.id_roll + "?", "Qty retur " + qtyText(currentReturn), "Batal approve");
        }

        // Konfirmasi, lalu kirim approve / reject ke server
        function processReturn(url, title, text, buttonText) {
            const id = currentReturn.id;

            Swal.fire({
                icon: "question",
                title: title,
                text: text,
                showCancelButton: true,
                confirmButtonText: buttonText,
                cancelButtonText: "Batal",
                confirmButtonColor: buttonText == "Reject" ? "#dc3545" : "#041d3d",
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                loading(true);

                $.ajax({
                    type: "post",
                    url: url + "/" + id,
                    dataType: "json",
                    success: function (response) {
                        showMessage(response.status == 200 ? "success" : "error", response.message);
                    },
                    error: function (jqXHR) {
                        showMessage("error", jqXHR.responseJSON?.message ?? "Terjadi kesalahan.");
                    },
                    complete: function () {
                        selectedItemsClear();
                        bootstrap.Modal.getOrCreateInstance(document.getElementById("cuttingReturnModal")).hide();
                        if (isTable) {
                            buildCuttingReturnTable(refreshPage=false);
                        } else {
                            fetchReturnData(currentPage);
                        }
                        loading(false);
                    }
                });
            });
        }

        // Select Items Mode
        function toggleReturnList(element = null) {
            isTable = element ? (element.value == 'table') : !isTable;

            selectedItemsClear();

            document.getElementById("return-list-item-container").classList.toggle("d-none", isTable);
            document.getElementById("return-list-table-container").classList.toggle("d-none", !isTable);

            if (isTable) {
                buildCuttingReturnTable();

                $("#return-list-table").DataTable().columns.adjust();
            } else {
                fetchReturnData();
            }
        }

        // Select Items Mode
        function toggleSelectItems(param) {
            selectItems = param ?? !selectItems;

            selectedItemsClear();

            document.getElementById("select-items-mode").classList.toggle("active", selectItems);
            document.getElementById("select-items-mode").innerHTML = selectItems ? "Metode : <i class='fa fa-hand-pointer'></i> Pilih Item" : "Metode : <i class='fa fa-magnifying-glass'></i> Cek Detail";

            document.getElementById("mode-info").innerHTML = selectItems ? "Klik item untuk memilih item" : "Klik item untuk detail";

            selectedItemsActionShow();
        }

        function similarRegex(text, pattern) {
            let patternRegex = new RegExp(pattern, 'ig');

            return patternRegex.test(text);
        }

        // Select All
        function selectItemsAll() {
            if (selectItems) {
                let filteredDataMap = dataMap.filter((item) => {
                    let status = document.getElementById("filter-status").value;
                    let search = document.getElementById("filter-search").value;

                    let filterTanggal = (item.tanggal >= tanggalFrom || "" == tanggalFrom) && (item.tanggal <= tanggalTo || "" == tanggalTo)
                    let filterStatus = (similarRegex(getStatus(item), status) || "" == status);
                    let filterSearch = (similarRegex(item.tanggal, search) || similarRegex(item.id_roll, search) || similarRegex(item.detail_item, search) || similarRegex(item.created_by_username, search) || "" == search);

                    return filterTanggal && filterStatus && filterSearch;
                });

                filteredDataMap.forEach((item) => {
                    if (!selectedItems.includes(String(item.id))) {
                        selectedItemsPopulate(String(item.id));
                    }
                });
            }
        }

        function selectItemsAllRows(element) {
            if (element.checked) {
                selectItemsAll();
            } else {
                selectedItemsClear();
            }
        }

        // Populate one
        function selectedItemsPopulate(id) {
            if (selectItems) {
                let alreadySelected = selectedItems.includes(id);

                if (alreadySelected) {
                    selectedItems = selectedItems.filter((item) => item != id);

                    if (selectedItems.length < 1) {
                        selectedItemStatus = '';
                    }
                } else {
                    if (selectedItemStatusCheck(id)) {
                        return Swal.fire({
                            icon: "error",
                            title: "Gagal",
                            html: "Tidak dapat memilih status yang berbeda."
                        });
                    }

                    selectedItems.push(id);
                }

                selectedItemsHighlight();
            }
        }

        // Clear All
        function selectedItemsClear() {
            selectedItems = [];

            selectedItemStatus = "";

            selectedItemsHighlight();
        }

        // Selected Items Higlight
        function selectedItemsHighlight() {
            let returnListItems = document.querySelectorAll(".return-list-items");
            if (isTable) {
                returnListItems = document.querySelectorAll(".select-items-row");
            }

            returnListItems.forEach((item) => {
                let thisItem = item;
                let currentId = thisItem.getAttribute("data-id");

                let currentItem = thisItem;
                if (isTable) {
                    currentItem = thisItem.closest("tr");
                }

                if (selectedItems.includes(currentId)) {
                    if (isTable) {
                        thisItem.checked = true;
                    }
                    currentItem.classList.add("selected-items")
                } else {
                    if (isTable) {
                        thisItem.checked = false;
                    }

                    currentItem.classList.remove("selected-items")
                }
            });

            selectedItemsSummary();
        }

        // Selected Items Action
        function selectedItemsSummary() {
            let currentSelectedItems = dataMap.filter((item) => selectedItems.includes(String(item.id)));

            let selectedItemsCount = currentSelectedItems.length;
            let selectedItemsSummary = currentSelectedItems.reduce((sum, current) => { sum[current.unit] = (sum[current.unit] || 0) + Number(current.qty); return sum; }, {});

            console.log(selectedItemsSummary);

            let selectedItemsSummaryText = "";
            for (let key in selectedItemsSummary) {
                if (selectedItemsSummaryText.length > 0) {
                    selectedItemsSummaryText += " , ";
                }
                selectedItemsSummaryText += Number(selectedItemsSummary[key]).round(2) + " " + key;
            };

            document.getElementById("selected-items-count").innerText = selectedItemsCount;
            document.getElementById("selected-items-sum").innerText = selectedItemsSummaryText;

            selectedItemsActionSetting();
        }

        function selectedItemsActionShow() {
            let selectedItemsActionElement = document.getElementById("selected-items-action");

            if (selectedItemsActionElement) {
                selectedItemsActionElement.classList.toggle("d-none", !selectItems);

                selectedItemsActionSetting();
            }
        }

        function selectedItemsActionSetting() {
            document.getElementById("mass-reject").classList.toggle("d-none", selectedItemStatus == '' || selectedItemStatus == "Approved");

            document.getElementById("mass-approve").classList.toggle("d-none", selectedItemStatus == '' || selectedItemStatus == "Approved");

            document.getElementById("mass-unapprove").classList.toggle("d-none", selectedItemStatus == '' || selectedItemStatus != "Approved");

            document.getElementById("unselect-items-all").classList.toggle("d-none", selectedItems.length < 1);
        }

        // Selected Items Status
        function selectedItemStatusCheck(id) {
            console.log(selectedItemStatus);

            if (selectedItemStatus != '') {
                let currentData = dataMap.find((item) => item.id == id);

                if (currentData) {
                    return selectedItemStatus != getStatus(currentData);
                }
            } else {
                selectedItemStatusSet(id);

                return false;
            }

            return true;
        }

        function selectedItemStatusSet(id) {
            let currentData = dataMap.find((item) => item.id == id);

            if (currentData) {
                selectedItemStatus = getStatus(currentData);
            }
        }

        function massReject() {
            let message = selectedItemsActionMessage();

            return processReturnMass("{{ route('mass-reject-cutting-approve-return') }}", "Reject retur berikut?", message, "Reject");
        }

        function massApprove() {
            let message = selectedItemsActionMessage();

            return processReturnMass("{{ route('mass-approve-cutting-approve-return') }}", "Approve retur berikut?", message, "Approve");
        }

        function massUnapprove() {
            let message = selectedItemsActionMessage();

            return processReturnMass("{{ route('mass-unapprove-cutting-approve-return') }}", "Batalkan approve dari retur berikut?", message, "Batal Approve");
        }

        function selectedItemsActionMessage() {
            let message = "";
            selectedItems.forEach((item) => {
                let currentData = dataMap.find((d) => d.id == item );

                if (currentData) {
                    message += currentData.id_roll + " | " + currentData.tanggal + " | " + currentData.qty + " " + currentData.unit + "<br>";
                }
            })

            return message;
        }

        // Konfirmasi, lalu kirim approve / reject ke server
        function processReturnMass(url, title, text, buttonText) {
            Swal.fire({
                icon: "question",
                title: title,
                html: text,
                showCancelButton: true,
                confirmButtonText: buttonText,
                cancelButtonText: "Batal",
                confirmButtonColor: buttonText == "Reject" ? "#dc3545" : "#041d3d",
            }).then((result) => {
                if (!result.isConfirmed) {
                    return;
                }

                loading(true);

                $.ajax({
                    type: "post",
                    url: url,
                    data: {
                        ids: selectedItems
                    },
                    dataType: "json",
                    success: function (response) {
                        showMessage(response.status == 200 ? "success" : "error", response.message);
                    },
                    error: function (jqXHR) {
                        showMessage("error", jqXHR.responseJSON?.message ?? "Terjadi kesalahan.");
                    },
                    complete: function () {
                        selectedItemsClear();
                        bootstrap.Modal.getOrCreateInstance(document.getElementById("cuttingReturnModal")).hide();
                        if (isTable) {
                            buildCuttingReturnTable(refreshPage=false);
                        } else {
                            fetchReturnData(currentPage);
                        }
                        loading(false);
                    }
                });
            });
        }

        // Status retur untuk tampilan
        function getStatus(data) {
            return data.approved == 1 ? "Approved" : "Pending";
        }

        function setStatus(element, data) {
            const status = getStatus(data);
            const color = status == "Approved" ? "success" : "warning";

            element.classList.remove("bg-warning-subtle", "text-warning-emphasis", "bg-success-subtle", "text-success-emphasis");
            element.classList.add("bg-" + color + "-subtle", "text-" + color + "-emphasis");
            element.innerText = status;
        }

        function qtyText(data) {
            return (data.qty ?? 0) + " " + (data.unit ?? "");
        }

        function showMessage(icon, message) {
            Swal.fire({ icon: icon, title: icon == "success" ? "Berhasil" : "Gagal", html: message });
        }

        function loading(show) {
            document.getElementById("loading").classList.toggle("d-none", !show);
        }
    </script>
@endsection

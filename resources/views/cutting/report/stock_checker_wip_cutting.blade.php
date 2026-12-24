@extends('layouts.index')

@section('custom-link')
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.css') }}">
    <!-- jQuery -->
    <script src="{{ asset('plugins/datatables 2.0/jquery-3.3.1.js') }}"></script>

    <style>
        #datatable th,
        #datatable td {
            white-space: nowrap;
            vertical-align: middle;
        }
    </style>
@endsection

@section('content')
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-search"></i> Stock Checker WIP Cutting</h5>
        </div>

        <div class="card-body">
            <div class="row align-items-end g-3 mb-1">
                <div class="col-md-2">
                    <label class="form-label"><small><b>Start Date</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="start_date" value="{{ date('Y-m-01') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><small><b>End Date</b></small></label>
                    <input type="date" class="form-control form-control-sm" id="end_date" value="{{ date('Y-m-d') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><small><b>WS</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="ws" placeholder="No. WS">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><small><b>SO Det ID</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="so_det_id" placeholder="Pisahkan koma">
                </div>
            </div>
            <div class="row align-items-end g-3 mb-1">
                <div class="col-md-2">
                    <label class="form-label"><small><b>Color</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="color" placeholder="Opsional">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><small><b>Size</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="size" placeholder="Opsional">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><small><b>Panel</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="panel" placeholder="Opsional">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><small><b>Part</b></small></label>
                    <input type="text" class="form-control form-control-sm" id="part" placeholder="Opsional">
                </div>
                <div class="col-md-1">
                    <a class="btn btn-outline-primary btn-sm w-100" onclick="checkStock()">
                        <i class="fas fa-search"></i> Cek
                    </a>
                </div>
            </div>
            <small class="text-muted d-block mb-3">Isi minimal <b>WS</b> atau <b>SO Det ID</b>. Color / size / panel / part harus sama persis dengan data (tidak peka huruf besar/kecil untuk panel &amp; part; size boleh format "S - DEST").</small>

            <div class="table-responsive">
                <table id="datatable" class="table table-bordered table-striped table-hover table-sm w-100">
                    <thead class="bg-sb">
                        <tr>
                            <th class="text-center">Worksheet</th>
                            <th class="text-center">Buyer</th>
                            <th class="text-center">Style</th>
                            <th class="text-center">Color</th>
                            <th class="text-center">Size</th>
                            <th class="text-center">Panel</th>
                            <th class="text-center">Part</th>
                            <th class="text-center">Saldo Awal</th>
                            <th class="text-center">In</th>
                            <th class="text-center">Replacement</th>
                            <th class="text-center">Scrap</th>
                            <th class="text-center">Out</th>
                            <th class="text-center">Switching OUT</th>
                            <th class="text-center">Switching IN</th>
                            <th class="text-center">Adjustment</th>
                            <th class="text-center">Saldo Akhir</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@section('custom-script')
    <script src="{{ asset('plugins/datatables 2.0/dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.js') }}"></script>

    <script>
        // Kolom sama dengan Report Mutasi WIP Cutting Detail
        const stockColumns = [
            { data: 'ws' },
            { data: 'buyer' },
            { data: 'styleno' },
            { data: 'color' },
            { data: 'size' },
            { data: 'panel' },
            { data: 'nama_part' },
            { data: 'saldo_awal', className: 'text-end' },
            { data: 'qty_cut', className: 'text-end' },
            { data: 'qty_replace', className: 'text-end' },
            { data: 'qty_scrap', className: 'text-end' },
            { data: 'qty_dc', className: 'text-end' },
            { data: 'switching_out', className: 'text-end' },
            { data: 'switching_in', className: 'text-end' },
            { data: 'qty_adjustment', className: 'text-end' },
            { data: 'saldo_akhir_adjustment', className: 'text-end' },
        ];

        let stockTable = null;

        function checkStock() {
            const params = {
                start_date: $('#start_date').val(),
                end_date: $('#end_date').val(),
                ws: $('#ws').val().trim(),
                color: $('#color').val().trim(),
                size: $('#size').val().trim(),
                so_det_id: $('#so_det_id').val().trim(),
                panel: $('#panel').val().trim(),
                part: $('#part').val().trim(),
            };

            if (!params.start_date || !params.end_date) {
                Swal.fire('Perhatian', 'Isi Start Date dan End Date.', 'warning');
                return;
            }

            if (!params.ws && !params.so_det_id) {
                Swal.fire('Perhatian', 'Isi minimal WS atau SO Det ID.', 'warning');
                return;
            }

            Swal.fire({ title: 'Loading...', text: 'Mengecek stock...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            stockTable = $('#datatable').DataTable({
                destroy: true,
                ordering: false,
                serverSide: true,
                paging: true,
                searching: true,
                scrollX: true,
                processing: true,
                ajax: {
                    url: '{{ route('stock_checker_wip_cutting') }}',
                    data(d) {
                        Object.assign(d, params);
                    },
                    dataSrc(json) {
                        Swal.close();
                        return json.data;
                    },
                    error(xhr) {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Gagal memuat data.';
                        Swal.fire('Error', msg, 'error');
                    }
                },
                columns: stockColumns,
            });
        }

        // Enter di input filter = Cek
        $('#ws, #color, #size, #so_det_id, #panel, #part').on('keypress', function (e) {
            if (e.which === 13) checkStock();
        });
    </script>
@endsection

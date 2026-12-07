@extends('layouts.index')

@section('custom-link')
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/jquery.dataTables.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/datatables 2.0/fixedColumns.bootstrap4.min.css') }}">
    <!-- jQuery -->
    <script src="{{ asset('plugins/datatables 2.0/jquery-3.3.1.js') }}"></script>

    <!-- Select2 -->
    <link rel="stylesheet" href="{{ asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    {{-- <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script> --}}
    <script src="{{ asset('plugins/apexcharts/apexcharts_new.js') }}"></script>

    <style>
        /* Custom styles for the table */

        /* fixedColumns memaksa header kolom beku jadi putih; kembalikan ke biru table-primary */
        table.dataTable thead tr > .dtfc-fixed-start,
        table.dataTable thead tr > .dtfc-fixed-left {
            background-color: var(--bs-table-bg, #cfe2ff);
        }

        .table-bordered {

            border: 1px solid black;
            /* Change thickness of the outer border */

        }

        .table-bordered th,
        .table-bordered td {

            border: 1px solid black;
            /* Change thickness of inner borders */

        }
    </style>
@endsection

@section('content')
    <div class="card card-sb">
        <div class="card-header">
            <h5 class="card-title fw-bold mb-0"><i class="fas fa-tv"></i> Monitoring Order</h5>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-3 mb-3">
                <div class="mb-3 flex-fill" style="width: 200px;">
                    <label class="form-label"><small><b>Buyer</b></small></label>
                    <div class="input-group">
                        <select class="form-control select2bs4 form-control-sm rounded" id="buyer_filter"
                            name="buyer_filter"
                            onchange="get_monitoring_reff();get_monitoring_ws();get_monitoring_color();get_monitoring_size();"
                            style="width: 100%;">
                            @foreach ($data_buyer as $databuyer)
                                <option value="{{ $databuyer->isi }}">
                                    {{ $databuyer->tampil }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                {{-- <div class="mb-3 flex-fill" style="width: 150px;">
                    <label class="form-label"><small><b>Style</b></small></label>
                    <select class='form-control select2bs4 form-control-sm rounded' style='width: 100%;' name='style_filter'
                        id='style_filter'
                        onchange="get_monitoring_reff();get_monitoring_ws();get_monitoring_color();get_monitoring_size();"></select>
                </div> --}}
                <div class="mb-3 flex-fill" style="width: 100px;">
                    <label class="form-label"><small><b>Reff / Style</b></small></label>
                    <select class='form-control select2bs4 form-control-sm rounded' style='width: 100%;' name='reff_filter'
                        id='reff_filter'
                        onchange="get_monitoring_ws();get_monitoring_color();get_monitoring_size();"></select>
                </div>
                <div class="mb-3 flex-fill">
                    <label class="form-label"><small><b>WS</b></small></label>
                    <select class='form-control select2bs4 form-control-sm rounded' style='width: 100%;' name='ws_filter'
                        id='ws_filter' onchange="get_monitoring_color();get_monitoring_size();"></select>
                </div>
                <div class="mb-3 flex-fill">
                    <label class="form-label"><small><b>Color</b></small></label>
                    <select class='form-control select2bs4 form-control-sm rounded' style='width: 100%;' name='color_filter'
                        id='color_filter' onchange="get_monitoring_size();"></select>
                </div>
                <div class="mb-3 flex-fill">
                    <label class="form-label"><small><b>Size</b></small></label>
                    <select class='form-control select2bs4 form-control-sm rounded' style='width: 100%;' name='size_filter'
                        id='size_filter'></select>
                </div>
                <div class="mb-3 flex-fill d-flex align-items-end">
                    <a onclick="dataTableReload()" class="btn btn-outline-primary btn-sm position-relative">
                        <i class="fas fa-search fa-sm"></i>
                    </a>
                    <a onclick="export_excel()" class="btn btn-outline-success btn-sm ms-2">
                        Export Excel
                    </a>
                </div>
            </div>

            <div id="chart"></div>

            <div class="table-responsive">
                <table id="datatable" class="table table-bordered table-striped w-100 text-nowrap">
                    <thead class="table-primary">
                        <tr style='text-align:center; vertical-align:middle'>
                            <th>Buyer</th>
                            <th>WS</th>
                            <th>Reff</th>
                            <th>Color</th>
                            <th>Size</th>
                            {{-- <th>Style</th> --}}
                            <th>Tgl. Shipment</th>
                            <th>Qty PO</th>
                            <th style="--bs-table-bg:#FF9130; background-color:#FF9130">Cutting</th>
                            <th style="--bs-table-bg:#FF9130; background-color:#FF9130">Blc Cutting</th>
                            <th style="--bs-table-bg:#87A2FF; background-color:#87A2FF">Loading</th>
                            <th style="--bs-table-bg:#87A2FF; background-color:#87A2FF">Blc Loading</th>
                            <th style="--bs-table-bg:#FFF574; background-color:#FFF574">Sewing</th>
                            <th style="--bs-table-bg:#FFF574; background-color:#FFF574">Blc Sewing</th>
                            <th style="--bs-table-bg:#FFF574; background-color:#FFF574">Reject Sewing</th>
                            <th style="--bs-table-bg:#FFB4A2; background-color:#FFB4A2">Finishing Proses</th>
                            <th style="--bs-table-bg:#FFB4A2; background-color:#FFB4A2">Blc Finishing Proses</th>
                            <th style="--bs-table-bg:#FFB4A2; background-color:#FFB4A2">Reject Finishing Proses</th>
                            <th style="--bs-table-bg:#96E5D1; background-color:#96E5D1">QC Finishing</th>
                            <th style="--bs-table-bg:#96E5D1; background-color:#96E5D1">Blc QC Finishing</th>
                            <th style="--bs-table-bg:#96E5D1; background-color:#96E5D1">Reject QC Finishing</th>
                            <th style="--bs-table-bg:#7cf7ba; background-color:#7cf7ba">Packing</th>
                            <th style="--bs-table-bg:#7cf7ba; background-color:#7cf7ba">Blc Packing</th>
                            <th style="--bs-table-bg:#77B254; background-color:#77B254">Packing Scan</th>
                            <th style="--bs-table-bg:#77B254; background-color:#77B254">Blc Packing Scan</th>
                            <th style="--bs-table-bg:#A19AD3; background-color:#A19AD3">Shipment</th>
                            <th style="--bs-table-bg:#A19AD3; background-color:#A19AD3">Blc Shipment</th>
                            <th>Finishing Proses Trigger</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <th colspan="6">Total</th>
                            <th id="total_qty_po"></th>
                            <th id="total_final_cut"></th>
                            <th id="total_blc_cut"></th>
                            <th id="total_final_loading"></th>
                            <th id="total_blc_loading"></th>
                            <th id="total_final_output_rfts"></th>
                            <th id="total_blc_output_rfts"></th>
                            <th id="total_reject_sewing"></th>
                            <th id="total_final_output_fns_proses"></th>
                            <th id="total_blc_output_fns_proses"></th>
                            <th id="total_reject_fns_proses"></th>
                            <th id="total_final_output_rfts_packing"></th>
                            <th id="total_blc_output_rfts_packing"></th>
                            <th id="total_reject_qc_finishing"></th>
                            <th id="total_final_output_rfts_packing_po"></th>
                            <th id="total_blc_output_rfts_packing_po"></th>
                            <th id="total_final_scan"></th>
                            <th id="total_blc_scan"></th>
                            <th id="total_final_out"></th>
                            <th id="total_blc_out"></th>
                            <th id="total_final_output_fns_proses_trigger"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

        </div>
    </div>
@endsection

@section('custom-script')
    <!-- DataTables & Plugins -->
    <script src="{{ asset('plugins/select2/js/select2.full.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.bootstrap4.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables 2.0/dataTables.fixedColumns.min.js') }}"></script>
    <script src="{{ asset('plugins/datatables-rowsgroup/dataTables.rowsGroup.js') }}"></script>
    <script src="{{ asset('plugins/export_excel_js/exceljs.min.js') }}"></script>
    <script>
        // Select2 Autofocus
        $(document).on('select2:open', () => {
            document.querySelector('.select2-search__field').focus();
        });

        // Initialize Select2 Elements
        $('.select2').select2();

        // Initialize Select2BS4 Elements
        $('.select2bs4').select2({
            theme: 'bootstrap4',
            containerCssClass: 'form-control-sm rounded'
        });
    </script>
    <script>
        $(document).ready(() => {

            // setInterval(dataTableReload, 300000);
            // 300000

            $('#buyer_filter').val('');
            $('#buyer_filter').change();
            // dataTableReload();
        });

        function notif() {
            alert("Maaf, Fitur belum tersedia!");
        }
        let chart; // Declare chart variable in a higher scope
        function update_chart(newData, maxXValue) {
            // Prepare the series data with colors
            const seriesData = newData.map(item => ({
                x: item.category,
                y: item.actual,
                goals: [{
                    name: 'Expected',
                    value: item.expected,
                    strokeWidth: 5,
                    strokeHeight: 25,
                    strokeColor: '#775DD0' // Color for the expected line
                }],
                color: item.color // Use the color property from newData
            }));

            // Prepare the options with the new data
            var options = {
                series: [{
                    name: 'Actual',
                    data: seriesData // Use the seriesData with colors
                }],
                chart: {
                    height: 350,
                    type: 'bar'
                },
                plotOptions: {
                    bar: {
                        horizontal: true,
                        distributed: true // Add this option to distribute bars
                    }
                },
                dataLabels: {
                    enabled: true,
                    style: {
                        fontSize: '14px', // Increase the font size
                        // fontWeight: 'bold', // Make the text bold
                        colors: ['black'] // Set the font color to black
                    },
                    formatter: function(val, opt) {
                        const goals = opt.w.config.series[opt.seriesIndex].data[opt.dataPointIndex].goals;
                        if (goals && goals.length) {
                            const expectedValue = goals[0].value;
                            const difference = expectedValue - val; // Calculate the difference
                            // Format the difference with parentheses and a sign
                            const formattedDifference = Number(difference) > 0 ? `(-${difference})` :
                                `(${difference*-1})`;
                            console.log(formattedDifference, difference, val, expectedValue, Number(difference) >=
                                0);
                            return `${val} ${formattedDifference} / ${expectedValue}`; // Format the output
                        }
                        return val;
                    }
                },
                yaxis: {
                    min: 0, // Set the minimum value for the x-axis
                    max: maxXValue, // Set the maximum value for the x-axis
                    labels: {
                        style: {
                            fontSize: '12px', // Increase the font size for category labels
                            fontWeight: 'bold' // Make the category labels bold
                        }
                    }
                },

                legend: {
                    show: true
                },


                colors: newData.map(item => item.color) // Set the colors for the bars

            };

            if (chart) {
                chart.destroy();
            }

            // Create a new chart instance with the updated options
            chart = new ApexCharts(document.querySelector("#chart"), options);

            chart.render();
        }

        function get_monitoring_reff() {
            let buyer_filter = $("#buyer_filter").val();
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_reff') }}',
                data: {
                    buyer: buyer_filter
                },
                success: function(html) {
                    if (html != "") {
                        $("#reff_filter").html(html);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function get_monitoring_ws() {
            let buyer_filter = $("#buyer_filter").val();
            let reff_filter = $("#reff_filter").val();
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_ws') }}',
                data: {
                    buyer: buyer_filter,
                    // style: style_filter,
                    reff: reff_filter
                },
                success: function(html) {
                    if (html != "") {
                        $("#ws_filter").html(html);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function get_monitoring_color() {
            let buyer_filter = $("#buyer_filter").val();
            // let style_filter = $("#style_filter").val();
            let reff_filter = $("#reff_filter").val();
            let ws_filter = $("#ws_filter").val();
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_color') }}',
                data: {
                    buyer: buyer_filter,
                    // style: style_filter,
                    reff: reff_filter,
                    ws: ws_filter
                },
                success: function(html) {
                    if (html != "") {
                        $("#color_filter").html(html);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function get_monitoring_size() {
            let buyer_filter = $("#buyer_filter").val();
            let reff_filter = $("#reff_filter").val();
            let ws_filter = $("#ws_filter").val();
            let color_filter = $("#color_filter").val();
            $.ajax({
                type: "GET",
                url: '{{ route('get_ppic_monitoring_order_size') }}',
                data: {
                    buyer: buyer_filter,
                    reff: reff_filter,
                    ws: ws_filter,
                    color: color_filter
                },
                success: function(html) {
                    if (html != "") {
                        $("#size_filter").html(html);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("AJAX Error: ", status, error);
                }
            });
        }

        function dataTableReload() {

            if (!$("#reff_filter").val()) {
                // Show a warning message if reff_filter is empty
                alert("Harap Isi Reff FIlter"); // You can replace this with a more sophisticated popup if needed
                return; // Exit the function if the condition is not met
            }
            // Check if DataTable is already initialized
            if ($.fn.DataTable.isDataTable('#datatable')) {
                // Clear the table data
                $('#datatable').DataTable().clear().draw();
                // Destroy the existing DataTable instance
                $('#datatable').DataTable().destroy();
            }

            // Re-initialize the DataTable
            datatable = $("#datatable").DataTable({
                scrollY: "250px",
                serverSide: false,
                processing: true,
                responsive: true,
                scrollX: true,
                scrollCollapse: true,
                paging: false,
                ordering: false,
                autoWidth: true,
                searching: true,
                fixedColumns: {
                    leftColumns: 7
                },
                ajax: {
                    url: '{{ route('show_lap_monitoring_order') }}',
                    data: function(d) {
                        d.buyer_filter = $('#buyer_filter').val();
                        // d.style_filter = $('#style_filter').val();
                        d.reff_filter = $('#reff_filter').val();
                        d.ws_filter = $('#ws_filter').val();
                        d.color_filter = $('#color_filter').val();
                        d.size_filter = $('#size_filter').val();
                    },
                },
                columns: [{
                        data: 'buyer'
                    }, {
                        data: 'ws'
                    },
                    {
                        data: 'reff_no'
                    },
                    {
                        data: 'color'
                    },
                    {
                        data: 'size'
                    },
                    // {
                    //     data: 'styleno_prod'
                    // },
                    {
                        data: 'tgl_shipment_fix'
                    },
                    {
                        data: 'qty_po'
                    },
                    {
                        data: 'final_cut'
                    },
                    {
                        data: 'blc_cut'
                    },
                    {
                        data: 'final_loading'
                    },
                    {
                        data: 'blc_loading'
                    },
                    {
                        data: 'final_output_rfts'
                    },
                    {
                        data: 'blc_output_rfts'
                    },
                    {
                        data: 'qty_reject_sewing'
                    },
                    {
                        data: 'final_output_fns_proses'
                    },
                    {
                        data: 'blc_output_fns_proses'
                    },
                    {
                        data: 'qty_reject_fns_proses'
                    },
                    {
                        data: 'final_output_finishing'
                    },
                    {
                        data: 'blc_output_finishing'
                    },
                    {
                        data: 'qty_reject_qc_finishing'
                    },
                    {
                        data: 'final_output_rfts_packing'
                    },
                    {
                        data: 'blc_output_rfts_packing'
                    },
                    {
                        data: 'final_qty_scan'
                    },
                    {
                        data: 'blc_qty_scan'
                    },
                    {
                        data: 'final_qty_fg'
                    },
                    {
                        data: 'blc_qty_fg'
                    },
                    {
                        data: 'final_output_fns_proses_trigger',
                        visible: false
                    },
                ],
                columnDefs: [{
                        // Reject Sewing, Reject Finishing Proses, Reject QC Finishing: teks merah jika > 0
                        // (harus di urutan pertama: createdCell definisi sebelumnya menang atas "_all")
                        targets: [13, 16, 19],
                        createdCell: function(td, cellData) {
                            $(td).css("font-weight", "bold");
                            if (parseFloat(cellData) > 0) {
                                $(td).css("color", "red");
                            }
                        }
                    },
                    {
                        targets: [6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17,
                            18, 19, 20, 21, 22, 23, 24, 25
                        ], // Indices of columns to align right
                        className: 'text-right' // Apply right alignment
                    },
                    {
                        "className": "align-middle",
                        "targets": "_all",
                        createdCell: function(td) {
                            $(td).css("font-weight", "bold");
                        }
                    },
                ],
                createdRow: function(row, data, dataIndex) {
                    // Set the font weight to bold for all cells
                    $(row).find('td').css('font-weight', 'bold');
                    // Get the specific cells for qty_po and final_cut
                    var qtyPoCell = $(row).find('td').eq(6);
                    var finalCutCell = $(row).find('td').eq(7);
                    var blcCutCell = $(row).find('td').eq(8);
                    var finalLoadingCell = $(row).find('td').eq(9);
                    var blcLoadingCell = $(row).find('td').eq(10);
                    var finalOutputRftsCell = $(row).find('td').eq(11);
                    var blcOutputRftsCell = $(row).find('td').eq(12);
                    var finalOutputFnsProsesCell = $(row).find('td').eq(14);
                    var blcOutputFnsProsesCell = $(row).find('td').eq(15);
                    var finalOutputRftsPackingCell = $(row).find('td').eq(17);
                    var blcOutputRftsPackingCell = $(row).find('td').eq(18);
                    var finalOutputRftsPackingPoCell = $(row).find('td').eq(20);
                    var blcOutputRftsPackingPoCell = $(row).find('td').eq(21);
                    var finalScanCell = $(row).find('td').eq(22);
                    var blcScanCell = $(row).find('td').eq(23);
                    var finalFGOutCell = $(row).find('td').eq(24);
                    var blcFGOutCell = $(row).find('td').eq(25);
                    var finalOutputFnsProsesCell = $(row).find('td').eq(26);

                    if (parseFloat(data.blc_cut) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_cut) < '0') {
                        blcCutCell.css('color', 'red');
                    } else {
                        blcCutCell.css('color', 'black');
                    }


                    if (parseFloat(data.blc_loading) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_loading) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcLoadingCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcLoadingCell.css('color', 'black');
                    }

                    if (parseFloat(data.blc_output_rfts) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_output_rfts) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcOutputRftsCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcOutputRftsCell.css('color', 'black');
                    }

                    if (parseFloat(data.blc_output_fns_proses) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_output_fns_proses) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcOutputFnsProsesCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcOutputFnsProsesCell.css('color', 'black');
                    }

                    if (parseFloat(data.blc_output_finishing) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_output_finishing) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcOutputRftsPackingCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcOutputRftsPackingCell.css('color', 'black');
                    }

                    if (parseFloat(data.blc_output_rfts_packing) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_output_rfts_packing) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcOutputRftsPackingPoCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcOutputRftsPackingPoCell.css('color', 'black');
                    }

                    if (parseFloat(data.blc_qty_scan) < parseFloat(data.qty_po) &&
                        parseFloat(data.blc_qty_scan) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcScanCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcScanCell.css('color', 'black');
                    }

                    if (parseFloat(data.blc_qty_fg) < parseFloat(data.qty_po) && parseFloat(data
                            .blc_qty_fg) < '0') {
                        // If final_cut is less than qty_po, set text color to red for final_cut
                        blcFGOutCell.css('color', 'red');
                    } else {
                        // Otherwise, set text color to black for final_cut
                        blcFGOutCell.css('color', 'black');
                    }


                },
                initComplete: function () {
                    var api = this.api();

                    var totalFinalOutputFnsProsesTrigger = api.column(26).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0);

                    api.column(14).visible(totalFinalOutputFnsProsesTrigger > 0);
                    api.column(15).visible(totalFinalOutputFnsProsesTrigger > 0);
                    api.column(16).visible(totalFinalOutputFnsProsesTrigger > 0);
                },
                drawCallback: function(settings) {
                    // Calculate totals
                    var api = this.api();


                    // Calculate totals based on the currently displayed data

                    var totalQtyPo = api.column(6, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFinalCut = api.column(7, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcCut = api.column(8, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFinalLoading = api.column(9, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcLoading = api.column(10, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFinalOutputRfts = api.column(11, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcOutputRfts = api.column(12, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalRejectSewing = api.column(13, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFinalOutputFnsProses = api.column(14, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalRejectFnsProses = api.column(16, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcOutputFnsProses = api.column(15, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    // api.column(13).visible(totalFinalOutputFnsProses > 0);
                    // api.column(14).visible(totalFinalOutputFnsProses > 0);

                    var totalFinalOutputRftsPacking = api.column(17, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcOutputRftsPacking = api.column(18, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalRejectQcFinishing = api.column(19, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFinalOutputRftsPackingPo = api.column(20, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcOutputRftsPackingPo = api.column(21, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalTotScan = api.column(22, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcTotScan = api.column(23, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFGOut = api.column(24, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalblcFGOut = api.column(25, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    var totalFinalOutputFnsProsesTrigger = api.column(26, {
                        search: 'applied'
                    }).data().reduce(function(a, b) {
                        return (parseFloat(a) || 0) + (parseFloat(b) || 0);
                    }, 0)

                    // Update footer with totals

                    $('#total_qty_po').text(totalQtyPo);
                    $('#total_final_cut').text(totalFinalCut);
                    $('#total_blc_cut').text(totalblcCut).css('color', totalblcCut < 0 ? 'red' : 'black');
                    $('#total_final_loading').text(totalFinalLoading);
                    $('#total_blc_loading').text(totalblcLoading).css('color', totalblcLoading < 0 ? 'red' :
                        'black');
                    $('#total_final_output_rfts').text(totalFinalOutputRfts);
                    $('#total_blc_output_rfts').text(totalblcOutputRfts).css('color', totalblcOutputRfts < 0 ?
                        'red' : 'black');
                    $('#total_reject_sewing').text(totalRejectSewing).css('color', totalRejectSewing > 0 ? 'red' : 'black');
                    $('#total_final_output_fns_proses').text(totalFinalOutputFnsProses);
                    $('#total_blc_output_fns_proses').text(totalblcOutputFnsProses).css('color', totalblcOutputFnsProses < 0 ?
                        'red' : 'black');
                    $('#total_reject_fns_proses').text(totalRejectFnsProses).css('color', totalRejectFnsProses > 0 ? 'red' : 'black');
                    $('#total_final_output_rfts_packing').text(totalFinalOutputRftsPacking);
                    $('#total_blc_output_rfts_packing').text(totalblcOutputRftsPacking).css('color',
                        totalblcOutputRftsPacking < 0 ? 'red' : 'black');
                    $('#total_reject_qc_finishing').text(totalRejectQcFinishing).css('color', totalRejectQcFinishing > 0 ? 'red' : 'black');
                    $('#total_final_output_rfts_packing_po').text(totalFinalOutputRftsPackingPo);
                    $('#total_blc_output_rfts_packing_po').text(totalblcOutputRftsPackingPo).css('color',
                        totalblcOutputRftsPackingPo < 0 ? 'red' : 'black');
                    $('#total_final_scan').text(totalTotScan);
                    $('#total_blc_scan').text(totalblcTotScan).css('color', totalblcTotScan < 0 ? 'red' :
                        'black');
                    $('#total_final_out').text(totalFGOut);
                    $('#total_blc_out').text(totalblcFGOut).css('color', totalblcFGOut < 0 ? 'red' : 'black');
                    $('#total_final_output_fns_proses_trigger').text(totalFinalOutputFnsProsesTrigger);
                    // Call the update_chart function with new data and totalQtyPo
                    const newData = [{
                            category: 'Cutting',
                            actual: totalFinalCut,
                            expected: totalQtyPo,
                            color: '#FF9130'
                        },
                        {
                            category: 'Loading',
                            actual: totalFinalLoading,
                            expected: totalQtyPo,
                            color: '#87A2FF'
                        },
                        {
                            category: 'Sewing',
                            actual: totalFinalOutputRfts,
                            expected: totalQtyPo,
                            color: '#FFF574'
                        },
                        ...(totalFinalOutputFnsProsesTrigger > 0 ? [{
                            category: 'Finishing Proses',
                            actual: totalFinalOutputFnsProses,
                            expected: totalQtyPo,
                            color: '#FFB4A2'
                        }] : []),
                        {
                            category: 'QC Finishing',
                            actual: totalFinalOutputRftsPacking,
                            expected: totalQtyPo,
                            color: '#96E5D1'
                        },
                        {
                            category: 'Packing',
                            actual: totalFinalOutputRftsPackingPo,
                            expected: totalQtyPo,
                            color: '#7cf7ba'
                        },
                        {
                            category: 'Packing Scan',
                            actual: totalTotScan,
                            expected: totalQtyPo,
                            color: '#77B254'
                        },
                        {
                            category: 'Shipment',
                            actual: totalFGOut,
                            expected: totalQtyPo,
                            color: '#A19AD3'
                        }
                    ];

                    // Call the function with new data and the total quantity for x-axis max
                    update_chart(newData, totalQtyPo);

                },
            });
        }

        function export_excel() {
            if (!$("#reff_filter").val()) {
                // Show a warning message if reff_filter is empty
                alert("Harap Isi Reff Filter"); // You can replace this with a more sophisticated popup if needed
                return; // Exit the function if the condition is not met
            }

            let buyer_filter = $('#buyer_filter').val();
            let reff_filter = $('#reff_filter').val();
            let ws_filter = $('#ws_filter').val();
            let color_filter = $('#color_filter').val();
            let size_filter = $('#size_filter').val();

            // Start the timer
            const startTime = new Date().getTime();

            Swal.fire({
                title: 'Please Wait...',
                html: 'Exporting Data...',
                didOpen: () => {
                    Swal.showLoading();
                },
                allowOutsideClick: false,
            });

            // Fetch all data from the server
            $.ajax({
                type: "POST",
                url: '{{ route('export_excel_monitoring_order') }}',
                data: {
                    buyer_filter: buyer_filter,
                    reff_filter: reff_filter,
                    ws_filter: ws_filter,
                    color_filter: color_filter,
                    size_filter: size_filter
                },
                success: function(data) {
                    // Create a new workbook and a worksheet
                    const workbook = new ExcelJS.Workbook();
                    const worksheet = workbook.addWorksheet("Mutasi Output Production");

                    // Cek apakah ada data Finishing Proses
                    const showFnsProses = data.some(row => Number(row.final_output_fns_proses_trigger) > 0);

                    // Header
                    const headers = [
                        "Buyer", "WS", "Reff", "Color", "Size", "Tgl. Shipment",
                        "Qty PO", "Cutting", "Blc Cutting",
                        "Loading", "Blc Loading",
                        "Sewing", "Blc Sewing", "Reject Sewing"
                    ];

                    if (showFnsProses) {
                        headers.push("Finishing Proses", "Blc Finishing Proses", "Reject Finishing Proses");
                    }

                    headers.push(
                        "QC Finishing", "Blc QC Finishing", "Reject QC Finishing",
                        "Packing", "Blc Packing",
                        "Packing Scan", "Blc Packing Scan",
                        "Shipment", "Blc Shipment"
                    );

                    const headerRow = worksheet.addRow(headers);

                    // Posisi kolom reject (1-based) untuk teks merah
                    const rejectCols = ["Reject Sewing", "Reject Finishing Proses", "Reject QC Finishing"]
                        .map(h => headers.indexOf(h) + 1)
                        .filter(i => i > 0);

                    // Warna header: Buyer s/d Qty PO biru, proses mengikuti warna chart
                    const headerColors = {
                        "Cutting": "FF9130", "Blc Cutting": "FF9130",
                        "Loading": "87A2FF", "Blc Loading": "87A2FF",
                        "Sewing": "FFF574", "Blc Sewing": "FFF574", "Reject Sewing": "FFF574",
                        "Finishing Proses": "FFB4A2", "Blc Finishing Proses": "FFB4A2", "Reject Finishing Proses": "FFB4A2",
                        "QC Finishing": "96E5D1", "Blc QC Finishing": "96E5D1", "Reject QC Finishing": "96E5D1",
                        "Packing": "7CF7BA", "Blc Packing": "7CF7BA",
                        "Packing Scan": "77B254", "Blc Packing Scan": "77B254",
                        "Shipment": "A19AD3", "Blc Shipment": "A19AD3"
                    };

                    // Make header bold
                    headerRow.eachCell({
                        includeEmpty: true
                    }, function(cell) {
                        cell.font = {
                            bold: true
                        };
                        cell.fill = {
                            type: 'pattern',
                            pattern: 'solid',
                            fgColor: {
                                argb: 'FF' + (headerColors[cell.value] || 'CFE2FF')
                            }
                        };
                    });

                    // Define border style
                    const borderStyle = {
                        top: {
                            style: 'thin'
                        },
                        left: {
                            style: 'thin'
                        },
                        bottom: {
                            style: 'thin'
                        },
                        right: {
                            style: 'thin'
                        }
                    };

                    // Function to apply styles based on value
                    function applyCellStyles(cell) {
                        cell.border = borderStyle;

                        if (typeof cell.value === 'number' && cell.value < 0) {
                            cell.font = {
                                color: {
                                    argb: 'FF0000'
                                }
                            };
                        }
                    }

                    // Initialize sums
                    let sumQtyPO = 0;
                    let sumCutting = 0;
                    let sumBlcCutting = 0;
                    let sumLoading = 0;
                    let sumBlcLoading = 0;
                    let sumSewing = 0;
                    let sumBlcSewing = 0;
                    let sumRejectSewing = 0;
                    let sumFnsProses = 0;
                    let sumBlcFnsProses = 0;
                    let sumRejectFnsProses = 0;
                    let sumPackingLine = 0;
                    let sumBlcPackingLine = 0;
                    let sumRejectQcFinishing = 0;
                    let sumPackingPo = 0;
                    let sumBlcPackingPo = 0;
                    let sumPackingScan = 0;
                    let sumBlcPackingScan = 0;
                    let sumShipment = 0;
                    let sumBlcShipment = 0;

                    // Add data rows and calculate sums
                    data.forEach(function(row) {

                        const qtyPO = Number(row.qty_po);
                        const cutting = Number(row.final_cut);
                        const blcCutting = Number(row.blc_cut);
                        const loading = Number(row.final_loading);
                        const blcLoading = Number(row.blc_loading);
                        const sewing = Number(row.final_output_rfts);
                        const blcSewing = Number(row.blc_output_rfts);
                        const rejectSewing = Number(row.qty_reject_sewing);
                        const fnsProses = Number(row.final_output_fns_proses);
                        const blcFnsProses = Number(row.blc_output_fns_proses);
                        const rejectFnsProses = Number(row.qty_reject_fns_proses);
                        const packingLine = Number(row.final_output_finishing);
                        const blcPackingLine = Number(row.blc_output_finishing);
                        const rejectQcFinishing = Number(row.qty_reject_qc_finishing);
                        const packingPo = Number(row.final_output_rfts_packing);
                        const blcPackingPo = Number(row.blc_output_rfts_packing);
                        const packingScan = Number(row.final_qty_scan);
                        const blcPackingScan = Number(row.blc_qty_scan);
                        const shipment = Number(row.final_qty_fg);
                        const blcShipment = Number(row.blc_qty_fg);

                        // Update sums
                        sumQtyPO += qtyPO;
                        sumCutting += cutting;
                        sumBlcCutting += blcCutting;
                        sumLoading += loading;
                        sumBlcLoading += blcLoading;
                        sumSewing += sewing;
                        sumBlcSewing += blcSewing;
                        sumRejectSewing += rejectSewing;
                        sumFnsProses += fnsProses;
                        sumBlcFnsProses += blcFnsProses;
                        sumRejectFnsProses += rejectFnsProses;
                        sumPackingLine += packingLine;
                        sumBlcPackingLine += blcPackingLine;
                        sumRejectQcFinishing += rejectQcFinishing;
                        sumPackingPo += packingPo;
                        sumBlcPackingPo += blcPackingPo;
                        sumPackingScan += packingScan;
                        sumBlcPackingScan += blcPackingScan;
                        sumShipment += shipment;
                        sumBlcShipment += blcShipment;

                        // Data Row
                        const rowData = [
                            row.buyer,
                            row.ws,
                            row.reff_no,
                            row.color,
                            row.size,
                            row.tgl_shipment_fix,
                            qtyPO,
                            cutting,
                            blcCutting,
                            loading,
                            blcLoading,
                            sewing,
                            blcSewing,
                            rejectSewing
                        ];

                        if (showFnsProses) {
                            rowData.push(
                                fnsProses,
                                blcFnsProses,
                                rejectFnsProses
                            );
                        }

                        rowData.push(
                            packingLine,
                            blcPackingLine,
                            rejectQcFinishing,
                            packingPo,
                            blcPackingPo,
                            packingScan,
                            blcPackingScan,
                            shipment,
                            blcShipment
                        );

                        const newRow = worksheet.addRow(rowData);

                        newRow.eachCell({
                            includeEmpty: true
                        }, applyCellStyles);

                        // Kolom reject: teks merah jika > 0
                        rejectCols.forEach(function(col) {
                            if (Number(newRow.getCell(col).value) > 0) newRow.getCell(col).font = {
                                color: {
                                    argb: 'FFFF0000'
                                }
                            };
                        });
                    });

                    // Apply border to header row
                    worksheet.getRow(1).eachCell({
                        includeEmpty: true
                    }, function(cell) {
                        cell.border = borderStyle;
                    });

                    // Auto-adjust column widths
                    worksheet.columns.forEach(column => {
                        let maxLength = 0;

                        column.eachCell({
                            includeEmpty: true
                        }, cell => {
                            if (cell.value) {
                                maxLength = Math.max(maxLength, cell.value.toString().length);
                            }
                        });

                        column.width = maxLength + 2;
                    });

                    // Footer
                    const footerData = [
                        "", "", "", "", "", "",
                        sumQtyPO,
                        sumCutting,
                        sumBlcCutting,
                        sumLoading,
                        sumBlcLoading,
                        sumSewing,
                        sumBlcSewing,
                        sumRejectSewing
                    ];

                    if (showFnsProses) {
                        footerData.push(
                            sumFnsProses,
                            sumBlcFnsProses,
                            sumRejectFnsProses
                        );
                    }

                    footerData.push(
                        sumPackingLine,
                        sumBlcPackingLine,
                        sumRejectQcFinishing,
                        sumPackingPo,
                        sumBlcPackingPo,
                        sumPackingScan,
                        sumBlcPackingScan,
                        sumShipment,
                        sumBlcShipment
                    );

                    const footerRow = worksheet.addRow(footerData);

                    // Make footer bold and apply styles
                    footerRow.eachCell({
                        includeEmpty: true
                    }, function(cell) {
                        cell.font = {
                            bold: true
                        };

                        applyCellStyles(cell);
                    });

                    // Kolom reject di footer: tebal + merah jika > 0
                    rejectCols.forEach(function(col) {
                        if (Number(footerRow.getCell(col).value) > 0) footerRow.getCell(col).font = {
                            bold: true,
                            color: {
                                argb: 'FFFF0000'
                            }
                        };
                    });
                    // Export the workbook
                    workbook.xlsx.writeBuffer().then(function(buffer) {
                        const sanitizedBuyerFilter = buyer_filter.replace(/[^a-zA-Z0-9]/g, '_');
                        const sanitizedReffFilter = reff_filter.replace(/[^a-zA-Z0-9]/g, '_');
                        const sanitizedWsFilter = ws_filter.replace(/[^a-zA-Z0-9]/g, '_');
                        const sanitizedColorFilter = color_filter.replace(/[^a-zA-Z0-9]/g, '_');
                        const sanitizedSizeFilter = size_filter.replace(/[^a-zA-Z0-9]/g, '_');
                        const blob = new Blob([buffer], {
                            type: "application/octet-stream"
                        });
                        const link = document.createElement('a');
                        link.href = window.URL.createObjectURL(blob);
                        link.download =
                            `Monitoring Order ${sanitizedBuyerFilter} ${sanitizedReffFilter} ${sanitizedWsFilter} ${sanitizedColorFilter} ${sanitizedSizeFilter}.xlsx`;
                        link.click();

                        // Calculate the elapsed time
                        const endTime = new Date().getTime();
                        const elapsedTime = Math.round((endTime - startTime) /
                            1000); // Convert to seconds

                        // Close the loading notification
                        Swal.close();

                        // Show success message with elapsed time
                        Swal.fire({
                            title: 'Success!',
                            text: `Data has been successfully exported in ${elapsedTime} seconds.`,
                            icon: 'success',
                            confirmButtonText: 'Okay'
                        });
                    });
                },
                error: function() {
                    Swal.fire({
                        title: 'Error!',
                        text: 'There was an error exporting the data.',
                        icon: 'error',
                        confirmButtonText: 'Okay'
                    });
                }
            });
        }
    </script>
@endsection

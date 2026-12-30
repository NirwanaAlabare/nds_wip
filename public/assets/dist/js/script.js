// CSRF token for ajax
$.ajaxSetup({
    headers: {
        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
    }
});

function parseData(data) {
    try {
        return JSON.parse(data);
    } catch {
        return JSON.parse(decodeURIComponent(data));
    }
}

document.addEventListener('DOMContentLoaded', () => {
    $(document)
    .off('preDraw.dt.tooltipFix draw.dt.tooltipFix click.tooltipFix')
    // 1. Bersihkan tooltip SEBELUM tabel di-render ulang
    .on('preDraw.dt.tooltipFix', function (e) {
        $(e.target).find('[data-bs-toggle="tooltip"]').tooltip('dispose');
        $('.tooltip').remove();
    })
    // 2. Inisialisasi ulang pada baris baru dengan trigger khusus 'hover'
    .on('draw.dt.tooltipFix', function (e) {
        $(e.target).find('[data-bs-toggle="tooltip"]').tooltip({
            container: 'body',
            trigger: 'hover'
        });
    })
    // 3. Langsung hapus tooltip saat tombol diklik (mencegah nyangkut saat buka modal/halaman)
    .on('click.tooltipFix', '[data-bs-toggle="tooltip"]', function () {
        $(this).tooltip('hide');
        $('.tooltip').remove();
    });

    // Bootstrap modal configuration
    $.fn.modal.Constructor.prototype.enforceFocus = function () { };

    // Enable bootstrap tooltip
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    })

    // Datepicker JQuery UI
        $('.jq-datepicker').each(function () {
            const original = $(this);

            if (original.hasClass('skip-datepicker') || original.is('[wire\\:model], [wire\\:model\\.defer], [wire\\:model\\.lazy]')) {
                return;
            }

            const id = original.attr('id');
            const value = original.val();

            // Hide original input
            original.hide();

            // Create visible input
            const visible = $('<input type="text" class="form-control form-control-sm datepicker" autocomplete="off">')
                .attr('id', id + '_display')
                .insertAfter(original);

            // Init datepicker
            visible.datepicker({
                dateFormat: 'dd-mm-yy',
            });

            // Set initial value
            if (value) {
                let parts = value.split('-'); // ["2025", "06", "11"]
                let date = new Date(parts[0], parts[1] - 1, parts[2]);
                visible.datepicker('setDate', date);
            }

            // When hidden input changes (e.g. via JS), update visible input
            original.on('change', function () {
                let parts = original.val().split('-'); // ["2025", "06", "11"]
                let date = new Date(parts[0], parts[1] - 1, parts[2]);
                visible.datepicker('setDate', date);
            });

            // When visible input changes manually, update hidden input
            visible.on('change', function () {
                const date = visible.datepicker('getDate');
                if (date instanceof Date && !isNaN(date)) {
                    const formatted = $.datepicker.formatDate('yy-mm-dd', date);
                    original.val(formatted).trigger('input').trigger('change');
                } else {
                    original.val('').trigger('input').trigger('change');
                }

                visible.blur();
            });
        });

    // Datetimepicker JQuery UI
    $('input[type="datetime"]').each(function () {
        $(this).datetimepicker({
            dateFormat: 'yy-mm-dd',      // day-month-year
            timeFormat: 'HH:mm:ss',      // 24-hour format with seconds
            controlType: 'select',       // nice dropdowns for hours/min/sec
            oneLine: true                // date + time in a single line
        });
    });
});

// Get One Week Before Today Date
function getOneWeekBefore() {
    let oneWeeksBefore = new Date(new Date().setDate(new Date().getDate() - 7));
    let oneWeeksBeforeDate = ("0" + oneWeeksBefore.getDate()).slice(-2);
    let oneWeeksBeforeMonth = ("0" + (oneWeeksBefore.getMonth() + 1)).slice(-2);
    let oneWeeksBeforeYear = oneWeeksBefore.getFullYear();
    let oneWeeksBeforeFull = oneWeeksBeforeYear + '-' + oneWeeksBeforeMonth + '-' + oneWeeksBeforeDate;

    return oneWeeksBeforeFull;
}

// Get Today Date
function getCurrentDate() {
    let current = new Date();
    let currentDate = ("0" + current.getDate()).slice(-2);
    let currentMonth = ("0" + (current.getMonth() + 1)).slice(-2);
    let currentYear = current.getFullYear();
    let currentFull = currentYear + '-' + currentMonth + '-' + currentDate;

    return currentFull;
}

// Array Unique Filter
function unique(value, index, array) {
    return array.indexOf(value) === index;
}
function arrayUnique(array) {
    return array.filter(unique)
}

function disableFormSubmit(formId) {
    // Target the form and its submit button
    const form = document.querySelector(formId);

    // Add an event listener for the 'keypress' event
    form.addEventListener('keypress', function (event) {
        // Check if the pressed key is 'Enter' (key code 13)
        if (event.key === 'Enter') {
            // Prevent the form from submitting
            event.preventDefault();
        }
    });

    // let buttons = form.querySelectorAll("button");
    // buttons.forEach((element) => {
    //     element.disabled = true;
    // })
}

function isImage(i) {
    return i instanceof HTMLImageElement;
}

function isElement(obj) {
    try {
        //Using W3 DOM2 (works for FF, Opera and Chrome)
        return obj instanceof HTMLElement;
    }
    catch (e) {
        //Browsers not supporting W3 DOM2 don't have HTMLElement and
        //an exception is thrown and we end up here. Testing some
        //properties that all elements have (works on IE7)
        return (typeof obj === "object") &&
            (obj.nodeType === 1) && (typeof obj.style === "object") &&
            (typeof obj.ownerDocument === "object");
    }
}

// Capitalize
function capitalizeFirstLetter(string) {
    if (string) {
        return string.charAt(0).toUpperCase() + string.slice(1);
    }

    return "-";
}

// Round
Number.prototype.round = function (places) {
    return +(Math.round(this + "e+" + places) + "e-" + places);
}

// Pad 2 Digits
function pad(n) {
    return n < 10 ? '0' + n : n
}

// Check if value is null
function isNotNull(value) {
    if (typeof value != "number") {
        if (value == "" || value == null) {
            return false
        }
    }

    return true;
}

// Format Decimal Number
function formatDecimalNumber(number) {
    if (number) {
        if (Math.round(number) !== number) {
            return formatNumber(number.toFixed(1));
        }
    }

    return formatNumber(number);
}

// Format Number
function formatNumber(val) {
    // remove sign if negative
    var sign = 1;
    if (val < 0) {
        sign = -1;
        val = -val;
    }

    if (val) {
        // trim the number decimal point if it exists
        let num = val.toString().includes('.') ? val.toString().split('.')[0] : val.toString();
        let len = num.toString().length;
        let result = '';
        let count = 1;

        for (let i = len - 1; i >= 0; i--) {
            result = num.toString()[i] + result;
            if (count % 3 === 0 && count !== 0 && i !== 0) {
                result = '.' + result;
            }
            count++;
        }

        // add number after decimal point
        if (val.toString().includes('.')) {
            result = result + ',' + val.toString().split('.')[1];
        }

        // return result with - sign if negative
        return sign < 0 ? '-' + result : result;
    }

    return 0;
}

// Format date to YYYY-MM-DD
function formatDate(date) {
    var dateObj = new Date(date);

    return [
        dateObj.getFullYear(),
        pad(dateObj.getMonth() + 1),
        pad(dateObj.getDate()),
    ].join('-');
}

function formatDateLocal(date) {
    let months = [{ 'angka': 1, 'nama': 'Januari' }, { 'angka': 2, 'nama': 'Februari' }, { 'angka': 3, 'nama': 'Maret' }, { 'angka': 4, 'nama': 'April' }, { 'angka': 5, 'nama': 'Mei' }, { 'angka': 6, 'nama': 'Juni' }, { 'angka': 7, 'nama': 'Juli' }, { 'angka': 8, 'nama': 'Agustus' }, { 'angka': 9, 'nama': 'September' }, { 'angka': 10, 'nama': 'Oktober' }, { 'angka': 11, 'nama': 'November' }, { 'angka': 12, 'nama': 'Desember' }];

    var dateObj = new Date(date);

    return [
        pad(dateObj.getDate()),
        months[dateObj.getMonth()]['nama'],
        dateObj.getFullYear(),
    ].join(' ');
}

function formatDateTime(date) {
    var dateObj = new Date(date);

    var date = "0" + dateObj.getDate();
    var month = "0" + (dateObj.getMonth() + 1);
    var year = dateObj.getFullYear();

    var dateMonthYear = year + "-" + month.substr(-2) + "-" + date.substr(-2);

    // Hours part from the timestamp
    var hours = "0" + dateObj.getHours();

    // Minutes part from the timestamp
    var minutes = "0" + dateObj.getMinutes();

    // Seconds part from the timestamp
    var seconds = "0" + dateObj.getSeconds();

    // Will display time in 10:30:23 format
    var time = hours.substr(-2) + ':' + minutes.substr(-2) + ':' + seconds.substr(-2);

    return dateMonthYear + " " + time;
}


// Clear modified
var modified = [];
function clearModified() {
    if (modified && modified.length > 0) {
        modified.forEach(element => {
            let strFunction = '';
            element.forEach((ele, idx) => {
                if (idx == 0) {
                    strFunction += 'document.getElementById("' + ele + '")';
                } else {
                    strFunction += ele
                }
            });
            eval(strFunction);
        });
    }
}

// Form Submit
function submitForm(e, evt) {
    if (document.getElementById("loading")) {
        document.getElementById("loading").classList.remove("d-none");
    }

    $("input[type=submit][clicked=true]").attr('disabled', true);

    evt.preventDefault();

    clearModified();
    $.ajax({
        url: e.getAttribute('action'),
        type: e.getAttribute('method'),
        data: new FormData(e),
        processData: false,
        contentType: false,
        success: function (res) {
            if (document.getElementById("loading")) {
                document.getElementById("loading").classList.add("d-none");
            }

            $("input[type=submit][clicked=true]").removeAttr('disabled');

            // Swal with reload
            if (res.status == 200 || res.status == 999) {
                $('.modal').modal('hide');

                Swal.fire({
                    icon: 'success',
                    title: "Berhasil",
                    html: res.message,
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                    timer: (res.status == 200 ? 5000 : 3000),
                    timerProgressBar: true
                }).then(() => {
                    if (isNotNull(res.redirect)) {
                        if (res.redirect != 'reload') {
                            location.href = res.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        location.reload();
                    }
                });

                e.reset();
                if (document.getElementsByClassName('select2')) {
                    $(".select2").val('').trigger('change');
                    $(".select2bs4").val('').trigger('change');
                }

                if (res.callback != '') {
                    eval(res.callback);
                }
            }

            // Izitoast without reload
            else if (res.status == 300) {
                $('.modal').modal('hide');

                iziToast.success({
                    title: 'success',
                    message: res.message,
                    position: 'topCenter'
                });

                e.reset();
                if (document.getElementsByClassName('select2')) {
                    $(".select2").val('').trigger('change');
                    $(".select2bs4").val('').trigger('change');
                }
            }

            // Swal with reload with reset form
            else if (res.status == 900) {
                Swal.fire({
                    icon: 'success',
                    title: "Berhasil",
                    html: res.message,
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke'
                }).then(() => {
                    if (isNotNull(res.redirect)) {
                        if (res.redirect != 'reload') {
                            location.href = res.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        location.reload();
                    }
                });

                e.reset();
                if (document.getElementsByClassName('select2')) {
                    $(".select2").val('').trigger('change');
                    $(".select2bs4").val('').trigger('change');
                }

                if (res.callback != '') {
                    eval(res.callback);
                }
            }

            // Swal with conditional reload without reset form
            else if (res.status == 201) {
                // $('.modal').modal('hide');

                Swal.fire({
                    icon: 'success',
                    title: "Berhasil",
                    html: res.message,
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                    timer: 2000,
                    timerProgressBar: true
                }).then(() => {
                    if (isNotNull(res.redirect)) {
                        if (res.redirect != 'reload') {
                            location.href = res.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        // location.reload();
                    }
                });

                // e.reset();
                // if (document.getElementsByClassName('select2')) {
                //     $(".select2").val('').trigger('change');
                //     $(".select2bs4").val('').trigger('change');
                // }

                if (res.callback != '') {
                    eval(res.callback);
                }
            }

            // Swal with conditional reload without reset form
            else if (res.status == 202) {
                // $('.modal').modal('hide');

                Swal.fire({
                    icon: 'success',
                    title: "Berhasil",
                    html: res.message,
                    title: res.message,
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                    timer: 2000,
                    timerProgressBar: true
                }).then(() => {
                    if (isNotNull(res.redirect)) {
                        if (res.redirect != 'reload') {
                            location.href = res.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        // location.reload();
                    }
                });

                // e.reset();
                // if (document.getElementsByClassName('select2')) {
                //     $(".select2").val('').trigger('change');
                //     $(".select2bs4").val('').trigger('change');
                // }

                if (res.callback != '') {
                    eval(res.callback);
                }
            }

            // Swal with multi condition message with reload
            else if (res.status == 203) {
                // $('.modal').modal('hide');

                let successMessage = "";
                res.additional.success.forEach((item) => {
                    console.log("item", item);
                    successMessage += '<span class="text-success fw-bold">' + (item) + ' Berhasil</span><br>';
                });

                let failMessage = "";
                res.additional.fail.forEach((item) => {
                    failMessage += '<span class="text-danger fw-bold">' + (item) + ' Tidak Valid</span><br>';
                });

                Swal.fire({
                    icon: 'success',
                    title: "Berhasil",
                    html: res.message,
                    title: res.message,
                    html: failMessage + successMessage,
                    showCancelButton: false,
                    showConfirmButton: true,
                    confirmButtonText: 'Oke',
                    timerProgressBar: true
                }).then(() => {
                    if (isNotNull(res.redirect)) {
                        if (res.redirect != 'reload') {
                            location.href = res.redirect;
                        } else {
                            location.reload();
                        }
                    } else {
                        location.reload();
                    }
                });

                // e.reset();
                // if (document.getElementsByClassName('select2')) {
                //     $(".select2").val('').trigger('change');
                //     $(".select2bs4").val('').trigger('change');
                // }

                if (res.callback != '') {
                    eval(res.callback);
                }
            }

            // When Error
            else {
                for (let i = 0; i < res.errors; i++) {
                    document.getElementById(res.errors[i]).classList.add('is-invalid');
                    modified.push([res.errors[i], 'classList', 'remove(', "'is-invalid')"])
                }

                iziToast.error({
                    title: 'Error',
                    title: res.message,
                    position: 'topCenter'
                });

                Swal.fire({
                    icon: 'error',
                    title: "Gagal",
                    html: res.message,
                }).then(() => {

                    console.log(res.reload);
                    if (res.reload) {
                        location.reload();
                    }
                });

            }

            // Table Reload
            if (res.table != '') {
                $('#' + res.table).DataTable().ajax.reload();
            }

            // Invalid Form Handling
            if (res.additional && typeof res.additional === "object" && res.additional !== null) {
                if (Object.keys(res.additional).length > 0) {
                    for (let key in res.additional) {
                        if (document.getElementById(key)) {
                            document.getElementById(key).classList.add('is-invalid');

                            if (res.additional[key].hasOwnProperty('message')) {
                                document.getElementById(key + '_error').classList.remove('d-none');
                                document.getElementById(key + '_error').innerHTML = res.additional[key]['message'];
                            }

                            if (res.additional[key].hasOwnProperty('value')) {
                                document.getElementById(key).value = res.additional[key]['value'];
                            }

                            modified.push(
                                [key, '.classList', '.remove(', "'is-invalid')"],
                                [key + '_error', '.classList', '.add(', "'d-none')"],
                                [key + '_error', '.innerHTML = ', "''"],
                            )
                        }
                    }
                }
            }
        }, error: function (jqXHR) {
            if (document.getElementById("loading")) {
                document.getElementById("loading").classList.add("d-none");
            }

            $("input[type=submit][clicked=true]").removeAttr('disabled');

            let res = jqXHR.responseJSON;
            let message = '';

            for (let key in res.errors) {
                message = res.errors[key];
                document.getElementById(key).classList.add('is-invalid');
                document.getElementById(key + '_error').classList.remove('d-none');
                document.getElementById(key + '_error').innerHTML = res.errors[key];

                modified.push(
                    [key, '.classList', '.remove(', "'is-invalid')"],
                    [key + '_error', '.classList', '.add(', "'d-none')"],
                    [key + '_error', '.innerHTML = ', "''"],
                )
            };

            if (res.message) {
                if (res.message.includes("Duplicate")) {
                    message += "Data sudah ada";
                } else {
                    message += res.message;
                }
            }

            iziToast.error({
                title: 'Error',
                message: (message ? message : "Terjadi Kesalahan."),
                position: 'topCenter'
            });

            Swal.fire({
                icon: 'error',
                title: "Gagal",
                html: message,
            });
        }
    });
}

// Edit data modal
async function editData(e, modal, addons = []) {
    let data = e;

    for (let key in data) {
        if (document.getElementById('edit_' + key)) {
            console.log("img", isImage(document.getElementById('edit_' + key)));
            if (isImage(document.getElementById('edit_' + key))) {
                document.getElementById('edit_' + key).src = data[key];
            }

            if (![...document.getElementById('edit_' + key).classList].some(className => className.includes('form-check'))) {
                document.getElementById('edit_' + key).value = data[key];
                document.getElementById('edit_' + key).setAttribute('value', data[key]);
            } else {
                // checkbox
                $('#edit_' + key).attr("checked", data[key]);
            }

            // select2
            if ([...document.getElementById('edit_' + key).classList].some(className => className.includes('select2'))) {
                $('#edit_' + key).val(data[key]).trigger('change.select2');
            }
        }
    }

    console.log(addons, addons.length, typeof addons);
    if (addons.length > 0) {
        for (let i = 0; i < addons.length; i++) {
            if (typeof addons[i] == "object") {
                for (let addonsKey in addons[i]) {
                    if (addonsKey == "function") {
                        eval(addons[i][addonsKey]);
                    }
                }
            }
        }
    }

    $('#' + modal).modal('show');
}

// Delete data confirmation
function deleteData(e, type = null, additionalMessage = '') {
    console.log(e, e.getAttribute('data'));

    let data = parseData(e.getAttribute('data'));

    if (data.hasOwnProperty('id')) {
        Swal.fire({
            icon: 'error',
            title: type === 'cancel' ? 'Batalkan data?' : 'Hapus data?',
            html: additionalMessage+"<br>"+(e.getAttribute('data-message') ?? ""),
            showCancelButton: true,
            showConfirmButton: true,
            confirmButtonText: type === 'cancel' ? 'Batalkan' : 'Hapus',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#fa4456',
        }).then((result) => {
            if (result.isConfirmed) {
                if (document.getElementById("loading")) {
                    document.getElementById("loading").classList.remove("d-none");
                }

                $.ajax({
                    url: e.getAttribute('data-url'),
                    type: 'POST',
                    data: {
                        _method: 'DELETE'
                    },
                    success: function (res) {
                        if (document.getElementById("loading")) {
                            document.getElementById("loading").classList.add("d-none");
                        }

                        if (res.status == 200) {
                            iziToast.success({
                                title: 'Success',
                                message: res.message,
                                position: 'topCenter'
                            });

                            // $('.modal').modal('hide');
                        } else {
                            iziToast.error({
                                title: 'Error',
                                message: res.message,
                                position: 'topCenter'
                            });
                        }

                        if (res.table) {
                            $('#' + res.table).DataTable().ajax.reload();
                        }

                        if (res.callback != '') {
                            eval(res.callback);
                        }
                    }, error: function (jqXHR) {
                        if (document.getElementById("loading")) {
                            document.getElementById("loading").classList.add("d-none");
                        }

                        let res = jqXHR.responseJSON;
                        let message = '';

                        for (let key in res.errors) {
                            message = res.errors[key];
                        }

                        iziToast.error({
                            title: 'Error',
                            message: 'Terjadi kesalahan. ' + message,
                            position: 'topCenter'
                        });
                    }
                })
            }
        })
    }
}

// Restore data confirmation
function restoreData(e, type = null, additionalMessage = null) {
    console.log(e, e.getAttribute('data'));

    let data = JSON.parse(e.getAttribute('data'));

    if (data.hasOwnProperty('id')) {
        Swal.fire({
            icon: 'info',
            title: type === 'cancel' ? 'Aktifkan data?' : 'Pulihkan data?',
            html: additionalMessage,
            showCancelButton: true,
            showConfirmButton: true,
            confirmButtonText: type === 'cancel' ? 'Aktifkan' : 'Pulihkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#449ffa',
        }).then((result) => {
            if (result.isConfirmed) {
                if (document.getElementById("loading")) {
                    document.getElementById("loading").classList.remove("d-none");
                }

                $.ajax({
                    url: e.getAttribute('data-url'),
                    type: 'POST',
                    data: {
                        _method: 'PUT'
                    },
                    success: function (res) {
                        if (document.getElementById("loading")) {
                            document.getElementById("loading").classList.add("d-none");
                        }

                        if (res.status == 200) {
                            iziToast.success({
                                title: 'Success',
                                message: res.message,
                                position: 'topCenter'
                            });

                            // $('.modal').modal('hide');
                        } else {
                            iziToast.error({
                                title: 'Error',
                                message: res.message,
                                position: 'topCenter'
                            });
                        }

                        if (res.table) {
                            $('#' + res.table).DataTable().ajax.reload();
                        }

                        if (res.callback != '') {
                            eval(res.callback);
                        }
                    }, error: function (jqXHR) {
                        if (document.getElementById("loading")) {
                            document.getElementById("loading").classList.add("d-none");
                        }

                        let res = jqXHR.responseJSON;
                        let message = '';

                        for (let key in res.errors) {
                            message = res.errors[key];
                        }

                        iziToast.error({
                            title: 'Error',
                            message: 'Terjadi kesalahan. ' + message,
                            position: 'topCenter'
                        });
                    }
                })
            }
        })
    }
}

function generateToken(id, route) {
    $.ajax({
        url: route,
        method: 'post',
        data: {
            id: id
        },
        success: function (res) {
            if (res) {
                document.getElementById("unlock_token").value = res;
            }
        }
    });
}

// popup notification
function showNotification(type, message) {
    switch (type) {
        case 'info':
            iziToast.info({
                title: 'Information',
                message: message,
                position: 'topCenter'
            });
            break;
        case 'success':
            iziToast.success({
                title: 'Success',
                message: message,
                position: 'topCenter'
            });
            break;
        case 'warning':
            iziToast.warning({
                title: 'Warning',
                message: message,
                position: 'topCenter'
            });
            break;
        case 'error':
            iziToast.error({
                title: 'Error',
                message: message,
                position: 'topCenter'
            });
            break;
    }
}

//Returns true if it is a Node
function isNode(o) {
    return (
        typeof Node === "object" ? o instanceof Node :
            o && typeof o === "object" && typeof o.nodeType === "number" && typeof o.nodeName === "string"
    );
}

//Returns true if it is a DOM element
function isElement(o) {
    return (
        typeof HTMLElement === "object" ? o instanceof HTMLElement : //DOM2
            o && typeof o === "object" && o !== null && o.nodeType === 1 && typeof o.nodeName === "string"
    );
}

function objectGroupBy(array, keyFn) {
    return array.reduce((acc, item) => {
        const key = keyFn(item);
        (acc[key] ||= []).push(item);
        return acc;
    }, {});
}

function objectValues(obj) {
    var values = [];
    for (var key in obj) {
        if (Object.prototype.hasOwnProperty.call(obj, key)) {
            values.push(obj[key]);
        }
    }
    return values;
}

function handleError(res) {
    if (res && res.errors && Object.keys(res.errors).length > 0) {
        for (let key in res.errors) {
            console.log(res.errors[key], res.errors[key].join('\n'));

            if (document.getElementById(key)) {
                document.getElementById(key).classList.add('is-invalid');

                modified.push(
                    [key, '.classList', '.remove(', "'is-invalid')"]
                );
            }

            if (document.getElementById(key + '_error')) {
                document.getElementById(key + '_error').classList.remove('d-none');
                document.getElementById(key + '_error').innerHTML = res.errors[key];

                modified.push(
                    [key + '_error', '.classList', '.add(', "'d-none')"],
                    [key + '_error', '.innerHTML = ', "''"]
                )
            }

            iziToast.error({
                title: 'Error',
                message: res.errors[key] ? res.errors[key].join('\n') : key + ' tidak valid.',
                position: 'topCenter'
            });
        };
    }
}

function showLoading() {
    let loadingElement = document.getElementById("loading");

    if (loadingElement) {
        loadingElement.classList.remove("d-none");
    }
}

function hideLoading() {
    let loadingElement = document.getElementById("loading");

    if (loadingElement) {
        loadingElement.classList.add("d-none");
    }
}

window.formatTimer = function(elapsedMs) {
    const totalSeconds = Math.floor(elapsedMs / 1000);
    const hours = Math.floor(totalSeconds / 3600);
    const minutes = Math.floor((totalSeconds % 3600) / 60);
    const seconds = totalSeconds % 60;

    let formattedTime = '';
    if (hours > 0) formattedTime += `${hours} hr `;
    if (minutes > 0) formattedTime += `${minutes} min `;
    formattedTime += `${seconds} sec`;

    return formattedTime.trim();
};

function exportExcelGlobal(elm, data) {
    let title = elm.getAttribute('data-title');
    let textBefore = elm.innerText;

    elm.setAttribute('disabled', 'true');
    elm.innerText = "";
    let loading = document.createElement('div');
    loading.classList.add('loading-small');
    elm.appendChild(loading);

    iziToast.info({
        title: 'Exporting...',
        message: 'Data sedang di export. Mohon tunggu...',
        position: 'topCenter'
    });

    let date = new Date();

    let day = date.getDate();
    let month = date.getMonth() + 1;
    let year = date.getFullYear();

    // This arrangement can be altered based on how we want the date's format to appear.
    let currentDate = `${day}-${month}-${year}`;

    let currentRoute = elm.getAttribute('data-url');

    $.ajax({
        url: currentRoute,
        type: 'post',
        data: data,
        xhrFields: {
            responseType: 'blob'
        },
        success: function(res) {
            elm.removeChild(loading);
            elm.removeAttribute('disabled');
            let icon = document.createElement('i');
            icon.classList.add('fa-solid');
            icon.classList.add('fa', 'fa-file-excel');
            elm.appendChild(icon);
            elm.innerHTML += textBefore;

            iziToast.success({
                title: 'Success',
                message: 'Success',
                position: 'topCenter'
            });

            var blob = new Blob([res]);
            var link = document.createElement('a');
            link.href = window.URL.createObjectURL(blob);
        link.download = (title ? title : textBefore)+".xlsx";
            link.click();
        },
        error: function(jqXHR) {
            elm.removeChild(loading);
            elm.removeAttribute('disabled');
            let icon = document.createElement('i');
            icon.classList.add('fa', 'fa-file-excel');
            elm.appendChild(icon);
            elm.innerHTML += textBefore;

            let res = jqXHR.responseJSON;
            let message = '';
            console.log(res.message);
            for (let key in res.errors) {
                message += res.errors[key] + ' ';
                document.getElementById(key).classList.add('is-invalid');
            };
            iziToast.error({
                title: 'Error',
                message: message,
                position: 'topCenter'
            });
        }
    });
}

// Select2 auto focus: setiap dropdown dibuka, langsung fokus ke input search-nya
$(document).on('select2:open', (e) => {
    const select2 = $(e.target).data('select2');

    // Focus trap modal BS5 menarik fokus kembali ke modal jika dropdown select2
    // di-append ke body (tanpa dropdownParent). Nonaktifkan sementara selama dropdown terbuka.
    const modalEl = e.target.closest('.modal');
    const focustrap = modalEl ? bootstrap.Modal.getInstance(modalEl)?._focustrap : null;

    if (focustrap && select2 && !modalEl.contains(select2.$dropdown[0])) {
        focustrap.deactivate();

        $(e.target).one('select2:close', () => {
            if (!modalEl.classList.contains('show')) {
                return;
            }

            // Aktifkan kembali tanpa memindahkan fokus ke modal (biar fokus tetap di select2 / field berikutnya)
            const autofocus = focustrap._config.autofocus;
            focustrap._config.autofocus = false;
            focustrap.activate();
            focustrap._config.autofocus = autofocus;
        });
    }

    // Ditunda karena bug select2 4.0.x + jQuery 3.6: focus langsung sering gagal
    setTimeout(() => {
        const searchField = select2
            ? select2.$dropdown.find('.select2-search__field')[0] || select2.$container.find('.select2-search__field')[0]
            : document.querySelector('.select2-container--open .select2-search__field');

        if (searchField && searchField.getClientRects().length > 0) {
            searchField.focus();
        }
    }, 0);
});

// Modal auto focus: setiap modal dibuka, fokus ke field teratas (jika ada).
// Prioritas: [autofocus] -> input/textarea/select pertama yang terlihat & bisa diisi.
// Opt-out: atribut data-no-autofocus di .modal, atau class .no-autofocus di field.
const MODAL_AUTOFOCUS_SELECTOR = [
    'input:not([type=hidden]):not([type=button]):not([type=submit]):not([type=reset]):not([type=checkbox]):not([type=radio]):not([type=file]):not([type=image]):not([type=color]):not([type=range])',
    'textarea',
    'select',
].join(',');

function isAutofocusableField(el) {
    if (el.disabled || el.readOnly || el.classList.contains('no-autofocus')) {
        return false;
    }

    // jQuery UI datepicker langsung membuka popup saat difokus
    if (el.classList.contains('hasDatepicker')) {
        return false;
    }

    // Select asli disembunyikan select2, cek container-nya
    if (el.classList.contains('select2-hidden-accessible')) {
        const container = $(el).data('select2')?.$container?.[0];

        return !!container && container.getClientRects().length > 0;
    }

    return el.getClientRects().length > 0 && getComputedStyle(el).visibility !== 'hidden';
}

function focusModalField(el) {
    if (el.classList.contains('select2-hidden-accessible')) {
        // Fokus ke select2 (tanpa membuka dropdown); Enter / ketik untuk membuka
        $(el).data('select2')?.$selection?.trigger('focus');

        return;
    }

    el.focus();
}

document.addEventListener('shown.bs.modal', (e) => {
    const modal = e.target;

    if (modal.hasAttribute('data-no-autofocus')) {
        return;
    }

    // Script halaman sudah memfokuskan elemen lain di modal -> jangan ditimpa
    const active = document.activeElement;
    if (active && active !== modal && modal.contains(active)) {
        return;
    }

    const autofocusEl = modal.querySelector('[autofocus]');
    const target = autofocusEl && isAutofocusableField(autofocusEl)
        ? autofocusEl
        : [...modal.querySelectorAll(MODAL_AUTOFOCUS_SELECTOR)].find(isAutofocusableField);

    if (target) {
        focusModalField(target);
    }
});

// Readonly field dilewati saat Tab: diberi tabindex="-1" (masih bisa diklik / di-copy).
// Ikut berubah otomatis saat readonly di-toggle via JS (.prop / .attr) atau elemen baru ditambahkan.
// Opt-out: class .readonly-tabbable di field.
const READONLY_FIELD_SELECTOR = 'input[readonly], textarea[readonly]';

function syncReadonlyTabindex(el) {
    if (!(el instanceof HTMLInputElement || el instanceof HTMLTextAreaElement) || el.classList.contains('readonly-tabbable')) {
        return;
    }

    if (el.readOnly) {
        // Simpan tabindex asli untuk dikembalikan saat readonly dilepas
        if (!el.hasAttribute('data-readonly-tabindex')) {
            const current = el.getAttribute('tabindex');
            el.setAttribute('data-readonly-tabindex', current === null || current === '-1' ? '' : current);
        }

        if (el.getAttribute('tabindex') !== '-1') {
            el.setAttribute('tabindex', '-1');
        }
    } else if (el.hasAttribute('data-readonly-tabindex')) {
        const original = el.getAttribute('data-readonly-tabindex');
        el.removeAttribute('data-readonly-tabindex');

        if (original === '') {
            el.removeAttribute('tabindex');
        } else {
            el.setAttribute('tabindex', original);
        }
    }
}

function initReadonlyTabSkip() {
    document.querySelectorAll(READONLY_FIELD_SELECTOR).forEach(syncReadonlyTabindex);

    new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.type === 'attributes') {
                // 'tabindex' ikut dipantau supaya tetap -1 walau ditimpa (mis. morph Livewire)
                syncReadonlyTabindex(mutation.target);
                continue;
            }

            mutation.addedNodes.forEach((node) => {
                if (node.nodeType !== Node.ELEMENT_NODE) {
                    return;
                }

                if (node.matches(READONLY_FIELD_SELECTOR)) {
                    syncReadonlyTabindex(node);
                }

                node.querySelectorAll(READONLY_FIELD_SELECTOR).forEach(syncReadonlyTabindex);
            });
        }
    }).observe(document.body, {
        subtree: true,
        childList: true,
        attributes: true,
        attributeFilter: ['readonly', 'tabindex'],
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initReadonlyTabSkip);
} else {
    initReadonlyTabSkip();
}

// Pesan error dari server (message / error validasi pertama), fallback jika tidak ada
function ajaxErrorMessage(jqXHR, fallback = 'Terjadi kesalahan.') {
    const res = jqXHR?.responseJSON;

    if (res?.message) {
        return res.message;
    }

    if (res?.errors) {
        const firstError = Object.values(res.errors)[0];

        return Array.isArray(firstError) ? firstError[0] : firstError;
    }

    return fallback;
}

function showAjaxError(jqXHR, fallback = 'Terjadi kesalahan.') {
    console.error(jqXHR);

    document.getElementById("loading").classList.add("d-none");

    Swal.fire({
        icon: 'error',
        title: 'Gagal',
        text: ajaxErrorMessage(jqXHR, fallback),
        showCancelButton: false,
        showConfirmButton: true,
        confirmButtonText: 'Oke',
    });
}

function appendSelectOption(id, data) {
    if (id && data) {
        let selectElement = document.getElementById(id);

        if (selectElement) {
            selectElement.innerHTML = "<option>Pilih</option>";
            data.forEach(d => {
                console.log(d);
                let newOption = document.createElement("option");
                newOption.value = d.val;
                newOption.innerHTML = d.text;

                selectElement.append(newOption);
            });
        }

        console.log(selectElement, id);
    }
}

// DataTables mobile list: di layar < 768px tiap baris tampil sebagai kartu collapsible
// (beberapa kolom pertama sebagai ringkasan, sisanya muncul saat kartu diketuk).
// Tampilan diatur CSS (media query); JS hanya memberi label kolom & penanda ringkasan.
// Opt-out: class .dt-no-mobile-list di <table> (hanya mode kartu), atau .no-mobile-view
// (mode kartu + gaya compact mobile, tabel tampil seperti desktop).
// Jumlah kolom ringkasan: data-mobile-summary="N".
// Tabel dengan extension Responsive dilewati (sudah punya mode collapse sendiri).
const DT_MOBILE_SUMMARY_COLS = 3;
const dtMobileQuery = window.matchMedia('(max-width: 767.98px)');

// Label tiap kolom terlihat, diambil dari semua baris thead (memperhitungkan rowspan/colspan).
// Teks semua baris digabung (grup + sub kolom). Tidak memakai column().header() karena banyak
// halaman menambah baris filter berisi input di bawah header, dan DataTables menunjuk ke baris itu.
function dtHeaderLabels(api) {
    const grid = [];

    $(api.table().header()).children('tr').each((r, tr) => {
        grid[r] = grid[r] || [];
        let c = 0;

        $(tr).children('th, td').each((_, cell) => {
            while (grid[r][c]) {
                c++;
            }

            const colspan = cell.colSpan || 1;
            const rowspan = cell.rowSpan || 1;

            for (let y = 0; y < rowspan; y++) {
                grid[r + y] = grid[r + y] || [];

                for (let x = 0; x < colspan; x++) {
                    grid[r + y][c + x] = cell;
                }
            }

            c += colspan;
        });
    });

    const textOf = (cell) => $(cell).clone()
        .find('input, select, textarea, button, .select2-container').remove().end()
        .text().replace(/\s+/g, ' ').trim();

    const width = Math.max(0, ...grid.map((row) => row.length));
    const labels = [];

    // labels[c]      : label lengkap, header bertingkat digabung ("HEART PATCH · Form")
    // labels.meta[c] : { label, group, groupCell, groupStart } untuk tampilan kartu berkelompok,
    //                  group = teks sel header teratas yang colspan > 1 (mis. nama panel)
    labels.meta = [];

    // Baris filter (teks kosong) & sel rowspan yang sama otomatis terlewati.
    for (let c = 0; c < width; c++) {
        const parts = [];
        const seen = new Set();

        for (let r = 0; r < grid.length; r++) {
            const cell = grid[r][c];

            if (!cell || seen.has(cell)) {
                continue;
            }

            seen.add(cell);

            const text = textOf(cell);

            if (text && !parts.includes(text)) {
                parts.push(text);
            }
        }

        const top = grid[0]?.[c];
        const isGroup = grid.length > 1 && top && (top.colSpan || 1) > 1 && textOf(top) !== '';
        const group = isGroup ? textOf(top) : '';
        const prevTop = c > 0 ? grid[0]?.[c - 1] : null;

        labels.push(parts.join(' · '));
        labels.meta.push({
            label: isGroup ? (parts.filter((p) => p !== group).join(' · ') || group) : parts.join(' · '),
            group,
            groupCell: isGroup ? top : null,
            groupStart: isGroup && prevTop !== top,
        });
    }

    return labels;
}

// Baris filter per kolom (thead berisi input/select) di mode kartu: disembunyikan di balik
// tombol "Filter kolom"; saat dibuka tampil bersusun dengan label kolom. Input asli halaman
// tetap dipakai, jadi handler pencarian masing-masing halaman tetap berjalan.
const DT_FILTER_CONTROL = 'input:not([type=checkbox]):not([type=radio]):not([type=hidden]):not([type=button]):not([type=submit]), select';

function setupDtMobileFilter(api, labels) {
    const container = api.table().container();
    // Baris filter = baris thead berisi input teks/angka/tanggal atau select.
    // Checkbox/radio (mis. "pilih semua" di header utama) tidak dihitung sebagai filter.
    const filterRows = $(api.table().header()).children('tr').filter((_, tr) => $(tr).find(DT_FILTER_CONTROL).length > 0);

    if (!container || filterRows.length === 0) {
        return;
    }

    filterRows.each((_, tr) => {
        tr.classList.add('dt-ml-filter-row');
        let pos = 0;

        $(tr).children('th, td').each((_, cell) => {
            const span = cell.colSpan || 1;

            cell.setAttribute('data-label', labels[pos] ?? '');
            cell.classList.toggle('dt-ml-blank', !cell.querySelector(DT_FILTER_CONTROL));

            pos += span;
        });
    });

    if (container.querySelector(':scope .dt-ml-filter-toggle')) {
        updateDtMobileFilterCount(container);

        return;
    }

    const toggle = $(
        '<button type="button" class="btn btn-sm dt-ml-filter-toggle">' +
            '<i class="fa-solid fa-filter fa-sm"></i> Filter kolom ' +
            '<span class="badge rounded-pill dt-ml-filter-count d-none">0</span>' +
            '<i class="fa-solid fa-chevron-down fa-xs dt-ml-filter-caret"></i>' +
        '</button>'
    );

    const header = $(container).find('div.dataTables_scrollHead, div.dt-scroll-head').first();

    toggle.insertBefore(header.length ? header : $(api.table().node()));

    toggle.on('click', () => {
        container.classList.toggle('dt-ml-filter-open');
    });

    $(container).on('input change', '.dt-ml-filter-row input, .dt-ml-filter-row select', () => {
        updateDtMobileFilterCount(container);
    });

    updateDtMobileFilterCount(container);
}

function updateDtMobileFilterCount(container) {
    const active = $(container).find('.dt-ml-filter-row').find('input, select')
        .filter((_, el) => el.type !== 'checkbox' && el.type !== 'radio' && String($(el).val() ?? '').trim() !== '')
        .length;

    $(container).find('.dt-ml-filter-count').text(active).toggleClass('d-none', active === 0);
}

function applyDtMobileList(api) {
    const table = api.table().node();

    // Tabel di dalam <form> (grid input) tetap tampil sebagai tabel
    if (!table || table.matches('.dt-no-mobile-list, .no-mobile-view') || table.closest('form') || api.init().responsive) {
        return;
    }

    table.classList.add('dt-mobile-list');

    const summary = parseInt(table.dataset.mobileSummary, 10) || DT_MOBILE_SUMMARY_COLS;
    const labels = dtHeaderLabels(api);

    api.rows({ page: 'current' }).nodes().each((tr) => {
        const cells = $(tr).children('td, th');

        // Baris kosong / child row (1 sel colspan) tidak dijadikan kartu
        if (cells.length < 2) {
            return;
        }

        tr.classList.add('dt-ml-row');
        tr.classList.toggle('dt-ml-has-extra', cells.length > summary);

        cells.each((i, cell) => {
            const meta = labels.meta[i] || { label: labels[i] ?? '', group: '' };
            const prevMeta = labels.meta[i - 1];

            // Header bertingkat: label pendek + sub-judul grup di sel pertama tiap grup
            cell.setAttribute('data-label', meta.label);
            cell.classList.toggle('dt-ml-extra', i >= summary);
            cell.classList.toggle('dt-ml-group-start', !!meta.groupStart);
            // Kolom biasa tepat setelah sebuah grup: beri pemisah supaya tidak terbaca ikut grup itu
            cell.classList.toggle('dt-ml-group-break', !meta.group && !!prevMeta?.group);

            if (meta.groupStart) {
                cell.setAttribute('data-group', meta.group);

                // Warna header grup: inline style dulu (chip header di mode kartu dipaksa putih)
                const bg = meta.groupCell.style.backgroundColor || getComputedStyle(meta.groupCell).backgroundColor;
                const isPlain = !bg || ['transparent', 'rgba(0, 0, 0, 0)', 'rgb(255, 255, 255)', 'white', '#fff', '#ffffff'].includes(bg);

                if (isPlain) {
                    cell.style.removeProperty('--dt-ml-group-bg');
                } else {
                    cell.style.setProperty('--dt-ml-group-bg', bg);
                }
            } else {
                cell.removeAttribute('data-group');
            }
        });
    });

    setupDtMobileFilter(api, labels);

    // Footer (total/sum): jadi kartu ringkasan. Sel pertama / colspan jadi judul,
    // sel lain diberi label kolom, sel kosong disembunyikan.
    const tfoot = api.table().footer();

    if (tfoot) {
        tfoot.classList.add('dt-ml-tfoot');

        $(tfoot).children('tr').each((_, tr) => {
            tr.classList.add('dt-ml-foot-row');
            let pos = 0;
            let titleFound = false;

            $(tr).children('th, td').each((_, cell) => {
                const span = cell.colSpan || 1;
                const text = cell.textContent.trim();
                const isBlank = !text && !cell.querySelector('input, select, textarea, button');
                // Judul = sel isi pertama yang colspan atau bukan angka (mis. "Total" di kolom mana pun).
                // Sel tanpa teks (mis. berisi input) tidak pernah jadi judul, supaya tetap berlabel kolom.
                const isTitle = !titleFound && text !== '' && (span > 1 || !/^[-+]?[\d.,\s]+%?$/.test(text));

                if (!isBlank) {
                    titleFound = true;
                }

                cell.classList.toggle('dt-ml-foot-title', isTitle);
                cell.classList.toggle('dt-ml-blank', isBlank);
                cell.setAttribute('data-label', isTitle ? '' : (labels[pos] ?? ''));

                pos += span;
            });
        });
    }
}

$(document).on('draw.dt column-visibility.dt', (e, settings) => {
    if (!settings || !$.fn.dataTable) {
        return;
    }

    applyDtMobileList(new $.fn.dataTable.Api(settings));
});

// Preferensi tampilan tabel di HP: default tabel compact, mode kartu bisa diaktifkan
// lewat switch #dt-mobile-cards-switch di offcanvas user (disimpan di localStorage).
const DT_MOBILE_CARDS_KEY = 'nds.dtMobileCards';

function setDtMobileCards(enabled) {
    document.documentElement.classList.toggle('dt-mobile-cards', enabled);

    try {
        localStorage.setItem(DT_MOBILE_CARDS_KEY, enabled ? '1' : '0');
    } catch (e) {}

    // Lebar kolom/header perlu dihitung ulang saat kembali ke mode tabel
    if ($.fn.dataTable) {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust();
    }
}

(() => {
    let enabled = false;

    try {
        enabled = localStorage.getItem(DT_MOBILE_CARDS_KEY) === '1';
    } catch (e) {}

    document.documentElement.classList.toggle('dt-mobile-cards', enabled);

    $(() => {
        $('#dt-mobile-cards-switch')
            .prop('checked', enabled)
            .on('change', function () {
                setDtMobileCards(this.checked);
            });
    });
})();

$(document).on('click', 'table.dt-mobile-list > tbody > tr.dt-ml-has-extra', function (e) {
    if (!dtMobileQuery.matches || !document.documentElement.classList.contains('dt-mobile-cards')) {
        return;
    }

    // Klik pada elemen interaktif di dalam kartu tidak membuka/menutup kartu
    if ($(e.target).closest('a, button, input, select, textarea, label, .select2-container, .dropdown-menu').length) {
        return;
    }

    this.classList.toggle('dt-ml-open');
});

// ============================================================
// Filter Aktif (global)
// ------------------------------------------------------------
// Otomatis untuk setiap tombol pembuka modal filter:
//   <button data-bs-toggle="modal" data-bs-target="#...filter...">
// - Chip "Label: nilai" untuk setiap field modal yang terisi, tampil di bawah toolbar tombol filter.
// - Badge jumlah filter aktif di tombol filter.
// - x di chip / "Hapus semua" / tombol "Bersihkan" di modal / mengosongkan field
//   -> filter dikosongkan lalu tombol Simpan modal di-klik (reload data sesuai halaman).
//
// Tidak berlaku untuk komponen Livewire (DOM-nya dikelola Livewire) dan untuk tombol/modal
// ber-class "no-active-filters".
// ============================================================
const ACTIVE_FILTER_FIELDS = 'select, textarea, input:not([type=hidden]):not([type=checkbox]):not([type=radio]):not([type=button]):not([type=submit]):not([type=file]):not(.select2-search__field)';
const ACTIVE_FILTER_APPLY_TEXT = /simpan|terapkan|apply|cari|tampilkan/i;
const ACTIVE_FILTER_IGNORE_TEXT = /bersihkan|reset|close|tutup|batal/i;

// Tombol "Simpan" di footer modal filter
function getFilterApplyButton(modal) {
    const buttons = Array.from(modal.querySelectorAll('.modal-footer button, .modal-footer [type=submit]'));

    return buttons.find(button => button.id === 'apply-filter')
        || buttons.find(button => ACTIVE_FILTER_APPLY_TEXT.test(button.textContent) && !ACTIVE_FILTER_IGNORE_TEXT.test(button.textContent))
        || null;
}

// Label field: <label> terdekat di dalam pembungkus field
function getFilterFieldLabel(field) {
    const wrapper = field.closest('.mb-3, .form-group, [class*="col"]') || field.parentElement;
    const label = wrapper ? wrapper.querySelector('label') : null;

    return (label ? label.textContent : (field.getAttribute('placeholder') || field.name || field.id || 'Filter'))
        .replace(/\s+/g, ' ')
        .trim();
}

// Daftar filter yang terisi di sebuah modal: [{ field, label, text }]
function readActiveFilters(modal) {
    const result = [];

    modal.querySelectorAll(ACTIVE_FILTER_FIELDS).forEach(field => {
        let values = [];

        if (field.tagName === 'SELECT') {
            values = Array.from(field.selectedOptions)
                .filter(option => option.value !== '')
                .map(option => option.textContent.trim());
        } else if (String(field.value).trim() !== '') {
            values = [String(field.value).trim()];
        }

        if (values.length > 0) {
            result.push({ field, label: getFilterFieldLabel(field), text: values.join(', ') });
        }
    });

    return result;
}

// Kosongkan satu field tanpa memicu event change bawaan halaman (reload dilakukan sekali lewat Simpan)
function clearFilterField(field) {
    if (field.tagName === 'SELECT') {
        $(field).val(field.multiple ? [] : '').trigger('change.select2');
    } else {
        field.value = '';
    }
}

function renderActiveFilters(modalId) {
    const modal = document.getElementById(modalId);
    const container = document.querySelector('.active-filters[data-filter-modal="' + modalId + '"]');

    if (!modal || !container) {
        return;
    }

    const filters = readActiveFilters(modal);
    container.innerHTML = '';

    filters.forEach(filter => {
        const chip = document.createElement('span');
        chip.className = 'active-filter-chip';
        chip.title = filter.label + ': ' + filter.text;

        const text = document.createElement('span');
        text.className = 'chip-values';
        const label = document.createElement('b');
        label.textContent = filter.label + ':';
        text.append(label, ' ' + filter.text);

        const remove = document.createElement('button');
        remove.type = 'button';
        remove.title = 'Hapus filter ' + filter.label;
        remove.innerHTML = '<i class="fa fa-times"></i>';
        remove.addEventListener('click', () => {
            clearFilterField(filter.field);
            applyFilterModal(modalId);
        });

        chip.append(text, remove);
        container.append(chip);
    });

    if (filters.length > 1) {
        const clearAll = document.createElement('button');
        clearAll.type = 'button';
        clearAll.className = 'btn btn-link btn-sm text-danger active-filter-clear';
        clearAll.textContent = 'Hapus semua';
        clearAll.addEventListener('click', () => clearFilterModal(modalId));
        container.append(clearAll);
    }

    container.classList.toggle('d-none', filters.length === 0);

    // Badge jumlah filter di tombol filter
    document.querySelectorAll('[data-bs-target="#' + modalId + '"] .active-filter-count').forEach(badge => {
        badge.textContent = filters.length;
        badge.classList.toggle('d-none', filters.length === 0);
    });
}

function renderAllActiveFilters() {
    document.querySelectorAll('.active-filters[data-filter-modal]').forEach(container => {
        renderActiveFilters(container.dataset.filterModal);
    });
}

// Perbarui chip lalu jalankan Simpan modal (reload data sesuai fungsi halaman masing-masing)
function applyFilterModal(modalId) {
    const modal = document.getElementById(modalId);

    renderActiveFilters(modalId);

    const applyButton = modal ? getFilterApplyButton(modal) : null;
    if (applyButton) {
        applyButton.click();
    }
}

// Kosongkan semua filter di modal lalu reload
function clearFilterModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) {
        return;
    }

    modal.querySelectorAll(ACTIVE_FILTER_FIELDS).forEach(clearFilterField);
    applyFilterModal(modalId);
}

function initActiveFilters() {
    const selector = '[data-bs-toggle="modal"][data-bs-target*="ilter"]:not(.no-active-filters)';

    document.querySelectorAll(selector).forEach(button => {
        const modalId = (button.getAttribute('data-bs-target') || '').replace('#', '');
        const modal = modalId ? document.getElementById(modalId) : null;

        if (!modal || modal.classList.contains('no-active-filters') || button.closest('[wire\\:id]') || modal.closest('[wire\\:id]')) {
            return;
        }

        // Kontainer chip: baris sendiri tepat di bawah toolbar tombol filter (sekali per modal)
        if (!document.querySelector('.active-filters[data-filter-modal="' + modalId + '"]')) {
            const container = document.createElement('div');
            container.className = 'active-filters d-none';
            container.dataset.filterModal = modalId;
            button.parentElement.after(container);
        }

        // Badge jumlah filter
        if (!button.querySelector('.active-filter-count')) {
            button.classList.add('position-relative');
            const badge = document.createElement('span');
            badge.className = 'active-filter-count badge rounded-pill bg-danger d-none';
            button.append(badge);
        }

        if (modal.dataset.activeFiltersReady) {
            return;
        }
        modal.dataset.activeFiltersReady = '1';

        // Tombol "Bersihkan" di footer kalau modal belum punya
        const footer = modal.querySelector('.modal-footer');
        const hasClearButton = footer && Array.from(footer.querySelectorAll('button')).some(btn => /bersihkan|reset/i.test(btn.textContent));
        if (footer && !hasClearButton) {
            const clearButton = document.createElement('button');
            clearButton.type = 'button';
            clearButton.className = 'btn btn-outline-danger me-auto';
            clearButton.innerHTML = '<i class="fa fa-eraser"></i> Bersihkan';
            clearButton.addEventListener('click', () => clearFilterModal(modalId));
            footer.prepend(clearButton);
        }

        // Chip diperbarui setiap modal ditutup
        $(modal).on('hidden.bs.modal', () => renderActiveFilters(modalId));

        // Field dikosongkan langsung oleh user -> langsung reload
        $(modal).on('select2:clear select2:unselect', 'select', function () {
            const select = this;
            setTimeout(() => {
                const value = $(select).val();
                if (!value || value.length === 0) {
                    applyFilterModal(modalId);
                }
            }, 0);
        });
    });

    renderAllActiveFilters();
}

$(() => {
    initActiveFilters();

    // Opsi filter sering diisi lewat AJAX setelah halaman dimuat
    $(document).ajaxStop(renderAllActiveFilters);
});

window.attachExcelBehavior = function attachExcelBehavior(container, options = {}) {
    if (!container) return null;
    if (container._excelApi) return container._excelApi; // Prevent double binding

    const {
        selector = 'input',
        rowSelector = null,
        cols = 3,
        flow = 'row',
        cssPrefix = '--excel',
        sanitize = (val) => String(val ?? '').trim(),
        onUpdate = () => {},
        onCopy = () => {},  // (count)
        onPaste = () => {}, // (count, ignored)
    } = options;

    let currentCols = Math.max(1, Number(cols) || 1);
    let currentFlow = flow;
    const history = []; // Map(input => value), so undo still hits the right input after rows are reordered
    let historyIndex = -1;

    const selectedIndices = new Set();
    let anchorIdx = null;

    const getInputs = () => Array.from(container.querySelectorAll(selector));
    const getRowEl = (el) => (rowSelector ? el.closest(rowSelector) : null);

    const snapshot = () => {
        const inputs = getInputs();
        const current = history[historyIndex];
        if (current && current.size === inputs.length && inputs.every((el) => current.get(el) === el.value)) {
            return;
        }
        history.splice(historyIndex + 1);
        history.push(new Map(inputs.map((el) => [el, el.value])));
        historyIndex = history.length - 1;
    };

    const restore = (values) => {
        // Without this guard, each restored value would be synced to every selected cell
        isSyncingSelection = true;
        try {
            values.forEach((value, el) => {
                el.value = value;
                el.dispatchEvent(new Event('input', { bubbles: true }));
            });
        } finally {
            isSyncingSelection = false;
        }
        onUpdate();
    };

    const syncLayout = () => {
        const total = getInputs().length;
        const rows = Math.max(1, Math.ceil(total / currentCols));
        container.style.setProperty(`${cssPrefix}-cols`, String(currentCols));
        container.style.setProperty(`${cssPrefix}-rows`, String(rows));
        return rows;
    };

    const getGridSize = (total) => ({
        rows: Math.max(1, Math.ceil(total / currentCols)),
        cols: currentCols,
    });

    const idxToCoords = (idx, rows) =>
        currentFlow === 'column'
            ? { r: idx % rows, c: Math.floor(idx / rows) }
            : { r: Math.floor(idx / currentCols), c: idx % currentCols };

    const coordsToIdx = (r, c, rows, total) => {
        if (r < 0 || c < 0 || r >= rows || c >= currentCols) return -1;
        const idx = currentFlow === 'column' ? c * rows + r : r * currentCols + c;
        return idx < total ? idx : -1;
    };

    const renderSelection = () => {
        getInputs().forEach((el, idx) => {
            const active = selectedIndices.has(idx);
            el.classList.toggle('is-selected', active);
            getRowEl(el)?.classList.toggle('is-selected', active);
        });
    };

    const renderCopied = (indices) => {
        getInputs().forEach((el, idx) => el.classList.toggle('is-copying', indices.includes(idx)));
    };

    const clearSelected = () => {
        snapshot();
        const inputs = getInputs();
        selectedIndices.forEach((i) => {
            if (inputs[i]) {
                inputs[i].value = '';
                inputs[i].dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
        snapshot();
        onUpdate();
    };

    const selectRange = (startIdx, endIdx, { additive = false } = {}) => {
        if (!additive) selectedIndices.clear();
        const min = Math.min(startIdx, endIdx);
        const max = Math.max(startIdx, endIdx);
        for (let i = min; i <= max; i++) selectedIndices.add(i);
        renderSelection();
    };

    let isSyncingSelection = false;

    const getSortedSelectedIndices = () => Array.from(selectedIndices).sort((a, b) => a - b);

    // Shift+Click range selection (and Ctrl/Cmd toggle)
    container.addEventListener('mousedown', (e) => {
        const input = e.target.closest(selector);
        if (!input) return;

        const inputs = getInputs();
        const idx = inputs.indexOf(input);
        if (idx === -1) return;

        const additive = e.ctrlKey || e.metaKey;

        if (e.shiftKey && anchorIdx !== null) {
            e.preventDefault();
            selectRange(anchorIdx, idx, { additive });
            input.focus({ preventScroll: true });
            return;
        }

        anchorIdx = idx;

        if (additive) {
            if (selectedIndices.has(idx)) selectedIndices.delete(idx);
            else selectedIndices.add(idx);
            renderSelection();
            return;
        }

        selectedIndices.clear();
        selectedIndices.add(idx);
        renderSelection();
    }, true);

    // Keep anchor synced when tabbing/focusing programmatically
    container.addEventListener('focusin', (e) => {
        if (!e.target.matches(selector)) return;
        const idx = getInputs().indexOf(e.target);
        if (idx !== -1 && anchorIdx === null) {
            anchorIdx = idx;
        }
        if (selectedIndices.size <= 1) {
            requestAnimationFrame(() => e.target.select());
        }
    });


    // Sanitize on commit and save undo state
    container.addEventListener('change', (e) => {
        if (!e.target.matches(selector)) return;
        e.target.value = sanitize(e.target.value);
        snapshot();
        onUpdate();
    });

    // Arrow keys, Enter, Shift+Enter, Delete range, Undo/Redo
    container.addEventListener('keydown', (e) => {
        const input = e.target.closest(selector);
        if (!input) return;

        // Undo / Redo (Ctrl+Z / Ctrl+Shift+Z)
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
            e.preventDefault();
            if (e.shiftKey) {
                if (historyIndex < history.length - 1) restore(history[++historyIndex]);
            } else if (historyIndex > 0) {
                restore(history[--historyIndex]);
            }
            return;
        }

        // Clear selected range with Delete/Backspace
        if ((e.key === 'Delete' || e.key === 'Backspace') && selectedIndices.size > 1) {
            e.preventDefault();
            clearSelected();
            return;
        }

        // Drop the selection and the copied outline
        if (e.key === 'Escape') {
            selectedIndices.clear();
            renderSelection();
            renderCopied([]);
            return;
        }

        const inputs = getInputs();
        const idx = inputs.indexOf(input);
        if (idx === -1) return;

        const { rows } = getGridSize(inputs.length);
        const { r, c } = idxToCoords(idx, rows);
        let target = null;

        switch (e.key) {
            case 'ArrowUp':
                target = { r: r - 1, c };
                break;
            case 'ArrowDown':
                target = { r: r + 1, c };
                break;
            case 'ArrowLeft':
                if (input.selectionStart === 0 && input.selectionEnd === 0) target = { r, c: c - 1 };
                break;
            case 'ArrowRight':
                if (input.selectionStart === input.value.length && input.selectionEnd === input.value.length) {
                    target = { r, c: c + 1 };
                }
                break;
            case 'Enter':
                e.preventDefault();
                target = { r: e.shiftKey ? r - 1 : r + 1, c };
                break;
        }

        if (target) {
            const nextIdx = coordsToIdx(target.r, target.c, rows, inputs.length);
            if (nextIdx !== -1) {
                e.preventDefault();
                if (e.shiftKey && anchorIdx !== null) {
                    selectRange(anchorIdx, nextIdx);
                } else {
                    anchorIdx = nextIdx;
                    selectedIndices.clear();
                    selectedIndices.add(nextIdx);
                    renderSelection();
                }
                inputs[nextIdx].focus();
            }
        }
    });

    // Single-cell & multi-cell paste from Excel / Google Sheets
    container.addEventListener('paste', (e) => {
        const input = e.target.closest(selector);
        if (!input) return;

        const text = (e.clipboardData || window.clipboardData)?.getData('text');
        if (text == null) return;

        e.preventDefault();
        snapshot();

        const inputs = getInputs();
        const startIdx = inputs.indexOf(input);
        if (startIdx === -1) return;

        const lines = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n').split('\n');
        if (lines.length > 1 && lines[lines.length - 1] === '') lines.pop();

        const selectedTargets = getSortedSelectedIndices();
        const total = lines.reduce((sum, line) => sum + line.split('\t').length, 0);
        let pasted = 0;

        const write = (el, raw) => {
            if (!el) return;
            el.value = sanitize(raw);
            el.dispatchEvent(new Event('input', { bubbles: true }));
            pasted++;
        };
        const finish = () => {
            snapshot();
            onUpdate();
            onPaste(pasted, Math.max(0, total - pasted));
        };

        // Apply only to selected cells when a multi-selection includes the active cell
        if (selectedTargets.length > 1 && selectedTargets.includes(startIdx)) {
            const gridRows = lines.map((line) => line.split('\t'));
            const isSingleValue = gridRows.length === 1 && gridRows[0].length === 1;
            const isSingleColumn = !isSingleValue && gridRows.every((row) => row.length === 1);

            isSyncingSelection = true;
            try {
                if (isSingleValue) {
                    selectedTargets.forEach((targetIdx) => write(inputs[targetIdx], gridRows[0][0]));
                } else if (isSingleColumn) {
                    // 1D vertical paste: map down the selected indices in order,
                    // selected cells beyond the pasted values are left untouched
                    selectedTargets.slice(0, gridRows.length).forEach((targetIdx, i) => write(inputs[targetIdx], gridRows[i][0]));
                } else {
                    // 2D block paste: keep (row, col) alignment, restricted to selected cells
                    const { rows } = getGridSize(inputs.length);
                    const start = idxToCoords(startIdx, rows);
                    gridRows.forEach((rowCells, rOffset) => {
                        rowCells.forEach((cell, cOffset) => {
                            const targetIdx = coordsToIdx(start.r + rOffset, start.c + cOffset, rows, inputs.length);
                            if (selectedIndices.has(targetIdx)) write(inputs[targetIdx], cell);
                        });
                    });
                }
            } finally {
                isSyncingSelection = false;
            }

            finish();
            return;
        }


        // Single-cell paste (no multi-selection)
        if (lines.length === 1 && !lines[0].includes('\t')) {
            isSyncingSelection = true;
            try {
                write(input, lines[0]);
            } finally {
                isSyncingSelection = false;
            }
            finish();
            return;
        }

        // Multi-cell grid paste (no multi-selection)
        const { rows } = getGridSize(inputs.length);
        const start = idxToCoords(startIdx, rows);
        // Column flow: a single pasted column continues at the top of the next grid column
        const isContinuous = currentFlow === 'column' && !text.includes('\t');

        isSyncingSelection = true;
        try {
            lines.forEach((line, rOffset) => {
                const cells = line.split('\t');
                cells.forEach((cell, cOffset) => {
                    const targetIdx = isContinuous
                        ? startIdx + rOffset
                        : coordsToIdx(start.r + rOffset, start.c + cOffset, rows, inputs.length);
                    write(inputs[targetIdx], cell);
                });
            });
        } finally {
            isSyncingSelection = false;
        }

        finish();
    });

    // Copy / cut: a multi-selection goes to the clipboard as one column (Excel format)
    const handleCopy = (e) => {
        const input = e.target.closest?.(selector);
        if (!input) return;

        const inputs = getInputs();
        const idx = inputs.indexOf(input);
        const isMulti = selectedIndices.size > 1 && selectedIndices.has(idx);

        // Single cell: the browser copies the selected text itself
        if (!isMulti && input.selectionStart === input.selectionEnd) return;

        const targets = isMulti ? getSortedSelectedIndices() : [idx];

        if (isMulti) {
            e.preventDefault();
            e.clipboardData.setData('text/plain', targets.map((i) => (inputs[i]?.value ?? '') + '\r\n').join(''));
        }

        if (e.type === 'cut') {
            renderCopied([]);
            if (isMulti) clearSelected();
            return;
        }

        renderCopied(targets);
        onCopy(targets.length);
    };
    container.addEventListener('copy', handleCopy);
    container.addEventListener('cut', handleCopy);

    // is-editing: the user is typing in this row (not a value written by script)
    container.addEventListener('input', (e) => {
        if (!e.isTrusted || !e.target.matches(selector)) return;
        getRowEl(e.target)?.classList.add('is-editing');
        renderCopied([]);
    });
    container.addEventListener('focusout', (e) => {
        if (e.target.matches(selector)) getRowEl(e.target)?.classList.remove('is-editing');
    });

    container.addEventListener('mousedown', (e) => {
        if (!e.shiftKey) return;
        if (getIndexFromEventTarget(e.target) !== -1) {
            e.preventDefault();
        }
    }, true);

    const getIndexFromEventTarget = (target) => {
        const inputs = getInputs();
        const input = target.closest?.(selector);
        if (input && container.contains(input)) {
            return inputs.indexOf(input);
        }

        const row = rowSelector ? target.closest?.(rowSelector) : null;
        if (row && container.contains(row)) {
            const rowInput = row.querySelector(selector);
            if (rowInput) return inputs.indexOf(rowInput);
        }

        return -1;
    };

    // Prevent native text-range selection when Shift+Clicking
    container.addEventListener('mousedown', (e) => {
        if (!e.shiftKey) return;
        if (getIndexFromEventTarget(e.target) !== -1) {
            e.preventDefault();
        }
    }, true);

    // Drag across rows to select a range; near the top/bottom edge the list scrolls along
    let drag = null; // { start, active, x, y, scroller }

    const getScroller = () => {
        for (let el = container.parentElement; el; el = el.parentElement) {
            if (/auto|scroll/.test(getComputedStyle(el).overflowY) && el.scrollHeight > el.clientHeight) return el;
        }
        return null;
    };

    // The row under the pointer, or the closest one (gaps, sticky header, outside the list)
    const getNearestIndex = (x, y) => {
        let nearest = -1;
        let nearestDistance = Infinity;
        getInputs().forEach((el, idx) => {
            const box = (getRowEl(el) ?? el).getBoundingClientRect();
            const distance = Math.hypot(
                Math.max(box.left - x, 0, x - box.right),
                Math.max(box.top - y, 0, y - box.bottom)
            );
            if (distance < nearestDistance) {
                nearest = idx;
                nearestDistance = distance;
            }
        });
        return nearest;
    };

    const updateDrag = () => {
        const view = drag.scroller?.getBoundingClientRect();
        const y = view ? Math.min(Math.max(drag.y, view.top), view.bottom) : drag.y;
        const idx = getNearestIndex(drag.x, y);
        if (idx === -1 || (!drag.active && idx === drag.start)) return;

        if (!drag.active) {
            drag.active = true;
            anchorIdx = drag.start;
            requestAnimationFrame(scrollDrag);
        }
        selectRange(drag.start, idx);

        const anchor = getInputs()[drag.start];
        if (document.activeElement !== anchor) anchor?.focus({ preventScroll: true });
    };

    const scrollDrag = () => {
        if (!drag?.active) return;
        if (drag.scroller) {
            const edge = 32;
            const view = drag.scroller.getBoundingClientRect();
            const before = drag.scroller.scrollTop;
            if (drag.y < view.top + edge) drag.scroller.scrollTop -= 8;
            else if (drag.y > view.bottom - edge) drag.scroller.scrollTop += 8;
            if (drag.scroller.scrollTop !== before) updateDrag();
        }
        requestAnimationFrame(scrollDrag);
    };

    const endDrag = () => {
        // Same as after a click: the whole value of the active cell is selected
        if (drag?.active) getInputs()[drag.start]?.select();
        drag = null;
    };

    container.addEventListener('mousedown', (e) => {
        drag = null;
        if (e.button !== 0 || e.shiftKey || e.ctrlKey || e.metaKey) return;
        const start = getIndexFromEventTarget(e.target);
        if (start !== -1) drag = { start, active: false, x: e.clientX, y: e.clientY, scroller: getScroller() };
    });
    document.addEventListener('mousemove', (e) => {
        if (!drag) return;
        if (!(e.buttons & 1)) return endDrag(); // released outside the window
        drag.x = e.clientX;
        drag.y = e.clientY;
        updateDrag();
    });
    document.addEventListener('mouseup', endDrag);

    // Otherwise dragging from a selected value moves its text instead of selecting rows
    container.addEventListener('dragstart', (e) => e.preventDefault());

    // Select single cell, toggle (Ctrl/Cmd), or range (Shift) on click
    container.addEventListener('click', (e) => {
        const idx = getIndexFromEventTarget(e.target);
        if (idx === -1) return;

        const inputs = getInputs();
        const targetInput = inputs[idx];
        const clickedInput = e.target.closest?.(selector) === targetInput;
        const additive = e.ctrlKey || e.metaKey;

        if (e.shiftKey) {
            if (anchorIdx === null) anchorIdx = idx;
            selectRange(anchorIdx, idx, { additive });

            const focusIdx = inputs[anchorIdx] ? anchorIdx : idx;
            if (document.activeElement !== inputs[focusIdx]) {
                inputs[focusIdx]?.focus({ preventScroll: true });
            }
            return;
        }

        anchorIdx = idx;

        if (additive) {
            if (selectedIndices.has(idx)) selectedIndices.delete(idx);
            else selectedIndices.add(idx);
            renderSelection();
            if (!clickedInput && document.activeElement !== targetInput) {
                targetInput?.focus({ preventScroll: true });
            }
            return;
        }

        // Plain click: clear all selections, including the clicked row
        selectedIndices.clear();
        renderSelection();

        // Auto-focus the row's input if the user clicked padding, label, or unit text
        if (!clickedInput && document.activeElement !== targetInput) {
            targetInput?.focus({ preventScroll: true });
        }
    });

    // Sync typed value across all selected rows when a multi-selection is active
    container.addEventListener('input', (e) => {
        if (isSyncingSelection) return;
        if (!e.target.matches(selector)) return;

        const inputs = getInputs();
        const idx = inputs.indexOf(e.target);
        if (idx === -1 || selectedIndices.size <= 1 || !selectedIndices.has(idx)) return;

        const nextValue = e.target.value;
        isSyncingSelection = true;
        try {
            selectedIndices.forEach((i) => {
                if (i === idx || !inputs[i]) return;
                inputs[i].value = nextValue;
                inputs[i].dispatchEvent(new Event('input', { bubbles: true }));
            });
        } finally {
            isSyncingSelection = false;
        }
        onUpdate();
    });

    // Sanitize on commit and propagate across selected rows
    container.addEventListener('change', (e) => {
        if (isSyncingSelection) return;
        if (!e.target.matches(selector)) return;

        const cleaned = sanitize(e.target.value);
        const inputs = getInputs();
        const idx = inputs.indexOf(e.target);

        isSyncingSelection = true;
        try {
            e.target.value = cleaned;
            if (idx !== -1 && selectedIndices.size > 1 && selectedIndices.has(idx)) {
                selectedIndices.forEach((i) => {
                    if (i === idx || !inputs[i]) return;
                    inputs[i].value = cleaned;
                    inputs[i].dispatchEvent(new Event('input', { bubbles: true }));
                });
            }
        } finally {
            isSyncingSelection = false;
        }

        snapshot();
        onUpdate();
    });

    const api = {
        setCols(nextCols) {
            currentCols = Math.max(1, Number(nextCols) || 1);
            syncLayout();
        },
        setFlow(nextFlow) {
            currentFlow = nextFlow === 'column' ? 'column' : 'row';
        },
        getSelectedIndices() {
            return Array.from(selectedIndices).sort((a, b) => a - b);
        },
        resetSelection() {
            selectedIndices.clear();
            anchorIdx = null;
            renderSelection();
            renderCopied([]);
        },
        resetHistory() {
            history.length = 0;
            historyIndex = -1;
            syncLayout();
            snapshot();
        },
    };

    container._excelApi = api;
    return api;
};

window.attachColumnSwitch = function attachColumnSwitch(options) {
    const {
        container,
        buttonSelector = '[data-cols]',
        excelApi,
        storageKey,
        defaultCols = 1,
        allowedCols = [1, 3],
        flows = { 1: 'row', 3: 'column' },
        onChange,
    } = options;

    const root = typeof container === 'string' ? document.querySelector(container) : container;
    if (!root) return null;

    const applyLayout = (cols, { save = true } = {}) => {
        const normalizedCols = allowedCols.includes(Number(cols)) ? Number(cols) : defaultCols;
        const nextFlow = flows[normalizedCols] ?? (normalizedCols > 1 ? 'column' : 'row');

        if (save && storageKey) {
            try { localStorage.setItem(storageKey, String(normalizedCols)); } catch (_) {}
        }

        root.querySelectorAll(buttonSelector).forEach((button) => {
            const active = Number(button.dataset.cols) === normalizedCols;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', String(active));
        });

        excelApi?.setCols?.(normalizedCols);
        excelApi?.setFlow?.(nextFlow);
        onChange?.(normalizedCols, nextFlow);
    };

    root.addEventListener('click', (e) => {
        const button = e.target.closest(buttonSelector);
        if (button) applyLayout(button.dataset.cols);
    });

    let savedCols = null;
    if (storageKey) {
        try { savedCols = localStorage.getItem(storageKey); } catch (_) {}
    }
    applyLayout(savedCols ?? defaultCols, { save: false });

    return { setCols: applyLayout };
}

function toNumericOrEmpty(raw) {
    const cleaned = String(raw ?? '')
        .trim()
        .replace(/%$/, '')
        .replace(',', '.');

    if (cleaned === '') return '';
    return /^\d*\.?\d+$/.test(cleaned) ? cleaned : '';
}


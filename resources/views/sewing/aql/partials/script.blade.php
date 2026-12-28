<script>
    // Nama user diingat per akun login di browser ini, dipakai bersama halaman Input dan Master
    const aqlUserKey = 'aql-user-{{ Auth::user()->id }}';
    const aqlUserInput = document.getElementById('aql-user');

    try {
        aqlUserInput.value = localStorage.getItem(aqlUserKey) || aqlUserInput.value;
    } catch (e) {}

    aqlUserInput.addEventListener('input', () => {
        aqlUserInput.classList.remove('is-bad');

        try {
            localStorage.setItem(aqlUserKey, aqlUserInput.value.trim());
        } catch (e) {}
    });

    // Semua tindakan mencatat nama user, jadi wajib diisi dulu
    function requireAqlUser() {
        let user = aqlUserInput.value.trim();

        if (!user) {
            aqlUserInput.classList.add('is-bad');
            aqlUserInput.focus();
            showNotification('error', 'Isi nama user dulu');
        }

        return user;
    }

    function applyAqlUser(form) {
        let user = requireAqlUser();

        if (user) {
            form.querySelector('[name=user]').value = user;
            form.querySelector('.aql-info-user').textContent = user;
        }

        return user !== '';
    }

    function confirmAql(title, text, button) {
        return Swal.fire({
            icon: 'warning',
            title: title,
            text: text,
            showCancelButton: true,
            confirmButtonText: button,
            cancelButtonText: 'Batal',
        }).then((result) => result.isConfirmed);
    }

    // Klik isian langsung memilih nilainya. Klik berikutnya di isian yang sama menaruh kursor seperti biasa
    $('.aql-modal').on('focus', 'input[type=text]', function () {
        $(this).off('click.aqlSelect').one('click.aqlSelect', () => this.select());
    });

    const aqlMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function shortDate(date) {
        let [year, month, day] = date.split('-');

        return Number(day) + ' ' + aqlMonths[month - 1] + ' ' + year;
    }

    function shortDateTime(date) {
        let d = new Date(date);

        return shortDate(formatDate(d)) + ', ' + String(d.getHours()).padStart(2, '0') + '.' + String(d.getMinutes()).padStart(2, '0');
    }

    function percent(value) {
        return Number(Number(value).toFixed(2)) + '%';
    }

    // Koma desimal diganti titik, posisi kursor tetap
    function commaToDot(input) {
        if (input.value.includes(',')) {
            let cursor = input.selectionStart;

            input.value = input.value.replace(/,/g, '.');
            input.setSelectionRange(cursor, cursor);
        }
    }

    function rupiah(value) {
        return 'Rp' + formatNumber(value);
    }

    function historyBy(history) {
        return (history.user ?? '-') + (history.created_at ? ', ' + shortDateTime(history.created_at) : '');
    }

    // Nama line hanya ada di riwayat AQL yang memuat banyak line
    function historyItems(histories) {
        return histories.map((history) => `<li><b>${history.line ? history.line + ': ' : ''}${history.keterangan}</b><small>${historyBy(history)}</small></li>`).join('');
    }
</script>

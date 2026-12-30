@extends('layouts.index')

@section('custom-link')
    <style>
        .pdm {
            color: #14213d;
            padding-bottom: 24px;
        }

        .pdm-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 14px;
            padding: 18px 20px;
            border-radius: 12px;
            color: #fff;
            background: linear-gradient(100deg, #0f1f3d 0%, #1a3a94 32%, #1d4ed8 56%, #1577b4 78%, #16a39a 100%);
            box-shadow: 0 6px 18px #1d4ed830;
        }

        .pdm-header h1 {
            margin: 0;
            font-size: 21px;
            font-weight: 800;
        }

        .pdm-header p {
            margin: 0;
            font-size: 12.5px;
            color: #dbe6fb;
        }

        .pdm-header input {
            width: 280px;
            max-width: 100%;
            padding: 7px 14px;
            border: 1px solid #ffffff59;
            border-radius: 8px;
            background: #ffffff26;
            color: #fff;
            font-size: 13.5px;
        }

        .pdm-header input::placeholder {
            color: #dbe6fb;
        }

        /* Satu panel per grup: judul berwarna di kiri, daftar modul di kanan */
        .pdm-grup {
            display: grid;
            grid-template-columns: 210px minmax(0, 1fr);
            margin-bottom: 14px;
            border-radius: 14px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 1px 3px #1e3a6b14, 0 4px 14px #1e3a6b0d;
        }

        .pdm-judul {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 18px 20px;
            overflow: hidden;
            background: var(--warna);
            color: #fff;
        }

        .pdm-judul h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
            line-height: 1.3;
        }

        .pdm-judul span {
            font-size: 12.5px;
        }

        .pdm-judul i {
            position: absolute;
            right: -10px;
            bottom: -12px;
            font-size: 74px;
            opacity: .14;
        }

        .pdm-daftar {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
            align-content: center;
            gap: 6px;
            padding: 12px;
        }

        .pdm-kartu {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 9px 10px;
            border-radius: 10px;
            color: inherit;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.3;
            text-decoration: none;
        }

        .pdm-kartu i {
            display: grid;
            place-items: center;
            flex: 0 0 40px;
            height: 40px;
            border-radius: 10px;
            background: var(--latar);
            color: var(--warna);
            font-size: 16px;
        }

        .pdm-kartu:hover,
        .pdm-kartu:focus-visible {
            background: var(--latar);
            color: var(--warna);
        }

        .pdm-kartu:hover i,
        .pdm-kartu:focus-visible i {
            background: var(--warna);
            color: #fff;
        }

        @media (max-width: 767.98px) {
            .pdm-grup {
                grid-template-columns: minmax(0, 1fr);
            }

            .pdm-judul {
                padding: 12px 16px;
            }
        }

        .pdm [hidden] {
            display: none !important;
        }
    </style>
@endsection

@section('content')
    <div class="pdm">
        <div class="pdm-header">
            <div>
                <h1><i class="fas fa-book-open"></i> Panduan Modul</h1>
                <p>Pilih modul untuk melihat fungsi, asal data, dan cara pakai tiap menunya</p>
            </div>
            <input type="search" id="pdm_cari" placeholder="Cari modul..." autocomplete="off" aria-label="Cari modul">
        </div>

        @foreach ($groups as $group)
            <section class="pdm-grup" style="--warna: {{ $group['warna'] }}; --latar: {{ $group['latar'] }};">
                <div class="pdm-judul">
                    <h2>{{ $group['nama'] }}</h2>
                    <span>{{ count($group['moduls']) }} modul</span>
                    <i class="{{ $group['icon'] }}" aria-hidden="true"></i>
                </div>
                <div class="pdm-daftar">
                    @foreach ($group['moduls'] as $modul)
                        <a href="{{ route($modul['route']) }}" class="pdm-kartu">
                            <i class="{{ $modul['icon'] }}" aria-hidden="true"></i>
                            <span>{{ $modul['nama'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach

        <p id="pdm_kosong" class="text-center text-muted py-4" hidden>Modul tidak ditemukan.</p>
    </div>
@endsection

@section('custom-script')
    <script>
        document.getElementById('pdm_cari').addEventListener('input', function () {
            const teks = this.value.trim().toLowerCase();
            let ada = false;

            document.querySelectorAll('.pdm-grup').forEach((grup) => {
                let isi = false;
                grup.querySelectorAll('.pdm-kartu').forEach((kartu) => {
                    kartu.hidden = !kartu.textContent.toLowerCase().includes(teks);
                    isi = isi || !kartu.hidden;
                });
                grup.hidden = !isi;
                ada = ada || isi;
            });

            document.getElementById('pdm_kosong').hidden = ada;
        });
    </script>
@endsection

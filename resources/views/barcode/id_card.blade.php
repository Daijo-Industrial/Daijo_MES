<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card Operator</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: #f1f5f9;
            color: #0f172a;
        }

        /* Toolbar (Screen Only) */
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 20px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .toolbar-inner {
            max-width: 1280px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .toolbar-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease;
        }

        .btn:hover {
            background: #f8fafc;
        }

        .btn-primary {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        .btn-primary:hover {
            background: #1e293b;
        }

        .btn-blue {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .btn-blue:hover {
            background: #1d4ed8;
        }

        .input, .select {
            padding: 7px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 12px;
            background: #ffffff;
            color: #0f172a;
        }

        .input {
            min-width: 220px;
        }

        .status-text {
            font-size: 12px;
            color: #475569;
            font-weight: 600;
        }

        /* Screen Grid */
        .screen-grid {
            max-width: 1280px;
            margin: 20px auto;
            padding: 0 20px 40px;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 18px;
        }

        .card-wrapper {
            background: #ffffff;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .card-wrapper.selected {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .card-wrapper.hidden {
            display: none !important;
        }

        .card-controls {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding-bottom: 8px;
            border-bottom: 1px solid #f1f5f9;
        }

        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            user-select: none;
        }

        .checkbox-label input {
            width: 16px;
            height: 16px;
            cursor: pointer;
        }

        .btn-mini {
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 600;
            border-radius: 5px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            cursor: pointer;
        }

        .btn-mini:hover {
            background: #0f172a;
            border-color: #0f172a;
            color: #ffffff;
        }

        .empty-state {
            max-width: 600px;
            margin: 40px auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 32px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
            display: none;
        }

        /* Physical ID Card Design (Shared Screen Preview & Print) */
        .page {
            display: flex;
            flex-wrap: wrap;
            align-content: flex-start;
            width: 21cm;
            height: 29.7cm;
            padding: 1cm;
            background: #ffffff;
        }

        .card {
            width: 6cm;
            height: 9cm;
            border: 1px solid #000;
            margin: 0.5cm;
            padding: 0.5cm;
            box-sizing: border-box;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #ffffff;
        }

        .screen-grid .card {
            margin: 0;
        }

        .logo-img {
            width: 1cm;
            height: auto;
            margin: 0 auto 0.2cm;
        }

        .logo {
            font-weight: bold;
            font-size: 0.9rem;
        }

        .photo {
            width: 3cm;
            height: 3cm;
            object-fit: cover;
            border-radius: 4px;
            margin: 0 auto;
        }

        .name {
            font-size: 0.65rem;
            font-weight: bold;
        }

        .role {
            font-size: 0.75rem;
            color: #444;
        }

        .department {
            font-size: 0.7rem;
            color: #222;
        }

        .qr {
            width: 2.5cm;
            height: 2.5cm;
            margin: 0 auto;
        }

        .nik {
            font-size: 0.65rem;
            color: #333;
            margin-top: 0.2rem;
        }

        /* Screen vs Print Switching */
        @media screen {
            #print-view {
                display: none !important;
            }
        }

        @media print {
            body {
                background: #ffffff;
            }
            .no-print,
            #screen-view {
                display: none !important;
            }
            #print-view {
                display: block !important;
            }
            .page {
                page-break-after: always;
            }
            .page:last-child {
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>

    {{-- Screen Toolbar --}}
    <div class="toolbar no-print">
        <div class="toolbar-inner">
            <div class="toolbar-group">
                <a href="{{ route('operator.index') }}" class="btn">
                    &larr; Kembali ke Operator Users
                </a>
                <input type="text"
                       id="search-input"
                       class="input"
                       value="{{ $initialSearch ?? '' }}"
                       placeholder="Cari nama, NIK, atau posisi...">
                <select id="dept-filter" class="select">
                    <option value="">Semua Department</option>
                    <option value="390">Plastic Injection (390)</option>
                    <option value="351">Maintenance (351)</option>
                </select>
                <select id="role-filter" class="select">
                    <option value="">Semua Posisi</option>
                    @foreach (collect($qrCodes)->pluck('role')->filter()->unique()->sort() as $roleOpt)
                        <option value="{{ strtolower($roleOpt) }}">{{ $roleOpt }}</option>
                    @endforeach
                </select>
            </div>

            <div class="toolbar-group">
                <span class="status-text" id="selection-status">
                    Terpilih: 0 | Tampil: {{ count($qrCodes) }}
                </span>
                <button type="button" id="btn-select-visible" class="btn">Pilih Semua Tampil</button>
                <button type="button" id="btn-clear-selection" class="btn">Reset Pilihan</button>
                <button type="button" id="btn-print-main" class="btn btn-blue">
                    Print Semua Tampil ({{ count($qrCodes) }})
                </button>
            </div>
        </div>
    </div>

    {{-- Screen View --}}
    <div id="screen-view" class="no-print">
        <div id="cards-grid" class="screen-grid">
            @foreach ($qrCodes as $user)
                @php
                    $isPreselected = isset($preselectedId) && $preselectedId === (int) $user['id'];
                    $deptName = match((string) ($user['department'] ?? '')) {
                        '390' => 'Plastic Injection',
                        '351' => 'Maintenance Tool & Machine',
                        default => 'Department N/A',
                    };
                @endphp
                <div class="card-wrapper {{ $isPreselected ? 'selected' : '' }}"
                     data-id="{{ $user['id'] }}"
                     data-name="{{ strtolower($user['name']) }}"
                     data-nik="{{ strtolower($user['nik'] ?? '') }}"
                     data-role="{{ strtolower($user['role'] ?? '') }}"
                     data-dept="{{ (string) ($user['department'] ?? '') }}">
                    <div class="card-controls">
                        <label class="checkbox-label">
                            <input type="checkbox"
                                   class="card-checkbox"
                                   value="{{ $user['id'] }}"
                                   {{ $isPreselected ? 'checked' : '' }}>
                            <span>Pilih</span>
                        </label>
                        <button type="button"
                                class="btn-mini"
                                onclick="printSingleCard({{ $user['id'] }})">
                            Print Kartu Ini
                        </button>
                    </div>

                    <div class="card" id="card-tpl-{{ $user['id'] }}">
                        <img src="{{ asset('storage/picture/logo-dj.png') }}" alt="Logo" class="logo-img">
                        <div class="logo">PT Daijo Industrial</div>

                        <img src="{{ $user['photo'] ? asset('storage/' . ltrim($user['photo'], '/')) : asset('images/default.png') }}"
                             class="photo"
                             alt="Foto {{ $user['name'] }}">

                        <div class="name">{{ $user['name'] }}</div>
                        <div class="role">{{ $user['role'] ?? 'N/A' }}</div>
                        <div class="nik">NIK: {{ $user['department'] }}-{{ $user['nik'] }}</div>

                        <img src="{{ $user['qrCode'] }}" class="qr" alt="QR Code {{ $user['name'] }}">

                        <div class="department">{{ $deptName }}</div>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="empty-state" class="empty-state">
            Tidak ada operator yang sesuai dengan filter pencarian.
        </div>
    </div>

    {{-- Dynamic Print Container (6 cards per A4 page) --}}
    <div id="print-view"></div>

    <script>
        (function () {
            const searchInput = document.getElementById('search-input');
            const deptFilter = document.getElementById('dept-filter');
            const roleFilter = document.getElementById('role-filter');
            const statusEl = document.getElementById('selection-status');
            const btnSelectVisible = document.getElementById('btn-select-visible');
            const btnClearSelection = document.getElementById('btn-clear-selection');
            const btnPrintMain = document.getElementById('btn-print-main');
            const emptyState = document.getElementById('empty-state');
            const printView = document.getElementById('print-view');
            const wrappers = Array.from(document.querySelectorAll('.card-wrapper'));

            function getVisibleWrappers() {
                return wrappers.filter(w => !w.classList.contains('hidden'));
            }

            function getSelectedWrappers() {
                return wrappers.filter(w => {
                    const cb = w.querySelector('.card-checkbox');
                    return cb && cb.checked;
                });
            }

            function updateCounters() {
                const visibleCount = getVisibleWrappers().length;
                const selectedCount = getSelectedWrappers().length;

                statusEl.textContent = `Terpilih: ${selectedCount} | Tampil: ${visibleCount}`;
                if (selectedCount > 0) {
                    btnPrintMain.textContent = `Print Terpilih (${selectedCount})`;
                    btnPrintMain.classList.remove('btn-primary');
                    btnPrintMain.classList.add('btn-blue');
                } else {
                    btnPrintMain.textContent = `Print Semua Tampil (${visibleCount})`;
                    btnPrintMain.classList.remove('btn-blue');
                    btnPrintMain.classList.add('btn-primary');
                }

                emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
            }

            function applyFilters() {
                const q = (searchInput.value || '').trim().toLowerCase();
                const dept = deptFilter.value;
                const role = roleFilter.value;

                for (const w of wrappers) {
                    const matchText = !q ||
                        w.dataset.name.includes(q) ||
                        w.dataset.nik.includes(q) ||
                        w.dataset.role.includes(q);
                    const matchDept = !dept || w.dataset.dept === dept;
                    const matchRole = !role || w.dataset.role === role;
                    w.classList.toggle('hidden', !(matchText && matchDept && matchRole));
                }

                updateCounters();
            }

            function buildPrintPages(targetWrappers) {
                printView.innerHTML = '';
                if (!targetWrappers || targetWrappers.length === 0) {
                    return false;
                }

                let pageDiv = null;
                targetWrappers.forEach((wrapper, idx) => {
                    if (idx % 6 === 0) {
                        pageDiv = document.createElement('div');
                        pageDiv.className = 'page';
                        printView.appendChild(pageDiv);
                    }
                    const cardEl = wrapper.querySelector('.card');
                    if (cardEl) {
                        pageDiv.appendChild(cardEl.cloneNode(true));
                    }
                });

                return true;
            }

            window.printSingleCard = function (userId) {
                const target = wrappers.find(w => Number(w.dataset.id) === Number(userId));
                if (!target) return;
                if (buildPrintPages([target])) {
                    window.print();
                }
            };

            function prepareDefaultPrint() {
                const selected = getSelectedWrappers();
                const targets = selected.length > 0 ? selected : getVisibleWrappers();
                return buildPrintPages(targets);
            }

            wrappers.forEach(w => {
                const cb = w.querySelector('.card-checkbox');
                if (!cb) return;
                cb.addEventListener('change', () => {
                    w.classList.toggle('selected', cb.checked);
                    updateCounters();
                });
            });

            btnSelectVisible.addEventListener('click', () => {
                for (const w of getVisibleWrappers()) {
                    const cb = w.querySelector('.card-checkbox');
                    if (cb) {
                        cb.checked = true;
                        w.classList.add('selected');
                    }
                }
                updateCounters();
            });

            btnClearSelection.addEventListener('click', () => {
                for (const w of wrappers) {
                    const cb = w.querySelector('.card-checkbox');
                    if (cb) {
                        cb.checked = false;
                        w.classList.remove('selected');
                    }
                }
                updateCounters();
            });

            btnPrintMain.addEventListener('click', () => {
                if (!prepareDefaultPrint()) {
                    alert('Tidak ada kartu operator untuk dicetak.');
                    return;
                }
                window.print();
            });

            // Ensure Ctrl+P also respects current selection or filtered cards
            window.addEventListener('beforeprint', () => {
                if (printView.children.length === 0) {
                    prepareDefaultPrint();
                }
            });

            window.addEventListener('afterprint', () => {
                printView.innerHTML = '';
            });

            searchInput.addEventListener('input', applyFilters);
            deptFilter.addEventListener('change', applyFilters);
            roleFilter.addEventListener('change', applyFilters);

            // Initial run (handles ?search= or ?operator_id= preselection)
            applyFilters();
            const preselected = wrappers.find(w => w.classList.contains('selected'));
            if (preselected) {
                preselected.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        })();
    </script>
</body>
</html>

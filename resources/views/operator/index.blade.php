<x-dashboard-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Operator Users</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Kelola foto profil operator dan cetak ID Card secara langsung ({{ $users->count() }} operator).
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('operator.id-card') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Print ID Cards</span>
                </a>
                <a href="{{ route('operator.create') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Add Operator</span>
                </a>
                <a href="{{ route('operator-users.upload') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 text-xs font-semibold rounded-lg transition">
                    <span>Import Excel</span>
                </a>
            </div>
        </div>

        {{-- Feedback Alerts --}}
        @if (session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-lg text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Upload Profile Picture Form --}}
        <div id="upload-panel" class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
            <h2 class="text-sm font-semibold text-slate-800 uppercase tracking-wider mb-4">Update Profile Picture</h2>
            <form action="{{ route('operator.updateProfilePicture') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                @csrf
                @method('PUT')

                <div class="md:col-span-5">
                    <label for="upload-user-search" class="block text-xs font-semibold text-slate-600 mb-1">Cari &amp; Pilih Operator</label>
                    <input type="text" id="upload-user-search" placeholder="Ketik nama operator..."
                           class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-xs mb-1.5 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <select id="upload-user-select" name="user_id" required
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="" disabled selected>Pilih operator...</option>
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}" data-name="{{ strtolower($user->name) }}">
                                {{ $user->name }} @if($user->position) ({{ $user->position }}) @endif
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-5">
                    <label for="profile-picture-input" class="block text-xs font-semibold text-slate-600 mb-1">File Foto (JPG/PNG, maks 2MB)</label>
                    <input id="profile-picture-input" type="file" name="profile_picture" accept="image/*" required
                           class="w-full border border-slate-300 rounded-lg px-3 py-1.5 text-sm text-slate-700 bg-slate-50 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>

                <div class="md:col-span-2">
                    <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg text-sm font-semibold transition cursor-pointer">
                        Upload Foto
                    </button>
                </div>
            </form>
        </div>

        {{-- Filter Toolbar --}}
        <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col sm:flex-row gap-3 items-stretch sm:items-end justify-between">
            <div class="flex-1 min-w-[200px]">
                <label for="operator-grid-search" class="block text-xs font-semibold text-slate-600 mb-1">Cari Operator</label>
                <input type="text" id="operator-grid-search" placeholder="Cari nama atau posisi..."
                       class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>

            <div class="w-full sm:w-48">
                <label for="operator-dept-filter" class="block text-xs font-semibold text-slate-600 mb-1">Department</label>
                <select id="operator-dept-filter"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Department</option>
                    <option value="390">Plastic Injection (390)</option>
                    <option value="351">Maintenance (351)</option>
                </select>
            </div>

            <div class="w-full sm:w-44">
                <label for="operator-photo-filter" class="block text-xs font-semibold text-slate-600 mb-1">Status Foto</label>
                <select id="operator-photo-filter"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua</option>
                    <option value="with">Sudah Ada Foto</option>
                    <option value="without">Belum Ada Foto</option>
                </select>
            </div>

            <div class="text-xs font-semibold text-slate-500 pb-2 sm:text-right">
                Menampilkan <span id="visible-operator-count" class="text-slate-900">{{ $users->count() }}</span> dari {{ $users->count() }}
            </div>
        </div>

        {{-- Operator Cards Grid --}}
        <div id="operator-cards-grid" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach ($users as $user)
                @php
                    $hasPhoto = ! empty($user->profile_picture);
                    $deptLabel = match((string) $user->department) {
                        '390' => 'Plastic Injection',
                        '351' => 'Maintenance',
                        default => $user->department ?: 'N/A',
                    };
                @endphp
                <div class="operator-card bg-white border border-slate-200 rounded-xl p-4 shadow-xs flex flex-col justify-between gap-4 hover:border-slate-300 transition"
                     data-name="{{ strtolower($user->name) }}"
                     data-position="{{ strtolower($user->position ?? '') }}"
                     data-dept="{{ (string) ($user->department ?? '') }}"
                     data-photo="{{ $hasPhoto ? 'with' : 'without' }}">
                    <div class="flex items-center gap-3.5">
                        @if ($hasPhoto)
                            <img src="{{ asset('storage/' . ltrim($user->profile_picture, '/')) }}"
                                 class="w-16 h-16 rounded-full object-cover border border-slate-200 shrink-0"
                                 alt="Foto {{ $user->name }}">
                        @else
                            <div class="w-16 h-16 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-400 shrink-0">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                        @endif

                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-slate-900 truncate" title="{{ $user->name }}">{{ $user->name }}</h3>
                            <div class="flex flex-wrap items-center gap-1 mt-1">
                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-100 text-slate-700">
                                    {{ $user->position ?: 'N/A' }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-700">
                                    {{ $deptLabel }}
                                </span>
                            </div>
                            <div class="mt-1.5">
                                @if ($hasPhoto)
                                    <span class="text-[11px] font-semibold text-emerald-700">Foto tersedia</span>
                                @else
                                    <span class="text-[11px] font-semibold text-amber-700">Belum ada foto</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 pt-3 border-t border-slate-100">
                        <button type="button"
                                onclick="selectOperatorForUpload({{ $user->id }})"
                                class="flex-1 px-2 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-xs font-semibold transition cursor-pointer">
                            {{ $hasPhoto ? 'Ganti Foto' : 'Upload Foto' }}
                        </button>
                        <a href="{{ route('operator.id-card', ['operator_id' => $user->id]) }}"
                           class="flex-1 text-center px-2 py-1.5 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold transition">
                            Print ID Card
                        </a>
                        <form action="{{ route('operator.destroy', $user->id) }}"
                              method="POST"
                              onsubmit="return confirm('Nonaktifkan {{ addslashes($user->name) }}? Data historis tetap aman dan masih bisa dipulihkan.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                    title="Nonaktifkan (Soft Delete)"
                                    class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 rounded-lg text-xs font-semibold transition cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>

        <div id="empty-operator-state" class="hidden bg-white border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500">
            Tidak ada operator yang sesuai dengan pencarian/filter.
        </div>

        {{-- Soft Deleted / Resigned Operators Section --}}
        @if (isset($trashedUsers) && $trashedUsers->isNotEmpty())
            <details class="bg-white border border-slate-200 rounded-xl p-5 shadow-xs">
                <summary class="cursor-pointer text-sm font-semibold text-slate-700 flex items-center justify-between select-none">
                    <span>Operator Nonaktif / Resign ({{ $trashedUsers->count() }})</span>
                    <span class="text-xs font-medium text-slate-500">Klik untuk lihat / pulihkan</span>
                </summary>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 pt-4 border-t border-slate-100">
                    @foreach ($trashedUsers as $tUser)
                        <div class="bg-slate-50 border border-slate-200 rounded-lg p-3 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate" title="{{ $tUser->name }}">{{ $tUser->name }}</div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $tUser->position ?: 'N/A' }}
                                    @if ($tUser->deleted_at)
                                        &middot; {{ $tUser->deleted_at->format('d/m/Y') }}
                                    @endif
                                </div>
                            </div>
                            <form action="{{ route('operator.restore', $tUser->id) }}" method="POST" class="shrink-0">
                                @csrf
                                <button type="submit"
                                        class="px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[11px] font-semibold transition cursor-pointer">
                                    Pulihkan
                                </button>
                            </form>
                        </div>
                    @endforeach
                </div>
            </details>
        @endif
    </div>

    <script>
        function selectOperatorForUpload(userId) {
            const select = document.getElementById('upload-user-select');
            if (!select) return;
            for (const opt of select.options) {
                opt.hidden = false;
            }
            select.value = String(userId);
            const panel = document.getElementById('upload-panel');
            if (panel) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            const fileInput = document.getElementById('profile-picture-input');
            if (fileInput) {
                fileInput.focus();
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const uploadSearch = document.getElementById('upload-user-search');
            const uploadSelect = document.getElementById('upload-user-select');
            if (uploadSearch && uploadSelect) {
                uploadSearch.addEventListener('input', () => {
                    const q = uploadSearch.value.trim().toLowerCase();
                    for (const opt of uploadSelect.options) {
                        if (!opt.value) continue;
                        const name = opt.dataset.name || '';
                        opt.hidden = q !== '' && !name.includes(q);
                    }
                });
            }

            const gridSearch = document.getElementById('operator-grid-search');
            const deptFilter = document.getElementById('operator-dept-filter');
            const photoFilter = document.getElementById('operator-photo-filter');
            const cards = Array.from(document.querySelectorAll('.operator-card'));
            const countEl = document.getElementById('visible-operator-count');
            const emptyState = document.getElementById('empty-operator-state');

            function applyFilters() {
                const q = (gridSearch?.value || '').trim().toLowerCase();
                const dept = deptFilter?.value || '';
                const photo = photoFilter?.value || '';
                let visible = 0;

                for (const card of cards) {
                    const matchText = !q || card.dataset.name.includes(q) || card.dataset.position.includes(q);
                    const matchDept = !dept || card.dataset.dept === dept;
                    const matchPhoto = !photo || card.dataset.photo === photo;
                    const show = matchText && matchDept && matchPhoto;
                    card.classList.toggle('hidden', !show);
                    if (show) visible++;
                }

                if (countEl) countEl.textContent = String(visible);
                if (emptyState) emptyState.classList.toggle('hidden', visible > 0);
            }

            gridSearch?.addEventListener('input', applyFilters);
            deptFilter?.addEventListener('change', applyFilters);
            photoFilter?.addEventListener('change', applyFilters);
        });
    </script>
</x-dashboard-layout>

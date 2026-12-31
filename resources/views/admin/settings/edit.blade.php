<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-slate-900">Pengaturan Identitas &amp; Aturan Perpustakaan</h1>
    </x-slot>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="space-y-6 max-w-4xl">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Identitas, Logo &amp; Warna Tema</h2>
                <p class="text-xs text-slate-500">Tampil otomatis di header aplikasi, katalog publik, portal anggota, kartu anggota, dan bukti pinjam PDF.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="library_name" value="Nama Perpustakaan" />
                    <x-text-input id="library_name" name="library_name" type="text" class="mt-1 block w-full" :value="old('library_name', $settings['library_name'])" />
                </div>

                <div>
                    <x-input-label for="library_subtitle" value="Subjudul / Nama Sekolah" />
                    <x-text-input id="library_subtitle" name="library_subtitle" type="text" class="mt-1 block w-full" :value="old('library_subtitle', $settings['library_subtitle'])" placeholder="mis. Perpustakaan SMA Negeri 1" />
                </div>

                <div>
                    <x-input-label for="library_address" value="Alamat Perpustakaan (cetak kartu &amp; bukti)" />
                    <x-text-input id="library_address" name="library_address" type="text" class="mt-1 block w-full" :value="old('library_address', $settings['library_address'])" placeholder="Jl. Pendidikan No. 1" />
                </div>

                <div>
                    <x-input-label for="library_phone" value="Kontak / Telepon" />
                    <x-text-input id="library_phone" name="library_phone" type="text" class="mt-1 block w-full" :value="old('library_phone', $settings['library_phone'])" placeholder="(021) 555-0123" />
                </div>
            </div>

            <div>
                <x-input-label value="Warna Tema Utama" />
                <div class="mt-2 grid grid-cols-2 sm:grid-cols-5 gap-2.5">
                    @foreach ($themes as $key => $theme)
                        <label class="cursor-pointer rounded-lg border p-2.5 flex items-center gap-2 text-xs font-medium transition {{ old('library_theme_color', $settings['library_theme_color']) === $key ? 'border-slate-900 bg-slate-50 ring-1 ring-slate-900' : 'border-slate-200 hover:border-slate-300' }}">
                            <input
                                type="radio"
                                name="library_theme_color"
                                value="{{ $key }}"
                                @checked(old('library_theme_color', $settings['library_theme_color']) === $key)
                                class="sr-only"
                            />
                            <span class="h-5 w-5 rounded-full shrink-0 border border-black/10" style="background-color: {{ $theme['hex'] }};"></span>
                            <span class="text-slate-800 leading-tight">{{ $theme['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center pt-1">
                <div>
                    <x-input-label for="logo" value="Upload Logo Perpustakaan / Sekolah (PNG/JPG/WEBP/SVG, maks. 2MB)" />
                    <input id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.webp,.svg" class="mt-1 block w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200" />
                </div>

                @if ($branding['logo_url'])
                    <div class="flex items-center gap-4">
                        <img src="{{ $branding['logo_url'] }}" alt="Logo aktif" class="h-12 w-12 object-contain rounded-lg border border-slate-200 p-1 bg-white" />
                        <label class="inline-flex items-center gap-2 text-xs text-rose-700">
                            <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300 text-rose-600 focus:ring-rose-500" />
                            <span>Hapus logo saat ini</span>
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Aturan Sirkulasi, Denda &amp; Sanksi</h2>
                <p class="text-xs text-slate-500">Default aktif: Mode A (geser jika jatuh di hari libur) dan aturan perpustakaan sekolah.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="due_date_mode" value="Mode Perhitungan Jatuh Tempo" />
                    <select id="due_date_mode" name="due_date_mode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="geser" @selected(old('due_date_mode', $settings['due_date_mode']) === 'geser')>Mode A — Geser ke hari buka berikutnya</option>
                        <option value="hari_kerja" @selected(old('due_date_mode', $settings['due_date_mode']) === 'hari_kerja')>Mode B — Hitung hari kerja saja</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="renew_base" value="Basis Hitung Perpanjangan" />
                    <select id="renew_base" name="renew_base" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="tanggal_perpanjang" @selected(old('renew_base', $settings['renew_base']) === 'tanggal_perpanjang')>Dari tanggal perpanjangan</option>
                        <option value="jatuh_tempo_lama" @selected(old('renew_base', $settings['renew_base']) === 'jatuh_tempo_lama')>Dari jatuh tempo lama</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="max_unpaid_fine" value="Batas Maks. Denda Belum Lunas (Rp)" />
                    <x-text-input id="max_unpaid_fine" name="max_unpaid_fine" type="number" min="0" class="mt-1 block w-full" :value="old('max_unpaid_fine', $settings['max_unpaid_fine'])" required />
                </div>

                <div>
                    <x-input-label for="reservation_hold_days" value="Batas Ambil Reservasi (Hari Buka)" />
                    <x-text-input id="reservation_hold_days" name="reservation_hold_days" type="number" min="1" max="30" class="mt-1 block w-full" :value="old('reservation_hold_days', $settings['reservation_hold_days'])" required />
                </div>

                <div>
                    <x-input-label for="visit_dedupe_minutes" value="Deduplikasi Kunjungan (Menit)" />
                    <x-text-input id="visit_dedupe_minutes" name="visit_dedupe_minutes" type="number" min="1" max="240" class="mt-1 block w-full" :value="old('visit_dedupe_minutes', $settings['visit_dedupe_minutes'])" required />
                </div>

                <div>
                    <x-input-label for="late_strike_limit" value="Batas Keterlambatan Pemicu Suspend" />
                    <x-text-input id="late_strike_limit" name="late_strike_limit" type="number" min="1" max="20" class="mt-1 block w-full" :value="old('late_strike_limit', $settings['late_strike_limit'])" required />
                </div>

                <div>
                    <x-input-label for="late_strike_window_days" value="Rentang Evaluasi Sanksi (Hari)" />
                    <x-text-input id="late_strike_window_days" name="late_strike_window_days" type="number" min="1" max="365" class="mt-1 block w-full" :value="old('late_strike_window_days', $settings['late_strike_window_days'])" required />
                </div>

                <div>
                    <x-input-label for="suspend_days" value="Durasi Suspend Otomatis (Hari)" />
                    <x-text-input id="suspend_days" name="suspend_days" type="number" min="1" max="365" class="mt-1 block w-full" :value="old('suspend_days', $settings['suspend_days'])" required />
                </div>

                <div>
                    <x-input-label for="notification_channel" value="Kanal Notifikasi Utama" />
                    <select id="notification_channel" name="notification_channel" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="email" @selected(old('notification_channel', $settings['notification_channel']) === 'email')>Email</option>
                        <option value="whatsapp" @selected(old('notification_channel', $settings['notification_channel']) === 'whatsapp')>WhatsApp Gateway</option>
                    </select>
                </div>

                <div>
                    <x-input-label for="due_reminder_days" value="Pengingat Jatuh Tempo (H-berapa hari)" />
                    <x-text-input id="due_reminder_days" name="due_reminder_days" type="number" min="1" max="7" class="mt-1 block w-full" :value="old('due_reminder_days', $settings['due_reminder_days'] ?? 2)" required />
                    <p class="mt-1 text-[11px] text-slate-500">Default: 2 (kirim pengingat H-2 sebelum jatuh tempo).</p>
                </div>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-3">
                <div>
                    <h3 class="text-sm font-semibold text-emerald-900">Integrasi WhatsApp Gateway (Otomatis)</h3>
                    <p class="text-xs text-emerald-800/80">
                        Isi URL &amp; API Token (mis. Fonnte / Wablas) lalu pilih Kanal Notifikasi Utama = <strong>WhatsApp Gateway</strong> untuk pengiriman otomatis setiap pukul 08:00. Tombol <strong>Kirim WA manual (wa.me)</strong> di Dashboard &amp; Daftar Pinjaman tetap bisa dipakai kapan saja tanpa token.
                    </p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="whatsapp_gateway_url" value="URL Endpoint WhatsApp Gateway" />
                        <x-text-input
                            id="whatsapp_gateway_url"
                            name="whatsapp_gateway_url"
                            type="url"
                            class="mt-1 block w-full bg-white text-sm"
                            :value="old('whatsapp_gateway_url', $settings['whatsapp_gateway_url'] ?? 'https://api.fonnte.com/send')"
                            placeholder="https://api.fonnte.com/send"
                        />
                    </div>
                    <div>
                        <x-input-label for="whatsapp_api_token" value="API Token WhatsApp Gateway" />
                        <x-text-input
                            id="whatsapp_api_token"
                            name="whatsapp_api_token"
                            type="password"
                            autocomplete="new-password"
                            class="mt-1 block w-full bg-white text-sm"
                            :value="old('whatsapp_api_token', $settings['whatsapp_api_token'] ?? '')"
                            placeholder="Tempel API Token dari Fonnte / gateway..."
                        />
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-1">
                <input
                    id="recalc_due_on_holiday"
                    name="recalc_due_on_holiday"
                    type="checkbox"
                    value="1"
                    @checked(old('recalc_due_on_holiday', $settings['recalc_due_on_holiday']) === '1' || old('recalc_due_on_holiday') === true)
                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                />
                <label for="recalc_due_on_holiday" class="text-sm text-slate-700">
                    Otomatis hitung ulang jatuh tempo pinjaman aktif saat hari libur baru ditambahkan
                </label>
            </div>

            <div class="pt-2">
                <x-primary-button>Simpan Pengaturan</x-primary-button>
            </div>
        </div>
    </form>
</x-admin-layout>

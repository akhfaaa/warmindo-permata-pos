@extends('layouts.app')

@section('title', 'Akses Menu per Role')
@section('page_title', 'Pengaturan Akses Menu per Role')

@section('content')
<div x-data="roleMenuMatrix()" class="max-w-7xl mx-auto space-y-5">

    <div class="bg-surface border border-border rounded-control p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-lg font-bold text-ink-primary">Matriks Visibilitas Menu per Role</h2>
            <p class="text-xs text-ink-secondary mt-1">
                Halaman ini khusus <strong>Administrator</strong>. Menu yang dicentang akan langsung muncul di sidebar dan dapat diakses oleh semua akun dengan role tersebut.
            </p>
        </div>
        <a href="{{ route('users.index') }}"
           class="h-10 px-4 rounded-control border border-border-strong bg-surface hover:bg-subtle text-ink-primary text-xs font-bold inline-flex items-center self-start sm:self-auto">
            &larr; Kembali ke Manajemen User
        </a>
    </div>

    <form method="POST" action="{{ route('users.role-menus.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="bg-surface border border-border rounded-control overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-border bg-subtle">
                            <th class="py-3.5 px-4 text-[11px] font-bold uppercase text-ink-secondary min-w-[260px]">
                                Menu / Modul Sistem
                            </th>
                            @foreach ($roles as $roleKey => $roleLabel)
                                @php
                                    $isAdminRole = $roleKey === \App\Models\User::ROLE_ADMINISTRATOR;
                                    $hasCrud     = in_array($roleKey, $crudRoles, true);
                                @endphp
                                <th class="py-3.5 px-3 text-center min-w-[140px]">
                                    <div class="font-bold text-ink-primary text-xs">{{ $roleLabel }}</div>
                                    <div class="mt-1">
                                        @if ($hasCrud)
                                            <span class="px-2 py-0.5 rounded-badge text-[10px] font-bold bg-semantic-successBg text-semantic-successText">
                                                CRUD: Aktif
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-badge text-[10px] font-bold bg-semantic-warningBg text-semantic-warningText">
                                                Lihat + Kasir
                                            </span>
                                        @endif
                                    </div>
                                    @if (! $isAdminRole)
                                        <div class="mt-1.5 flex items-center justify-center gap-1.5">
                                            <button type="button" @click="toggleColumn('{{ $roleKey }}', true)"
                                                    class="text-[10px] font-semibold text-brand-primary hover:underline cursor-pointer">
                                                Semua
                                            </button>
                                            <span class="text-ink-muted">|</span>
                                            <button type="button" @click="toggleColumn('{{ $roleKey }}', false)"
                                                    class="text-[10px] font-semibold text-ink-secondary hover:underline cursor-pointer">
                                                Kosong
                                            </button>
                                        </div>
                                    @else
                                        <div class="mt-1.5 text-[10px] font-semibold text-ink-muted">Akses Penuh</div>
                                    @endif
                                </th>
                            @endforeach
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-border">
                        @foreach ($groupedMenus as $groupName => $items)
                            <tr class="bg-canvas/70">
                                <td colspan="{{ count($roles) + 1 }}" class="py-2 px-4 text-[10px] font-bold uppercase tracking-wider text-ink-muted">
                                    {{ $groupName }}
                                </td>
                            </tr>
                            @foreach ($items as $menuKey => $meta)
                                <tr class="hover:bg-subtle/40">
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-ink-primary">{{ $meta['label'] }}</div>
                                        <div class="text-[11px] text-ink-secondary mt-0.5">{{ $meta['description'] }}</div>
                                    </td>
                                    @foreach ($roles as $roleKey => $roleLabel)
                                        @php
                                            $isAdminRole = $roleKey === \App\Models\User::ROLE_ADMINISTRATOR;
                                            $isUsersMenu = $menuKey === 'users';
                                            $checked     = $isAdminRole || (! $isUsersMenu && in_array($menuKey, $roleMenuMap[$roleKey] ?? [], true));
                                            $disabled    = $isAdminRole || $isUsersMenu;
                                        @endphp
                                        <td class="py-3 px-3 text-center">
                                            @if ($disabled)
                                                <input type="checkbox"
                                                       {{ $checked ? 'checked' : '' }}
                                                       disabled
                                                       class="w-4 h-4 rounded border-border-strong text-brand-primary opacity-55 cursor-not-allowed">
                                                @if ($isUsersMenu && ! $isAdminRole)
                                                    <span class="block text-[9px] text-ink-muted mt-0.5">Terkunci</span>
                                                @endif
                                            @else
                                                <input type="checkbox"
                                                       name="menus[{{ $roleKey }}][]"
                                                       value="{{ $menuKey }}"
                                                       data-role="{{ $roleKey }}"
                                                       {{ $checked ? 'checked' : '' }}
                                                       class="w-4 h-4 rounded border-border-strong text-brand-primary focus:ring-brand-primary cursor-pointer">
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-surface border border-border rounded-control p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-ink-secondary">
                Catatan: Tombol <strong>Tambah, Edit, Hapus, Restock, Opname, &amp; Void</strong> di backend tetap hanya diizinkan untuk <strong>Administrator</strong>, <strong>Admin Utama</strong>, dan <strong>Admin</strong>.
            </p>
            <button type="submit"
                    class="h-11 px-6 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer shrink-0">
                Simpan Pengaturan Akses Menu
            </button>
        </div>
    </form>
</div>

<script>
function roleMenuMatrix() {
    return {
        toggleColumn(roleKey, checked) {
            document.querySelectorAll(`input[type="checkbox"][data-role="${roleKey}"]:not(:disabled)`).forEach((el) => {
                el.checked = checked;
            });
        }
    };
}
</script>
@endsection

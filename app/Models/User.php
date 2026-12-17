<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasUuids, Notifiable, SoftDeletes;

    public const ROLE_ADMINISTRATOR = 'ADMINISTRATOR';
    public const ROLE_ADMIN_UTAMA   = 'ADMIN_UTAMA';
    public const ROLE_ADMIN         = 'ADMIN';
    public const ROLE_CREW          = 'CREW';

    public const ROLES = [
        self::ROLE_ADMINISTRATOR => 'Administrator',
        self::ROLE_ADMIN_UTAMA   => 'Admin Utama',
        self::ROLE_ADMIN         => 'Admin',
        self::ROLE_CREW          => 'Crew',
    ];

    public const CRUD_ROLES = [
        self::ROLE_ADMINISTRATOR,
        self::ROLE_ADMIN_UTAMA,
        self::ROLE_ADMIN,
    ];

    public const AVAILABLE_MENUS = [
        'dashboard' => [
            'group'       => 'Operasional Kasir',
            'label'       => 'Dashboard',
            'description' => 'Laporan omzet, HPP, laba kotor, grafik tren & ekspor CSV',
            'route'       => 'dashboard.index',
        ],
        'pos' => [
            'group'       => 'Operasional Kasir',
            'label'       => 'Kasir (POS)',
            'description' => 'Transaksi penjualan utama, pilihan topping & pembayaran',
            'route'       => 'pos.index',
        ],
        'transactions' => [
            'group'       => 'Operasional Kasir',
            'label'       => 'Riwayat Nota',
            'description' => 'Daftar transaksi harian & pembatalan nota (Void)',
            'route'       => 'transactions.index',
        ],
        'customers' => [
            'group'       => 'Operasional Kasir',
            'label'       => 'Data Pelanggan',
            'description' => 'Daftar pelanggan terdaftar & riwayat belanja pelanggan',
            'route'       => 'customers.index',
        ],
        'shifts' => [
            'group'       => 'Operasional Kasir',
            'label'       => 'Tutup Kasir (Shift)',
            'description' => 'Buka shift modal awal & tutup laporan laci uang kasir',
            'route'       => 'shifts.index',
        ],
        'inventory' => [
            'group'       => 'Gudang & Katalog',
            'label'       => 'Stok & Restock',
            'description' => 'Monitoring stok bahan baku, restock belanja & stock opname',
            'route'       => 'inventory.index',
        ],
        'suppliers' => [
            'group'       => 'Gudang & Katalog',
            'label'       => 'Data Supplier',
            'description' => 'Kelola pemasok bahan baku & riwayat perbandingan harga beli',
            'route'       => 'suppliers.index',
        ],
        'catalog' => [
            'group'       => 'Gudang & Katalog',
            'label'       => 'Menu & Resep',
            'description' => 'Kelola daftar menu, harga jual, topping & takaran resep BOM',
            'route'       => 'catalog.index',
        ],
        'expenses' => [
            'group'       => 'Keuangan & Laporan',
            'label'       => 'Pengeluaran Usaha',
            'description' => 'Catat biaya operasional harian di luar belanja bahan baku',
            'route'       => 'expenses.index',
        ],
        'recap' => [
            'group'       => 'Keuangan & Laporan',
            'label'       => 'Rekap Penjualan',
            'description' => 'Rekap harian penjualan, rekap belanja & pendapatan bersih bulanan',
            'route'       => 'recap.index',
        ],
        'reports' => [
            'group'       => 'Keuangan & Laporan',
            'label'       => 'Pusat Laporan',
            'description' => '6 laporan operasional & keuangan lengkap + export CSV/PDF',
            'route'       => 'reports.index',
        ],
        'accounting' => [
            'group'       => 'Keuangan & Laporan',
            'label'       => 'Laporan Akuntansi',
            'description' => 'Neraca, Laba Rugi, Perubahan Ekuitas & Jurnal Umum (SAK EMKM)',
            'route'       => 'accounting.index',
        ],
        'printer' => [
            'group'       => 'Sistem',
            'label'       => 'Printer & Sync',
            'description' => 'Koneksi printer thermal Bluetooth & antrean transaksi offline',
            'route'       => 'settings.printer',
        ],
        'users' => [
            'group'       => 'Sistem',
            'label'       => 'Manajemen User & Akses Menu',
            'description' => 'Kelola akun user, peran (role) & pengaturan menu per role (khusus Administrator)',
            'route'       => 'users.index',
        ],
    ];

    public const DEFAULT_ROLE_MENUS = [
        self::ROLE_ADMINISTRATOR => [
            'dashboard', 'pos', 'transactions', 'customers', 'shifts',
            'inventory', 'suppliers', 'catalog',
            'expenses', 'recap', 'reports', 'accounting',
            'printer', 'users',
        ],
        self::ROLE_ADMIN_UTAMA => [
            'dashboard', 'pos', 'transactions', 'customers', 'shifts',
            'inventory', 'suppliers', 'catalog',
            'expenses', 'recap', 'reports', 'accounting',
            'printer',
        ],
        self::ROLE_ADMIN => [
            'pos', 'transactions', 'customers', 'shifts',
            'inventory', 'suppliers',
            'recap', 'printer',
        ],
        self::ROLE_CREW => [
            'pos', 'transactions', 'shifts', 'printer',
        ],
    ];

    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'allowed_menus',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'      => 'hashed',
            'allowed_menus' => 'array',
            'is_active'     => 'boolean',
        ];
    }

    public function normalizedRole(): string
    {
        return strtoupper(trim((string) $this->role));
    }

    public function isAdministrator(): bool
    {
        return $this->normalizedRole() === self::ROLE_ADMINISTRATOR;
    }

    public function isAdminUtama(): bool
    {
        return $this->normalizedRole() === self::ROLE_ADMIN_UTAMA;
    }

    public function isOwner(): bool
    {
        return in_array($this->normalizedRole(), [self::ROLE_ADMINISTRATOR, self::ROLE_ADMIN_UTAMA], true);
    }

    public function canEditDelete(): bool
    {
        return in_array($this->normalizedRole(), self::CRUD_ROLES, true);
    }

    public function canCrud(): bool
    {
        return $this->canEditDelete();
    }

    public function canManageRoleMenus(): bool
    {
        return $this->isAdministrator();
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->normalizedRole()] ?? $this->role;
    }

    public function effectiveMenus(): array
    {
        return RoleMenuPermission::menusForRole($this->normalizedRole());
    }

    public function hasMenu(string $menuKey): bool
    {
        if ($this->isAdministrator()) {
            return true;
        }

        return in_array($menuKey, $this->effectiveMenus(), true);
    }

    public function defaultRouteName(): string
    {
        $priorityOrder = [
            'pos', 'dashboard', 'transactions', 'customers', 'shifts',
            'inventory', 'suppliers', 'catalog',
            'expenses', 'recap', 'reports', 'accounting',
            'printer', 'users',
        ];

        foreach ($priorityOrder as $key) {
            if ($this->hasMenu($key)) {
                return self::AVAILABLE_MENUS[$key]['route'];
            }
        }

        return 'settings.printer';
    }
}

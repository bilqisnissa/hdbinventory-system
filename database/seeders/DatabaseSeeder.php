<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Division;
use App\Models\Supplier;
use App\Models\Customer;
use App\Models\WhatsappSetting;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Roles
        $superAdmin = Role::create(['name' => 'super-admin']);
        $admin      = Role::create(['name' => 'admin']);
        $guest      = Role::create(['name' => 'guest']);

        // Permissions
        $permissions = [
            'view-dashboard',
            'crud-items', 'crud-suppliers', 'crud-customers',
            'create-stock-in', 'view-stock-in',
            'create-stock-out', 'view-stock-out',
            'approve-stock-out',
            'import-excel', 'export-report',
            'send-whatsapp', 'manage-settings',
        ];
        foreach ($permissions as $perm) {
            Permission::create(['name' => $perm]);
        }

        $superAdmin->givePermissionTo(Permission::all());
        $admin->givePermissionTo([
            'view-dashboard', 'crud-items', 'crud-suppliers', 'crud-customers',
            'create-stock-in', 'view-stock-in',
            'create-stock-out', 'view-stock-out',
            'import-excel', 'export-report', 'send-whatsapp', 'manage-settings',
        ]);
        $guest->givePermissionTo(['view-dashboard', 'view-stock-in', 'view-stock-out']);

        // Divisions
        $sparepart  = Division::create(['name' => 'Sparepart',  'slug' => 'sparepart']);
        $consumable = Division::create(['name' => 'Consumable', 'slug' => 'consumable']);

        // ── Super Admin ──────────────────────────────────────────
        User::create([
            'name'        => 'Super Admin',
            'email'       => 'hdbinventoryreceived@gmail.com',
            'password'    => Hash::make('SuperTunaa'),
            'division_id' => $sparepart->id,
        ])->assignRole('super-admin');

        // ── Admin Sparepart ──────────────────────────────────────
        $sparepartAdmins = [
            ['name' => 'Admin Sparepart 1 : Nabil', 'email' => 'sparepart1@inventory.com'],
        ];
        foreach ($sparepartAdmins as $data) {
            User::create([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make('150206'),
                'division_id' => $sparepart->id,
            ])->assignRole('admin');
        }
        $sparepartAdmins = [
            ['name' => 'Admin Sparepart 2 : Rico', 'email' => 'sparepart2@inventory.com'],
        ];
        foreach ($sparepartAdmins as $data) {
            User::create([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make('fabian01'),
                'division_id' => $sparepart->id,
            ])->assignRole('admin');
        }
        $sparepartAdmins = [
            ['name' => 'Admin Sparepart 3 : Afdan', 'email' => 'sparepart3@inventory.com'],
        ];
        foreach ($sparepartAdmins as $data) {
            User::create([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make('afdan0807'),
                'division_id' => $sparepart->id,
            ])->assignRole('admin');
        }

        // ── Admin Consumable ─────────────────────────────────────
        $consumableAdmins = [
            ['name' => 'Admin Consumable 1 : Febri', 'email' => 'consumable1@inventory.com'],
        ];
        foreach ($consumableAdmins as $data) {
            User::create([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make('hdb12345'),
                'division_id' => $consumable->id,
            ])->assignRole('admin');
        }
        $consumableAdmins = [
            ['name' => 'Admin Consumable 2 : Ilham', 'email' => 'consumable2@inventory.com'],
        ];
        foreach ($consumableAdmins as $data) {
            User::create([
                'name'        => $data['name'],
                'email'       => $data['email'],
                'password'    => Hash::make('ilhamaja'),
                'division_id' => $consumable->id,
            ])->assignRole('admin');
        }

        // Supplier & Customer
        Supplier::create(['code' => 'SUP001', 'name' => 'PT Supplier Utama']);
        Customer::create(['code' => 'CUST001', 'name' => 'Departemen Produksi', 'department' => 'Produksi']);

        // WhatsApp Settings
        $settings = [
            'wa_enabled'          => '1',
            'wa_number'           => '628998708257',
            'wa_schedule_time'    => '17:00',
            'wa_schedule_enabled' => '1',
        ];
        foreach ($settings as $key => $value) {
            WhatsappSetting::create(['key' => $key, 'value' => $value]);
        }
    }
}
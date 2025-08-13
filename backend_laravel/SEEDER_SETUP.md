# Seeder Setup untuk Authorization System

## Overview

Sistem ini telah diupdate untuk menambahkan authorization berdasarkan position dan role action. Hanya user dengan position "Area Manager" dan role action "approve_proposal" yang bisa melakukan approve dan reject material request.

## File yang Diupdate

### 1. MaterialRequestController

-   Method `approveAreaManager()` - sekarang memvalidasi position dan role action
-   Method `reject()` - sekarang memvalidasi position dan role action

### 2. Seeder Files

-   `PositionSeeder.php` - menambahkan position "Area Manager"
-   `RoleActionSeeder.php` - membuat role actions termasuk "approve_proposal"
-   `RoleRoleActionSeeder.php` - menghubungkan roles dengan role actions
-   `PositionRoleSeeder.php` - menghubungkan positions dengan roles
-   `DatabaseSeeder.php` - menjalankan semua seeder dalam urutan yang benar

## Cara Menjalankan Seeder

### 1. Reset Database (Optional)

```bash
php artisan migrate:fresh
```

### 2. Jalankan Seeder

```bash
php artisan db:seed
```

Atau jalankan seeder tertentu:

```bash
php artisan db:seed --class=PositionSeeder
php artisan db:seed --class=RoleActionSeeder
php artisan db:seed --class=RoleRoleActionSeeder
php artisan db:seed --class=PositionRoleSeeder
```

## Struktur Authorization

### Position

-   **Area Manager** - bisa approve/reject proposals
-   **User Outlet** - bisa create/view proposals
-   **IT Head Office** - Super Admin dengan semua permissions

### Role Actions

-   `approve_proposal` - untuk approve/reject material requests
-   `create_proposal` - untuk membuat material requests
-   `edit_proposal` - untuk edit material requests
-   `delete_proposal` - untuk delete material requests
-   `view_proposal` - untuk view material requests

### Role Permissions

-   **Super Admin** - semua permissions
-   **Administrator** - approve_proposal permission
-   **User Outlet** - create_proposal dan view_proposal permissions

## Testing Authorization

### 1. Test dengan User Area Manager

```bash
# Login sebagai Area Manager
# Coba approve material request
POST /api/material-requests/{id}/approve-area-manager

# Coba reject material request
POST /api/material-requests/{id}/reject
```

### 2. Test dengan User Non-Area Manager

```bash
# Login sebagai User Outlet
# Coba approve material request - seharusnya unauthorized
POST /api/material-requests/{id}/approve-area-manager
# Response: 401 - Only Area Manager can approve material requests
```

### 3. Test dengan Area Manager tanpa Role Action

```bash
# Login sebagai Area Manager tanpa role action approve_proposal
# Coba approve material request - seharusnya forbidden
POST /api/material-requests/{id}/approve-area-manager
# Response: 403 - You do not have permission to approve proposals
```

## Troubleshooting

### 1. Seeder Error

Jika ada error saat menjalankan seeder, pastikan:

-   Database sudah di-migrate
-   Urutan seeder sudah benar (Role -> Position -> RoleAction -> RoleRoleAction -> PositionRole)

### 2. Authorization Tidak Bekerja

Jika authorization tidak bekerja, cek:

-   User memiliki position yang benar
-   Position terhubung dengan role yang tepat
-   Role memiliki role action yang diperlukan
-   Method `canAction()` di User model berfungsi dengan baik

### 3. Database Constraint Error

Jika ada constraint error, pastikan:

-   Foreign key relationships sudah benar
-   Data yang direferensikan sudah ada sebelum membuat relasi

# Belakang Haus - Inventory Management System

A comprehensive inventory management system built with Laravel framework for managing materials, purchases, transfers, and waste management.

## About This Project

Belakang Haus is a robust inventory management application designed to handle complex warehouse operations including:

-   *Material Management*: Raw materials, items, and unit of measure tracking
-   *Purchase Management*: Purchase orders, direct purchases, and GRPO (Goods Receipt Purchase Order)
-   *Transfer Operations*: Transfer in/out with detailed tracking
-   *Waste Management*: Waste tracking and reason management
-   *Stock Operations*: Stock opname (inventory counting) and location management
-   *User Management*: Role-based access control with position management
-   *Notification System*: Real-time notifications for approvals and rejections

## Features

-   *Multi-location Support*: Manage multiple store locations and areas
-   *Role-based Access Control*: Comprehensive user permission system
-   *File Attachments*: Support for document attachments across transactions
-   *Real-time Notifications*: Instant notifications for workflow approvals
-   *Comprehensive Reporting*: Material request summaries and calculations
-   *Audit Trail*: Complete transaction history and tracking

## Technology Stack

-   *Backend*: Laravel 12.x (PHP 8.2+)
-   *Database*: SQL server
-   *Frontend*: Flutter
-   *Authentication*: Laravel Sanctum
-   *File Storage*: Laravel Filesystem with public/private storage

## Database Setup

### Notifications Table Modification

To ensure proper notification functionality, execute the following SQL query:

sql
use your_database_name;

DROP INDEX notifications_notifiable_type_notifiable_id_index ON notifications;

ALTER TABLE notifications
ALTER COLUMN notifiable_id nvarchar(50) NOT NULL;

CREATE INDEX notifications_notifiable_type_notifiable_id_index
ON notifications (notifiable_type, notifiable_id);


This modification:

-   Removes the existing composite index
-   Changes the notifiable_id column to nvarchar(50) for better compatibility
-   Recreates the composite index for optimal query performance

## Installation

1. *Clone the repository*

    bash
    git clone [repository-url]
    cd belakang_haus
    

2. *Install dependencies*

    bash
    composer install
    npm install
    

3. *Environment setup*

    bash
    cp .env.example .env
    php artisan key:generate
    

4. *Database configuration*

    - Update .env file with your database credentials
    - Run the notifications table modification query above
    - Execute migrations: php artisan migrate
    - Seed the database: php artisan db:seed

5. *Storage setup*

    bash
    php artisan storage:link
    

6. *Start the application*
    bash
    php artisan serve
    npm run dev
    

## Key Models

-   *User*: User management with position and role associations
-   *Item*: Product catalog with UoM and category management
-   *MaterialRequest*: Material requisition workflow
-   *PurchaseOrder*: Purchase order management
-   *TransferIn/TransferOut*: Inventory transfer operations
-   *StockOpname*: Inventory counting and reconciliation
-   *Waste*: Waste tracking and reporting

## API Endpoints

The system provides RESTful API endpoints for:

-   User authentication and management
-   Material request operations
-   Purchase order management
-   Transfer operations
-   Stock operations
-   Waste management
-   File uploads and attachments

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## License

This project is proprietary software. All rights reserved.

## Support

For technical support or questions, please contact the development team.
#!/bin/bash

# Build and start containers
echo "Building and starting containers..."
docker compose up -d --build

# Wait for containers to be ready
echo "Waiting for containers to be ready..."
sleep 10

# Install dependencies
echo "Installing Composer dependencies..."
docker compose exec app composer install

# Generate key
echo "Generating application key..."
docker compose exec app php artisan key:generate

# Run migrations
echo "Running database migrations..."
docker compose exec app php artisan migrate

# Storage permissions
echo "Setting permissions..."
docker compose exec app chmod -R 775 storage bootstrap/cache

echo "Setup complete! Access the application at http://localhost:8000"

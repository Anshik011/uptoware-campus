# Deploying Uptoware Campus on Hostinger Shared Hosting

Uptoware Campus is engineered for 100% compatibility with **Hostinger Shared / Business / Cloud Hosting** (PHP 8.3/8.4 + MySQL + standard Laravel cron). No Redis, Supervisor, or background Node daemons are required.

## 1. Upload & Build Assets
1. Clone or upload the repository to your Hostinger account (e.g., `/home/u123456789/domains/campus.uptoware.com/uptoware-campus`).
2. Point your domain's **Document Root** to the `public/` directory (or symlink `public_html` -> `uptoware-campus/public`).
3. Install PHP production dependencies and compile Vite assets:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm install && npm run build
   ```
   *(If `npm` is not available on your shared plan, run `npm run build` locally and upload `public/build/`.)*

## 2. Configure `.env`
Copy `.env.example` to `.env` and configure:
```env
APP_NAME="Uptoware Campus"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://campus.uptoware.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u123456789_campus
DB_USERNAME=u123456789_admin
DB_PASSWORD=your_strong_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

## 3. Database Migration, Key & Storage
Run via Hostinger SSH:
```bash
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=CollegeErpSeeder --force   # Optional for demo data
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 4. Cron Job (hPanel -> Cron Jobs)
Add a single standard Laravel scheduler cron running every minute:
```bash
* * * * * cd /home/u123456789/domains/campus.uptoware.com/uptoware-campus && php artisan schedule:run >> /dev/null 2>&1
```

## 5. Custom Domains (Zoho-Style Multi-Tenancy)
To point an institution's custom domain (e.g., `erp.schoolname.edu.in`) to the same deployment:
1. Add the domain as an **Addon Domain / Parked Domain** in Hostinger pointing to the same `public/` directory.
2. Set `custom_domain` on that institution inside **System & RBAC -> Institutions**.

# Docker Setup Guide for Visual Tools App

This guide provides complete instructions for dockerizing and running the Visual Tools Laravel application using Docker and Docker Compose.

## Table of Contents
- [Prerequisites](#prerequisites)
- [Project Structure](#project-structure)
- [Initial Setup](#initial-setup)
- [Building and Running](#building-and-running)
- [Common Commands](#common-commands)
- [Accessing Services](#accessing-services)
- [Development Workflow](#development-workflow)
- [Troubleshooting](#troubleshooting)
- [Production Considerations](#production-considerations)

---

## Prerequisites

Before starting, ensure you have the following installed:

- **Docker Engine** (20.10.0 or higher)
- **Docker Compose** (2.0.0 or higher)
- **Git** (for version control)

### Installation Links:
- **Windows/Mac**: [Docker Desktop](https://www.docker.com/products/docker-desktop/)
- **Linux**: [Docker Engine](https://docs.docker.com/engine/install/)

Verify installation:
```bash
docker --version
docker-compose --version
```

---

## Project Structure

The Docker setup consists of the following files:

```
visual-tools-app/
├── docker/
│   ├── nginx/
│   │   ├── nginx.conf          # Main Nginx configuration
│   │   └── default.conf        # Laravel site configuration
│   └── supervisor/
│       └── supervisord.conf    # Process manager configuration
├── Dockerfile                  # Application container definition
├── docker-compose.yml          # Multi-container orchestration
├── .dockerignore              # Files to exclude from Docker build
└── DOCKER_SETUP.md            # This documentation
```

### Services Overview:

1. **app** - Laravel application with PHP-FPM, Nginx, and Supervisor
2. **mysql** - MySQL 8.0 database server
3. **redis** - Redis cache and queue driver
4. **phpmyadmin** - Web-based MySQL management tool (optional)

---

## Initial Setup

### Step 1: Clone the Repository (if not already done)

```bash
git clone <your-repository-url>
cd visual-tools-app
```

### Step 2: Configure Environment Variables

1. **Copy the example environment file:**
   ```bash
   cp .env.example .env
   ```

2. **Update the `.env` file with Docker service names:**
   ```env
   # Application
   APP_NAME="Visual Tools App"
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8080

   # Database Configuration
   DB_CONNECTION=mysql
   DB_HOST=mysql              # Docker service name
   DB_PORT=3306
   DB_DATABASE=laravel
   DB_USERNAME=laravel
   DB_PASSWORD=secret

   # Cache & Queue Configuration
   CACHE_DRIVER=redis
   SESSION_DRIVER=redis
   QUEUE_CONNECTION=redis
   REDIS_HOST=redis           # Docker service name
   REDIS_PORT=6379

   # OpenAI Configuration (if applicable)
   OPENAI_API_KEY=your-api-key-here

   # Azure Blob Storage (if applicable)
   AZURE_STORAGE_NAME=your-storage-name
   AZURE_STORAGE_KEY=your-storage-key
   AZURE_STORAGE_CONTAINER=your-container-name
   ```

3. **Set secure passwords:**
   - Update `DB_PASSWORD` with a strong password
   - Update `APP_KEY` (will be generated later)

### Step 3: Verify Docker Files

Ensure all Docker configuration files exist:
- `Dockerfile`
- `docker-compose.yml`
- `docker/nginx/nginx.conf`
- `docker/nginx/default.conf`
- `docker/supervisor/supervisord.conf`
- `.dockerignore`

---

## Building and Running

### Step 1: Build Docker Images

Build the application image (this may take 5-10 minutes on first run):

```bash
docker-compose build
```

### Step 2: Start All Services

Start all containers in detached mode:

```bash
docker-compose up -d
```

### Step 3: Run Initial Setup Commands

Execute the following commands inside the app container:

```bash
# Generate application key
docker-compose exec app php artisan key:generate

# Run database migrations
docker-compose exec app php artisan migrate

# Seed the database (if you have seeders)
docker-compose exec app php artisan db:seed

# Create storage symbolic link
docker-compose exec app php artisan storage:link

# Clear and cache configuration
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache
docker-compose exec app php artisan view:cache
```

### Step 4: Set Permissions (if needed)

```bash
docker-compose exec app chown -R www-data:www-data /var/www/html/storage
docker-compose exec app chown -R www-data:www-data /var/www/html/bootstrap/cache
```

---

## Common Commands

### Container Management

```bash
# Start all services
docker-compose up -d

# Stop all services
docker-compose down

# View running containers
docker-compose ps

# View logs (all services)
docker-compose logs

# View logs (specific service)
docker-compose logs app
docker-compose logs mysql
docker-compose logs redis

# Follow logs in real-time
docker-compose logs -f app

# Restart a service
docker-compose restart app
```

### Application Commands

```bash
# Access app container shell
docker-compose exec app sh

# Run Artisan commands
docker-compose exec app php artisan <command>

# Run Composer commands
docker-compose exec app composer install
docker-compose exec app composer update

# Run NPM commands (if needed)
docker-compose exec app npm install
docker-compose exec app npm run build

# Clear Laravel cache
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan route:clear
docker-compose exec app php artisan view:clear

# Run tests
docker-compose exec app php artisan test
```

### Database Management

```bash
# Access MySQL shell
docker-compose exec mysql mysql -u laravel -p

# Create database backup
docker-compose exec mysql mysqldump -u laravel -p laravel > backup.sql

# Restore database backup
docker-compose exec -T mysql mysql -u laravel -p laravel < backup.sql

# Run migrations
docker-compose exec app php artisan migrate

# Rollback migrations
docker-compose exec app php artisan migrate:rollback

# Fresh migration with seed
docker-compose exec app php artisan migrate:fresh --seed
```

### Queue Management

```bash
# Check queue worker status
docker-compose exec app php artisan queue:work --once

# Clear failed jobs
docker-compose exec app php artisan queue:flush

# Retry failed jobs
docker-compose exec app php artisan queue:retry all
```

---

## Accessing Services

Once all services are running, access them at:

| Service | URL | Credentials |
|---------|-----|-------------|
| **Laravel App** | http://localhost:8080 | N/A |
| **PHPMyAdmin** | http://localhost:8081 | User: `laravel`<br>Pass: `secret` |
| **MySQL** | localhost:3306 | User: `laravel`<br>Pass: `secret`<br>DB: `laravel` |
| **Redis** | localhost:6379 | N/A |

---

## Development Workflow

### Making Code Changes

1. **Edit your code** in your local IDE (changes are reflected immediately via volumes)
2. **Clear cache** if needed:
   ```bash
   docker-compose exec app php artisan cache:clear
   ```

### Updating Dependencies

When `composer.json` changes:
```bash
docker-compose exec app composer install
docker-compose restart app
```

When `package.json` changes:
```bash
docker-compose exec app npm install
docker-compose exec app npm run build
```

### Database Changes

After creating new migrations:
```bash
docker-compose exec app php artisan migrate
```

### Rebuilding Containers

When Dockerfile or configuration files change:
```bash
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

---

## Troubleshooting

### Issue: Port Already in Use

**Error:** `Bind for 0.0.0.0:8080 failed: port is already allocated`

**Solution:**
1. Check what's using the port:
   ```bash
   # Windows
   netstat -ano | findstr :8080

   # Linux/Mac
   lsof -i :8080
   ```
2. Either stop the conflicting service or change the port in `docker-compose.yml`:
   ```yaml
   services:
     app:
       ports:
         - "8081:80"  # Changed from 8080
   ```

### Issue: Permission Denied Errors

**Error:** `Permission denied` when accessing storage or cache

**Solution:**
```bash
docker-compose exec app chown -R www-data:www-data /var/www/html/storage
docker-compose exec app chown -R www-data:www-data /var/www/html/bootstrap/cache
docker-compose exec app chmod -R 775 /var/www/html/storage
docker-compose exec app chmod -R 775 /var/www/html/bootstrap/cache
```

### Issue: Database Connection Failed

**Error:** `SQLSTATE[HY000] [2002] Connection refused`

**Solution:**
1. Check if MySQL container is running:
   ```bash
   docker-compose ps mysql
   ```
2. Wait for MySQL to fully start (30-60 seconds on first run)
3. Verify `.env` has correct database credentials:
   ```env
   DB_HOST=mysql
   DB_DATABASE=laravel
   DB_USERNAME=laravel
   DB_PASSWORD=secret
   ```

### Issue: Application Key Not Set

**Error:** `No application encryption key has been specified`

**Solution:**
```bash
docker-compose exec app php artisan key:generate
```

### Issue: Composer Dependencies Missing

**Error:** `Class not found` or autoload errors

**Solution:**
```bash
docker-compose exec app composer install
docker-compose exec app composer dump-autoload
```

### Issue: NPM Build Fails

**Error:** Build errors or missing assets

**Solution:**
```bash
docker-compose exec app npm ci
docker-compose exec app npm run build
```

### Viewing Container Logs

For debugging, check container logs:
```bash
# All logs
docker-compose logs

# Specific service
docker-compose logs app
docker-compose logs mysql

# Follow logs in real-time
docker-compose logs -f app

# Last 100 lines
docker-compose logs --tail=100 app
```

### Reset Everything

If all else fails, nuclear option:
```bash
# Stop and remove all containers, networks, and volumes
docker-compose down -v

# Remove all images
docker-compose down --rmi all

# Rebuild from scratch
docker-compose build --no-cache
docker-compose up -d

# Re-run setup
docker-compose exec app php artisan key:generate
docker-compose exec app php artisan migrate --seed
```

---

## Production Considerations

### Security

1. **Environment Variables:**
   - Never commit `.env` file
   - Use secure, random passwords
   - Set `APP_DEBUG=false` in production
   - Set `APP_ENV=production`

2. **Database:**
   - Use strong MySQL root password
   - Don't expose MySQL port (3306) to host in production
   - Regular backups

3. **SSL/HTTPS:**
   - Add SSL certificates
   - Use reverse proxy (Nginx/Traefik) for SSL termination
   - Update `APP_URL` to use HTTPS

### Performance Optimization

1. **PHP OpCache:**
   Already enabled in Dockerfile with `opcache` extension

2. **Caching:**
   ```bash
   docker-compose exec app php artisan config:cache
   docker-compose exec app php artisan route:cache
   docker-compose exec app php artisan view:cache
   ```

3. **Queue Workers:**
   Already configured in Supervisor with 2 worker processes
   Adjust in `docker/supervisor/supervisord.conf` if needed

4. **Resource Limits:**
   Add resource limits to `docker-compose.yml`:
   ```yaml
   services:
     app:
       deploy:
         resources:
           limits:
             cpus: '1'
             memory: 1G
   ```

### Monitoring

1. **Log Management:**
   - Configure log rotation
   - Use centralized logging (ELK Stack, Splunk)
   - Monitor storage logs in `storage/logs/`

2. **Health Checks:**
   Add health checks to services:
   ```yaml
   services:
     app:
       healthcheck:
         test: ["CMD", "curl", "-f", "http://localhost"]
         interval: 30s
         timeout: 3s
         retries: 3
   ```

### Backup Strategy

1. **Database Backups:**
   ```bash
   # Automated daily backup script
   docker-compose exec mysql mysqldump -u laravel -p laravel > backup-$(date +%Y%m%d).sql
   ```

2. **Storage Backups:**
   ```bash
   # Backup uploaded files
   tar -czf storage-backup-$(date +%Y%m%d).tar.gz storage/app/public
   ```

### Scaling

For high-traffic applications:
1. Use Docker Swarm or Kubernetes
2. Separate services into different nodes
3. Use load balancer for multiple app instances
4. Consider managed database services (AWS RDS, Azure Database)

---

## Additional Resources

- [Docker Documentation](https://docs.docker.com/)
- [Docker Compose Documentation](https://docs.docker.com/compose/)
- [Laravel Documentation](https://laravel.com/docs)
- [Nginx Documentation](https://nginx.org/en/docs/)
- [PHP-FPM Configuration](https://www.php.net/manual/en/install.fpm.php)

---

## Quick Reference

### One-Line Setup (After Docker Files Created)
```bash
docker-compose up -d && docker-compose exec app php artisan key:generate && docker-compose exec app php artisan migrate --seed
```

### Daily Development Commands
```bash
# Start work
docker-compose up -d

# View logs
docker-compose logs -f app

# Run migrations
docker-compose exec app php artisan migrate

# Clear cache
docker-compose exec app php artisan cache:clear

# End work
docker-compose down
```

### Emergency Commands
```bash
# Reset database
docker-compose exec app php artisan migrate:fresh --seed

# Reset everything
docker-compose down -v && docker-compose up -d

# Check container health
docker-compose ps
docker-compose logs app
```

---

## Support

For issues or questions:
1. Check the [Troubleshooting](#troubleshooting) section
2. Review container logs: `docker-compose logs app`
3. Check Laravel logs: `storage/logs/laravel.log`
4. Consult Docker documentation

---

**Last Updated:** February 2026
**Docker Version:** 24.x+
**Laravel Version:** 10.x
**PHP Version:** 8.2

# VPS Deployment Guide

## Step-by-Step VPS Deployment Instructions

### 1. Upload Files to VPS
- Upload all project files to your VPS web directory (usually `/var/www/html/` or `/public_html/`)
- Ensure proper file permissions:
  ```bash
  chmod 644 *.php
  chmod 755 directories/
  ```

### 2. Database Setup

#### Option A: Using cPanel/WHM
1. Login to your hosting control panel
2. Create a new MySQL database
3. Create a database user and assign it to the database
4. Note down the database credentials:
   - Database name (usually prefixed with your username)
   - Database username (usually prefixed with your username)
   - Database password

#### Option B: Using Command Line
```bash
mysql -u root -p
CREATE DATABASE sia_dummy;
CREATE USER 'your_username'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON sia_dummy.* TO 'your_username'@'localhost';
FLUSH PRIVILEGES;
```

### 3. Import Database Structure
Import the `database.sql` file:
```bash
mysql -u your_username -p sia_dummy < database.sql
```

Or through phpMyAdmin:
1. Access phpMyAdmin
2. Select your database
3. Go to Import tab
4. Upload and import `database.sql`

### 4. Configure Database Connection

#### Method 1: Use the VPS diagnostic tools
1. Upload `vps_diagnostic.php` to your VPS
2. Visit `http://yourdomain.com/vps_diagnostic.php`
3. Check the results and identify issues

#### Method 2: Manual configuration
Edit `config.php` with your VPS database credentials:

```php
// Common VPS configurations:

// For cPanel hosting:
$host = "localhost";
$user = "yourdomain_dbuser";  // Replace with your actual username
$pass = "your_database_password";
$dbname = "yourdomain_dbname";  // Replace with your actual database name

// For cloud hosting (AWS RDS, DigitalOcean, etc.):
$host = "your-database-host.amazonaws.com";
$user = "database_username";
$pass = "database_password";
$dbname = "database_name";
```

### 5. Test the Configuration
1. Upload `vps_config_test.php` to test database connection
2. Visit `http://yourdomain.com/vps_config_test.php`
3. Verify all required tables exist

### 6. Security Configuration for Production

#### Update config.php for production:
```php
// Disable error display in production
error_reporting(E_ALL);
ini_set('display_errors', 0);  // Set to 0 for production
ini_set('log_errors', 1);

// Enable HTTPS if available
ini_set('session.cookie_secure', 1);  // Only if using HTTPS
```

#### Set proper file permissions:
```bash
chmod 644 *.php
chmod 600 config.php  # More restrictive for config file
chmod 755 uploads/
chmod 755 assets/
```

### 7. Common VPS Issues and Solutions

#### Issue 1: HTTP 500 Error
**Symptoms:** White page or generic server error
**Solutions:**
1. Check PHP error logs: `/var/log/apache2/error.log` or `/var/log/nginx/error.log`
2. Verify PHP extensions are installed: `php -m | grep mysqli`
3. Check file permissions
4. Test with diagnostic scripts

#### Issue 2: Database Connection Failed
**Symptoms:** "Access denied" or "Unknown database" errors
**Solutions:**
1. Verify database credentials in hosting panel
2. Check if database exists
3. Ensure database user has proper permissions
4. Some hosts require database name prefixes

#### Issue 3: Session Issues
**Symptoms:** Login doesn't persist, frequent logouts
**Solutions:**
1. Check session directory permissions: `ls -la /tmp/` or `/var/lib/php/sessions/`
2. Verify session configuration in PHP
3. Check if multiple PHP versions are installed

#### Issue 4: File Upload Issues
**Symptoms:** Image uploads fail
**Solutions:**
1. Check uploads directory permissions: `chmod 755 uploads/`
2. Verify PHP upload settings: `upload_max_filesize`, `post_max_size`
3. Check disk space: `df -h`

### 8. Testing Checklist

After deployment, test these features:
- [ ] Login page loads without errors
- [ ] Admin login works
- [ ] Student login works
- [ ] Account lockout after failed attempts
- [ ] Rate limiting works
- [ ] File uploads work
- [ ] 2FA functionality (if enabled)
- [ ] Session management
- [ ] CSRF protection

### 9. Monitoring and Maintenance

#### Enable Error Logging:
```php
// Add to config.php
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/your/error.log');
```

#### Regular Maintenance:
1. Monitor error logs regularly
2. Keep PHP and MySQL updated
3. Backup database regularly
4. Monitor disk space usage
5. Review security logs

### 10. Performance Optimization

#### For better VPS performance:
1. Enable PHP OPcache
2. Use appropriate MySQL configuration
3. Implement proper caching strategies
4. Optimize images and assets
5. Use a CDN if needed

### 11. Troubleshooting Commands

#### Check PHP configuration:
```bash
php -i | grep -E "(mysqli|session|upload)"
```

#### Check MySQL connection:
```bash
mysql -u username -p -h hostname
```

#### Check file permissions:
```bash
ls -la /path/to/your/files/
```

#### Check disk space:
```bash
df -h
```

#### Check error logs:
```bash
tail -f /var/log/apache2/error.log
tail -f /var/log/php_errors.log
```

---

## Quick Start for VPS Deployment

1. **Upload all files to your VPS**
2. **Run the diagnostic:** `http://yourdomain.com/vps_diagnostic.php`
3. **Fix any issues identified**
4. **Import database.sql**
5. **Update config.php with VPS credentials**
6. **Test login functionality**
7. **Remove diagnostic files from production**

If you encounter the HTTP 500 error on your VPS, start with the diagnostic script to identify the specific issue.

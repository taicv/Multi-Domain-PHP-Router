# Multi-Domain PHP Router

A simple PHP script to host multiple domains/sites on a single Apache server.

## Requirements

- **Apache** web server
- **PHP 7.0+**
- **mod_rewrite** enabled (`a2enmod rewrite`)
- **.htaccess** support enabled (`AllowOverride All` in your Apache config)

### Enable mod_rewrite (if not enabled)
```bash
# On Ubuntu/Debian
sudo a2enmod rewrite
sudo systemctl restart apache2

# On Windows/XAMPP
# Already enabled by default
```

### Enable .htaccess Support
Edit your Apache configuration file (e.g., `/etc/apache2/sites-available/000-default.conf`):
```apache
<Directory /var/www/html>
    AllowOverride All
</Directory>
```

Then restart Apache:
```bash
sudo systemctl restart apache2
```

## How It Works

1. **Get the domain** from incoming request (`$_SERVER['HTTP_HOST']`)
2. **Look for matching directory**:
   - Request to `domain.com` → looks for `./domain.com/` folder
   - Request to `sub.domain.com` → looks for `./sub.domain.com/` folder
3. **Check aliases** if no directory found (in `.alias` file)
4. **Execute the content** from that directory

## Quick Start

### 1. Create a domain directory
```bash
mkdir example.com
echo "<?php echo 'Hello World!'; ?>" > example.com/index.php
```

### 2. Access it
Visit `http://example.com` and it will serve `./example.com/index.php`

## Using Aliases

Edit `.alias` file to map multiple domains to one directory:

```
# Format: alias|actual_directory
dev.example.com|example.com
localhost|example.com
test.local|example.com
```

Now `dev.example.com` and `localhost` will both serve content from `./example.com/`

## Directory Structure Example

```
./
├── index.php              # Main router (don't edit)
├── .htaccess             # Apache config
├── .alias                # Domain aliases
├── example.com/          # First site
│   ├── index.php
│   └── style.css
└── another-site.com/     # Second site
    ├── index.html
    └── app.js
```

## That's It!

Just create a folder matching your domain name and put your files in it.


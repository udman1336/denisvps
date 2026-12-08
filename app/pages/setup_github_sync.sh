#!/bin/bash
# Setup script for GitHub source synchronization

SCRIPT_DIR="/usr/share/nginx/html/app/pages"
CRON_FILE="/tmp/github_sync_cron"
PHP_SCRIPT="$SCRIPT_DIR/fetch_github_source.php"

echo "GitHub Source Sync Setup"
echo "========================"
echo ""

# Check if PHP is available
if ! command -v php &> /dev/null; then
    echo "Error: PHP is not installed or not in PATH"
    exit 1
fi

# Check if the PHP script exists
if [ ! -f "$PHP_SCRIPT" ]; then
    echo "Error: fetch_github_source.php not found at $PHP_SCRIPT"
    exit 1
fi

echo "Step 1: Configure GitHub credentials"
echo "-------------------------------------"
read -p "Enter your GitHub Personal Access Token: " GITHUB_TOKEN
read -p "Enter GitHub username/organization: " GITHUB_OWNER
read -p "Enter repository name: " GITHUB_REPO
read -p "Enter file path in repo (e.g., src/stub.cpp): " GITHUB_FILE_PATH

# Update the PHP script with credentials
sed -i "s/YOUR_GITHUB_TOKEN_HERE/$GITHUB_TOKEN/g" "$PHP_SCRIPT"
sed -i "s/YOUR_GITHUB_USERNAME/$GITHUB_OWNER/g" "$PHP_SCRIPT"
sed -i "s/YOUR_REPO_NAME/$GITHUB_REPO/g" "$PHP_SCRIPT"
sed -i "s|path/to/your/file.cpp|$GITHUB_FILE_PATH|g" "$PHP_SCRIPT"

echo ""
echo "Step 2: Test the fetch"
echo "----------------------"
php "$PHP_SCRIPT"
if [ $? -eq 0 ]; then
    echo "✓ Test fetch successful!"
else
    echo "✗ Test fetch failed. Please check the configuration."
    exit 1
fi

echo ""
echo "Step 3: Setup cron job (runs every hour)"
echo "-----------------------------------------"
# Create cron entry
CRON_ENTRY="0 * * * * /usr/bin/php $PHP_SCRIPT >> $SCRIPT_DIR/github_fetch.log 2>&1"

# Check if cron job already exists
if crontab -l 2>/dev/null | grep -q "$PHP_SCRIPT"; then
    echo "Cron job already exists. Updating..."
    crontab -l 2>/dev/null | grep -v "$PHP_SCRIPT" | crontab -
fi

# Add new cron job
(crontab -l 2>/dev/null; echo "$CRON_ENTRY") | crontab -

echo "✓ Cron job installed!"
echo ""
echo "Cron job will run every hour at minute 0"
echo "Logs will be written to: $SCRIPT_DIR/github_fetch.log"
echo ""
echo "To view current cron jobs: crontab -l"
echo "To remove cron job: crontab -e (then delete the line)"


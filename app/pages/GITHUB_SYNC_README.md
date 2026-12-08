# GitHub Source Synchronization Setup

This allows you to automatically fetch and update your C++ source code from a private GitHub repository every hour.

## Prerequisites

1. **GitHub Personal Access Token** with `repo` scope:
   - Go to GitHub → Settings → Developer settings → Personal access tokens → Tokens (classic)
   - Generate new token with `repo` scope (for private repos)
   - Copy the token (you won't see it again!)

## Quick Setup

Run the setup script:
```bash
sudo bash /usr/share/nginx/html/app/pages/setup_github_sync.sh
```

The script will:
1. Ask for your GitHub credentials
2. Test the connection
3. Set up a cron job to run every hour

## Manual Setup

### 1. Edit the PHP script

Edit `/usr/share/nginx/html/app/pages/fetch_github_source.php` and update:
- `$GITHUB_TOKEN` - Your GitHub Personal Access Token
- `$GITHUB_OWNER` - Your GitHub username or organization
- `$GITHUB_REPO` - Repository name
- `$GITHUB_FILE_PATH` - Path to your C++ file in the repo (e.g., `src/stub.cpp`)
- `$OUTPUT_FILE` - Where to save (default: `stub_template.cpp`)

### 2. Test the fetch manually

```bash
php /usr/share/nginx/html/app/pages/fetch_github_source.php
```

Check `github_fetch.log` for any errors.

### 3. Set up cron job

Add to crontab (runs every hour):
```bash
crontab -e
```

Add this line:
```
0 * * * * /usr/bin/php /usr/share/nginx/html/app/pages/fetch_github_source.php >> /usr/share/nginx/html/app/pages/github_fetch.log 2>&1
```

## How It Works

1. Every hour, the cron job runs `fetch_github_source.php`
2. The script uses GitHub API to fetch the latest version of your C++ file
3. It saves the file to `stub_template.cpp` (or your configured path)
4. When users click "Build Stub", it uses the latest fetched source

## Troubleshooting

### Check logs
```bash
tail -f /usr/share/nginx/html/app/pages/github_fetch.log
```

### Test manually
```bash
php /usr/share/nginx/html/app/pages/fetch_github_source.php
echo $?  # Should be 0 if successful
```

### Verify cron is running
```bash
crontab -l  # Should show your cron job
```

### Common Issues

1. **401 Unauthorized**: Check your GitHub token has `repo` scope
2. **404 Not Found**: Verify repo name, owner, and file path
3. **Empty file**: Check GitHub API response in logs
4. **Permission denied**: Make sure PHP can write to the output directory

## Security Notes

- The GitHub token is stored in plaintext in the PHP file
- Make sure the PHP file has restricted permissions: `chmod 600 fetch_github_source.php`
- Consider using environment variables instead (see advanced setup)

## Advanced: Using Environment Variables

For better security, you can use environment variables:

1. Add to `/etc/environment`:
   ```
   GITHUB_TOKEN=your_token_here
   ```

2. Update PHP script to read from env:
   ```php
   $GITHUB_TOKEN = getenv('GITHUB_TOKEN') ?: 'YOUR_GITHUB_TOKEN_HERE';
   ```

3. Update cron to pass environment:
   ```
   0 * * * * /usr/bin/env GITHUB_TOKEN=your_token /usr/bin/php /path/to/fetch_github_source.php
   ```


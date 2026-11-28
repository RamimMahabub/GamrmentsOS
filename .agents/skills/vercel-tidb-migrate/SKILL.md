---
name: vercel-tidb-migrate
description: >-
  Run Laravel database migrations against the TiDB Cloud production database and
  deploy to Vercel. Use whenever new migrations are added or the user asks to
  migrate or deploy GarmentOS Production to Vercel/TiDB.
---

# Vercel + TiDB Production Migration Runbook

## Prerequisites
- Never commit `.env*`, `.vercel`, or database passwords to git.
- Obtain `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` from the user or `.env.local` (via `vercel env pull`), never hardcode them.

## Steps

1. **Ensure TLS CA bundle exists on Windows:**
   ```powershell
   $ca = "$env:TEMP\tidb-cacert.pem"
   if (-not (Test-Path $ca)) { Invoke-WebRequest -Uri "https://curl.se/ca/cacert.pem" -OutFile $ca -UseBasicParsing }
   ```
   *(On Vercel Linux, `MYSQL_ATTR_SSL_CA` must be `/etc/ssl/certs/ca-certificates.crt`.)*

2. **Run migrations in a session-scoped PowerShell environment** (leaves local `.env` untouched):
   ```powershell
   $env:DB_CONNECTION="mysql"
   $env:DB_HOST="gateway01.ap-southeast-1.prod.aws.tidbcloud.com"
   $env:DB_PORT="4000"
   $env:DB_DATABASE="garmentsos"
   $env:DB_USERNAME="<tidb-username>"
   $env:DB_PASSWORD="<tidb-password>"
   $env:MYSQL_ATTR_SSL_CA=$ca

   php artisan migrate --force --no-interaction
   ```

3. **Verify & Deploy (if needed):**
   - Confirm `php artisan migrate:status` shows no pending migrations.
   - If deploying via CLI: `vercel deploy --prod --yes` (global npm bin: `C:\Users\Admin\AppData\Roaming\npm\vercel.cmd`).

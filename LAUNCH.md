# Launch checklist

Rehearsed on 16 December 2026 with a copy of the server data. The database upgrade took under a second and changed no order, product or customer counts.

Run the commands in the site's folder on the server. Do the steps in order, and stop if one fails.

## 1. Before launch day

- [ ] Fix the live site's certificate. On 16 December 2026 Cloudflare answered with error 525, which means it can't make a secure connection to the server. Install a valid certificate on the server (a free Cloudflare origin certificate works) and set SSL/TLS in Cloudflare to Full (strict).
- [ ] Check the server: PHP 8.2 or newer with the `gd`, `exif`, `intl`, `zip` and `pdo_mysql` extensions, and Composer.
- [ ] Set the real delivery fees (admin, Delivery fees, Set fee for a region).
- [ ] Add sizes and stock to the products customers can't buy, or hide them.
- [ ] Retype the descriptions that show question marks.
- [ ] Write and publish the privacy, terms and shipping pages (admin, Pages).
- [ ] Decide what to do with the old sample orders, so they don't sit in "Orders to handle".

Product, fee and page changes live in the database. Make them on the live site after launch, or export the local database and use it as the live one. Don't do both.

## 2. New passwords and keys

The old ones were in the server backup, so treat them as known to others.

- [ ] Database password (hosting panel)
- [ ] Gmail app password for sending email (Google account, Security, App passwords). Delete the old one.
- [ ] Google login secret (Google Cloud console, Credentials). Delete the old one.
- [ ] Admin password (after launch, in the admin profile)
- [ ] Hosting, SSH and Cloudflare passwords, with two-step login turned on
- [ ] Delete the backup files from Telegram and other shared places

## 3. Back up the live site

Keep these three files somewhere private, not in the site's folder.

```bash
mysqldump --single-transaction -u DB_USER -p DB_NAME > ~/before-launch.sql
```

```bash
tar czf ~/before-launch-uploads.tar.gz storage/app
```

```bash
cp .env ~/before-launch.env
```

- [ ] Open `before-launch.sql` and check that it ends with "Dump completed".
- [ ] Write down the current version: `git rev-parse HEAD`

## 4. Settings in `.env`

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://aliarlie.com
LOG_LEVEL=warning
MAIL_MAILER=smtp
MAIL_FROM_ADDRESS=      (the shop's address)
ORDER_ALERT_EMAIL=      (who should hear about new orders)
GOOGLE_REDIRECT_URI=https://aliarlie.com/shop/auth/google/callback
```

Add the new database, mail and Google passwords from step 2.

## 5. Launch

The site shows a maintenance page until the last command.

```bash
php artisan down --retry=60
```

The server has local edits that make every page say "server offline". This sets them aside:

```bash
git stash
```

```bash
git pull origin main
```

```bash
composer install --no-dev --optimize-autoloader
```

```bash
npm ci && npm run build
```

If the server has no Node, run that on your computer and upload the `public/build` folder.

A new key logs everyone out once. Passwords keep working. Do this only at the first launch, because later it would break two-step login for admins.

```bash
php artisan key:generate --force
```

```bash
php artisan migrate --force
```

```bash
php artisan storage:link
```

```bash
php artisan payments:secure-proofs
```

```bash
php artisan photos:resize
```

```bash
php artisan optimize && php artisan filament:optimize
```

```bash
php artisan up
```

Never run `db:seed` on the live site.

## 6. Check right after

- [ ] Home, shop, a product, stories and contact open on a phone.
- [ ] `https://aliarlie.com/.env` shows "not found".
- [ ] Log in to the admin. It asks you to set up two-step login; save the recovery codes.
- [ ] Change the admin password and remove admin or staff accounts nobody uses.
- [ ] Register as a customer and receive the confirmation email.
- [ ] Log in with Google.
- [ ] Place a real order with a payment screenshot. Both the customer and the shop get an email.
- [ ] Move it to paid, shipped and delivered in the admin, then delete it. Stock doesn't come back for a delivered order, so correct it by hand.
- [ ] Share a product link in Viber, Telegram and Facebook and look at the preview.
- [ ] Add `https://aliarlie.com/sitemap.xml` in Google Search Console.
- [ ] In the hosting panel, schedule a daily database backup.

## 7. Undo

Use this if something is badly wrong and can't be fixed quickly. `OLD_VERSION` is the one you wrote down in step 3.

If no new orders came in, go back completely:

```bash
php artisan down
```

```bash
php artisan db:wipe --force
```

```bash
mysql -u DB_USER -p DB_NAME < ~/before-launch.sql
```

If new orders came in, don't restore the old database, because that would lose them. Undo only the database changes instead:

```bash
php artisan migrate:rollback --step=11 --force
```

Then, in both cases, go back to the old code and settings:

```bash
git checkout OLD_VERSION && cp ~/before-launch.env .env && composer install --no-dev && php artisan optimize:clear
```

```bash
tar xzf ~/before-launch-uploads.tar.gz
```

```bash
php artisan up
```

After the second way, product links, emails and the new admin screens are gone, "delivered" orders read "shipped", and text in the new pages is lost. Orders, customers and stock stay.

## Later updates

Back up first, then:

```bash
php artisan down && git pull origin main && composer install --no-dev --optimize-autoloader && npm ci && npm run build && php artisan migrate --force && php artisan optimize && php artisan filament:optimize && php artisan up
```

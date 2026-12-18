SUPUN DINUSHA - PORTFOLIO (static site + PHP/MySQL contact backend)

FOLDERS
  index.html            the portfolio page
  assets/               css, js, photo
  api/                  csrf.php, contact.php (contact form backend)
  admin/index.php       private page to read messages
  includes/             config + helpers (blocked from the web by .htaccess)
  .htaccess             security headers, blocks directory listing

SET UP ON INFINITYFREE
 1. Control panel > MySQL Databases > create a database. Note host, db name, user, password.
 2. Open includes/config.php and fill DB_HOST, DB_NAME, DB_USER, DB_PASS.
    Also change SETUP_KEY and IP_SALT to long random text.
 3. Upload everything in this folder into htdocs (keep the folder structure).
 4. Open yourdomain/admin/ -> enter the SETUP_KEY and create your username and a 12+ character password.
    Do this straight away, before anyone else finds the page.
 5. Afterwards change SETUP_KEY in config.php to a new random value.
 6. When https works on your domain, remove the # lines in .htaccess to force HTTPS.
 7. Test: send a message from the Contact form, then log in at /admin/.

SECURITY BUILT IN
 - Prepared SQL statements (no SQL injection), output escaping (no XSS)
 - CSRF token + same-origin check on the form, hidden honeypot field, minimum fill time
 - Rate limits: 5 messages per hour and 5 login tries per 15 minutes per visitor (IPs stored only as salted hashes)
 - Passwords stored with password_hash, session cookie is HttpOnly + SameSite=Strict, ID renewed on login, 30 min idle logout
 - Security headers incl. Content-Security-Policy, config folder and .sql/.log/.txt files blocked
 - Messages are stored in the database only (no email sending), so check /admin/ regularly

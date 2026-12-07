# Email sign-in (parked)

Status: parked on 2026-12-06. The app now uses email + password login.

Why: the cPanel server IP (159.138.11.238) is on Microsoft's block list (S3150), so mail to
Outlook / Hotmail / MSN bounces. SMTP itself works (Gmail etc. likely fine).

To bring back email (magic links, password reset):
1. Sign up for Brevo (free, 300/day) or Resend.
2. Authenticate domain lovebrainapp.havengrouphk.com (DNS records via cPanel Zone Editor).
3. Update GitHub secrets: SMTP_HOST=smtp-relay.brevo.com, SMTP_PORT=587, SMTP_SECURE=tls,
   SMTP_USER=<brevo login>, SMTP_PASS=<brevo SMTP key>.
4. Small code change: keep From address as noreply@lovebrainapp.havengrouphk.com
   (currently From == SMTP_USER).
5. Optionally request delisting at https://sender.office.com.

Old endpoints api/auth-request.php and api/auth-verify.php are still in the repo (unused).
Note: there is currently no "forgot password" — it needs working email.

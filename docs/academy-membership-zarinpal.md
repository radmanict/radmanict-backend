# Academy membership and ZarinPal setup

## Server environment

Add these values to the backend server's private `.env` file. Never commit the real merchant ID.

```dotenv
APP_URL=https://YOUR-BACKEND-HOST
FRONTEND_URL=https://YOUR-FRONTEND-HOST
ZARINPAL_MERCHANT_ID=YOUR_MERCHANT_UUID
ZARINPAL_SANDBOX=true
```

Use the ZarinPal sandbox merchant ID while testing. For production, set `ZARINPAL_SANDBOX=false` and use the production merchant ID. The backend callback URL is generated from `APP_URL` and must be publicly reachable over HTTPS. Add the deployed frontend origin to `CORS_ALLOWED_ORIGINS` and set `NEXT_PUBLIC_API_URL` in the frontend to the backend API origin.

## Deploy

```bash
php artisan migrate
php artisan optimize:clear
php artisan config:cache
```

After deployment, open Admin > Academy > Membership and set the price and active status for the monthly, 3-month, 6-month and yearly plans. The four plans are seeded inactive with zero prices so no unintended free checkout is possible.

## Pricing and entitlements

- All prices are stored in Toman. The ZarinPal adapter converts the amount to Rial by multiplying by 10.
- `free`: no payment; a signed-in learner can load the lesson content.
- `premium`: active membership required.
- `purchase`: independent one-time course purchase required.
- `premium_or_purchase`: either active membership or a one-time purchase grants access.
- A paid course order grants permanent course access; membership expiry does not revoke it.
- Membership renewals extend from the latest future expiry and preserve each paid membership record.

## Security notes

The browser never decides whether a payment succeeded. The callback verifies the authority and exact stored amount with ZarinPal before marking an order paid and granting access. Lesson video URLs are omitted from public course responses and returned only by the authenticated, entitlement-checked lesson-content endpoint.

Before production launch, test successful, cancelled, duplicate-callback, incorrect-amount and verification-timeout cases using the sandbox, then verify the production callback domain and merchant configuration.

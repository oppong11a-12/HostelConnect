# HostelConnect deployment notes (Render + external MySQL)

## Build configuration
- Runtime: Docker
- Dockerfile path: `./Dockerfile`
- Docker build context: `.`
- Branch: `main`

## Render environment variables
Set these in the Render service dashboard (Environment):

- `DB_HOST`: hostname from your MySQL provider
- `DB_PORT`: MySQL port (usually `3306`)
- `DB_NAME`: database name created by that provider
- `DB_USER`: database username
- `DB_PASSWORD`: database password
- `PAYSTACK_PUBLIC_KEY`: Paystack test public key
- `PAYSTACK_SECRET_KEY`: Paystack test secret key

Do not put secrets in GitHub or in this file. Do not upload `.env` to the repository.

## Database import
Create an empty MySQL database with your provider, then import `database/hostelconnect.sql` using the provider's database import tool. The SQL file intentionally does not create or select a provider-specific database; select the target database in the provider's import interface first.

The schema includes the `approval_status` column required by owner approval and admin pages.

## Important limitations
Render's free web service is suitable for a demonstration but can spin down when idle. Render does not include a free managed MySQL database. Use a separate MySQL service with persistent storage and verify its free-tier limits, backups, and external connection support before entering credentials.

## Before public launch
- Rotate any Paystack secret key that was included in a shared ZIP or exposed outside its secret store.
- Change any old database password included in a shared archive.
- Create an administrator account securely; the SQL seed does not create a default admin user.
- Test student registration/login, owner approval, hostel/room creation, booking, and Paystack test-mode payment end-to-end.

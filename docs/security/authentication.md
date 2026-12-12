# Authentication

## Flow

1. User visits MedCore frontend
2. Frontend requests CSRF cookie: `GET /sanctum/csrf-cookie`
3. Frontend sends login request: `POST /api/v1/auth/login`
4. Backend validates credentials, creates session, returns user data
5. Subsequent requests include session cookie automatically
6. All authenticated requests go through Sanctum's `EnsureFrontendRequestsAreStateful` middleware

## Session

| Property | Value |
|----------|-------|
| Driver | Redis |
| Cookie name | `medcore_session` |
| HttpOnly | true |
| Secure | true (in production) |
| SameSite | lax |
| Encrypt | false (recommended: true in production) |

## CSRF Protection

- Sanctum's built-in CSRF protection
- Token obtained via `GET /sanctum/csrf-cookie`
- Token sent via `X-XSRF-TOKEN` header
- CSRF cookie name: `XSRF-TOKEN`

## Password Hashing

- Algorithm: Bcrypt
- Cost factor: 12 (configurable via `BCRYPT_ROUNDS` env)
- Argon2id considered but not used due to MariaDB/Redis session compatibility constraints

## Security Rules

- No JWT tokens in localStorage
- No access tokens in JavaScript context
- No plaintext passwords stored or transmitted
- Generic error messages for failed login
- Rate limiting: 5 attempts per IP per minute
- Session regenerated on login/logout
- Inactive/suspended users cannot authenticate

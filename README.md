# Free Fire Player Info API — Vercel

## Vercel deployment

This repository uses FastAPI. The Vercel entrypoint is `api/index.py`, which imports the ASGI application from `main.py`.

1. Import `https://github.com/hasib-diablo/info_ff` in Vercel.
2. Keep the project root at the repository root.
3. Use the default Python install/build settings; `requirements.txt` installs the dependencies.
4. Deploy.

## Endpoints

- `GET /` — API information and usage examples
- `GET /health` — health check
- `GET /info?uid=PLAYER_UID` — player information
- `GET /info/PLAYER_UID` — path-based player information
- `POST /info` — JSON body: `{\"uid\":\"PLAYER_UID\"}`
- `/docs` — interactive API documentation

Example: `https://YOUR-PROJECT.vercel.app/info?uid=15966000000`

## Runtime configuration

The API reads these optional environment variables:

- `GUEST_UID`
- `GUEST_PASSWORD`
- `RELEASE_VERSION`
- `DEFAULT_SERVER`
- `TOKEN_TTL_SECONDS`
- `UID_CACHE_TTL`

Set secrets in Vercel Project Settings → Environment Variables. Do not publish account credentials in source control. The upstream game/authentication services must be reachable and compatible for live lookups to succeed.

## Important

Vercel Functions are stateless and have execution limits. In-memory token and response caches are temporary and may reset between invocations. This deployment does not guarantee persistent cache state or unlimited request duration.

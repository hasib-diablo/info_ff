# DIABLO Text-to-Video API — Vercel

## Deploy

1. Upload this folder to a GitHub repository.
2. In Vercel, choose **Add New → Project** and import the repository.
3. Keep the project root as the repository root; no build command or output directory is required.
4. Add the environment variables below in **Project → Settings → Environment Variables**.
5. Deploy.

The PHP function uses the community-maintained `vercel-php@0.9.0` runtime. It is not an official Vercel runtime.

## Environment variables

Set these from your valid upstream configuration:

- `UPSTREAM_AUTHORIZATION` — authorization header value (without `authorization:`).
- `UPSTREAM_SIGN` — sign header value.
- `UPSTREAM_PT` — optional `pt` header value.
- `UPSTREAM_DEVICE_ID` — optional device ID; defaults to the value in the original script.
- `VIDEO_PROXY_BASE` — optional proxy endpoint base; defaults to `https://text-to-video-mj.vercel.app/video` (the API appends `?url=`).

Do not commit upstream credentials to GitHub. The values embedded in the original PHP source have intentionally been moved to environment variables.

## Endpoint

- `GET /?text=your%20prompt`
- `GET /api/index.php?text=your%20prompt`

Example:

`https://YOUR-PROJECT.vercel.app/?text=cinematic%20anime%20boy`

## Notes

- Requires upstream service credentials that are valid at deployment time.
- Video generation is synchronous and may time out if the upstream service takes too long. Vercel execution limits still apply.
- The API returns JSON and allows cross-origin browser requests.

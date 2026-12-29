# DIABLO Text-to-Video API

PHP API for generating a video from a text prompt.

**Developer:** DIABLO  
**Telegram:** https://t.me/diablo_apis

## Deploy to Vercel

1. Import this repository into Vercel.
2. Set the Root Directory to the repository root.
3. Add the required environment variables below in Project Settings → Environment Variables.
4. Deploy.

The Vercel PHP runtime is configured in `vercel.json`; the function entrypoint is `api/index.php`.

## Required environment variables

- `UPSTREAM_AUTHORIZATION` — upstream authorization header value.
- `UPSTREAM_SIGN` — upstream signature value.

Optional:
- `UPSTREAM_PT` — upstream `pt` header value.
- `UPSTREAM_DEVICE_ID` — device identifier.
- `VIDEO_PROXY_BASE` — video proxy endpoint (defaults to `https://text-to-video-mj.vercel.app/video`).

Keep upstream credentials in Vercel Environment Variables; do not commit them to GitHub.

## Usage

- `GET /` — returns API information and a usage example.
- `GET /?text=dog%20in%20a%20home` — generate a video.
- `GET /api/index.php?text=dog%20in%20a%20home` — direct function route.

Example:
```text
https://YOUR-PROJECT.vercel.app/?text=dog%20in%20a%20home
```

The JSON response includes the prompt, detected style, duration, original video URL, and proxy URL.

## Notes

- Generation depends on valid upstream credentials and upstream service availability.
- Polling is bounded to fit the configured 60-second Vercel function duration.
- PHP cURL must be available in the runtime.

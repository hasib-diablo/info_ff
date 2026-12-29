# DIABLO Text-to-Video API

PHP API for generating a video from a text prompt.

**Developer:** DIABLO  
**Telegram:** https://t.me/diablo_apis

## Deploy on Render (Web Service)

1. In Render, choose **New → Web Service** and connect this repository.
2. For **Runtime**, choose **Docker**.
3. Keep the Dockerfile path as `./Dockerfile`.
4. Add the required environment variables below.
5. Deploy. Render supplies the `PORT` variable; the container listens on it.

The included Dockerfile installs PHP 8.3 and the PHP cURL extension. The root `index.php` provides the Render health endpoint at `/health` and forwards API requests to `api/index.php`.

## Required Render environment variables

- `UPSTREAM_AUTHORIZATION` — upstream authorization header value.
- `UPSTREAM_SIGN` — upstream signature value.

Optional:
- `UPSTREAM_PT` — upstream `pt` header value.
- `UPSTREAM_DEVICE_ID` — device identifier.
- `VIDEO_PROXY_BASE` — video proxy endpoint (defaults to `https://text-to-video-mj.vercel.app/video`).

Add credentials in Render → your service → Environment. Do not commit credentials to GitHub.

## Endpoints

- `GET /health` — health check.
- `GET /` — API usage information.
- `GET /?text=dog%20in%20a%20home` — generate a video.
- `GET /api/index.php?text=dog%20in%20a%20home` — direct API route.

Example:
```text
https://YOUR-SERVICE.onrender.com/?text=dog%20in%20a%20home
```

The JSON response includes the prompt, detected style, duration, original video URL, and proxy URL.

## Notes

- Video generation depends on valid upstream credentials and upstream service availability.
- The API uses bounded polling; a slow upstream generation may return a timeout.
- Render free services may spin down when idle.

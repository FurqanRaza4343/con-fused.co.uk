<!-- abdullah fayyaz -->
# Walkthrough video

`record.js` films the local preview (home page hero to footer, then the other pages, then a phone view) and writes
`dist/con-fused-walkthrough-1080p.mp4` and `-720p.mp4`. It needs no extra software: Node 22+, Chrome or Edge, and the
local site running on http://127.0.0.1:9400 (`scripts/start-local.ps1`). No audio.

```
CHROME_FLAGS="--disable-gpu" node scripts/video/record.js            # whole video, about 15 minutes
CHROME_FLAGS="--disable-gpu" node scripts/video/record.js --resume   # carry on after a crash (finished scenes are kept)
node scripts/video/record.js --only home --trim 8 --tag test         # quick test of one scene
```

- Scenes, captions and timings are the `SCENES` list at the top of `record.js`.
- Each finished scene is saved in `dist/_parts/`; delete that folder to start from scratch.
- `--disable-gpu` matters on a busy PC: without it a frame can take 1.5 s instead of 0.2 s.
- The site must stay running while recording; the recorder stops with a clear message if a page does not load.

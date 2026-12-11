# Heartfelt

Some feelings deserve more than a text.

Heartfelt builds small personal websites for birthdays, proposals, anniversaries, apologies and other moments: 3 sections from ₹99, delivered in 24–48 hours as one shareable link.

This repository holds the Heartfelt landing page: a single `index.html` with its 3D images in `assets/` and the logo files in `brand/`.

To set where requirement briefs are sent, open `index.html`, find `const CONFIG` and add your WhatsApp number (country code, digits only) and email.

## Motion magic (offline camera activities)

The "Blow out the candles. For real." section has four working activities: blow the candles and clap to pop (microphone), run to unlock (body tracking) and smile to reveal (face tracking).

- While the visitor is online, the page saves the trackers on their device (`sw.js` plus the files in `vendor/`, about 12 MB, once).
- The activities unlock only when the device is offline. Camera and microphone are requested then, and everything is processed on the device.
- When the internet comes back, the camera and microphone switch off automatically.
- `vendor/pose` and `vendor/face` are Google's MediaPipe Pose and Face Mesh packages (Apache-2.0), served from this site so they work offline.

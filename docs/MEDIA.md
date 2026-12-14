# Property Photos

## Use
On the property page an owner or administrator chooses several JPG, PNG or WebP files, sees previews, and uploads them one at a time with progress. Photos can be moved, made the cover (the first one) and deleted. A new property must be saved before photos are added.

Limits (`config/media.php`): 8 MB per file, 20 per property, at least 300 pixels per side, at most 30 megapixels. PHP must allow at least this: `upload_max_filesize` and `post_max_size`.

## Processing
The server checks size, extension and type, then decodes the image. It stores three new WebP files (1920, 800 and 320 pixels on the longest side, never enlarged) and discards the original. Camera data, including location, and anything hidden in the file are not kept. Phone orientation is applied first.

## Storage
Disk `media` in `config/filesystems.php`; files are `{random uuid}/{large,card,thumb}.webp`. Locally they are in `storage/app/private/media`, which is not in git and needs its own backup.

Browsers only ever see `/media/{uuid}/{size}.webp`. That address allows everyone while the property has a public listing, and otherwise only the owner and staff who manage or moderate. Public responses may be cached for an hour, so a withdrawn photo can linger that long.

## Production object storage (for example Cloudflare R2)
1. `composer require league/flysystem-aws-s3-v3`.
2. Create a private bucket and a key limited to it.
3. Set `MEDIA_DRIVER=s3`, `MEDIA_BUCKET`, `MEDIA_KEY`, `MEDIA_SECRET`, `MEDIA_ENDPOINT`.
4. Copy existing files into the bucket, keeping their paths.

Images are then still streamed through the application. Under load, put a CDN in front or redirect public photos to signed addresses. This has not been tried against a real provider.

## Not built
- **Video:** later task. It needs transcoding, a queue worker and much more storage and bandwidth.
- Pre-moderation of photos: adding photos to a published listing does not send it back to review.
- Automatic cleanup of files left by an interrupted upload, cropping, rotation by hand, duplicate detection.

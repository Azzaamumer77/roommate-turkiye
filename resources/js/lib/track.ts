/** Tells the server about an action only the browser can see. Failures are ignored. */
export function track(
    name:
        | 'listing_favorited'
        | 'share_clicked'
        | 'link_copied'
        | 'contact_clicked'
        | 'phone_clicked',
    listing: number,
    channel?: string,
) {
    const token = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);

    void fetch('/events', {
        method: 'POST',
        keepalive: true,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token ?? ''),
        },
        body: JSON.stringify({ name, listing, channel }),
    }).catch(() => undefined);
}

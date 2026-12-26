import type { SVGProps } from 'react';

const Icon = (props: SVGProps<SVGSVGElement>) => (
    <svg
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        strokeWidth={2}
        strokeLinecap="round"
        strokeLinejoin="round"
        aria-hidden
        {...props}
    />
);

export const WhatsAppIcon = (props: SVGProps<SVGSVGElement>) => (
    <Icon {...props}>
        <path d="M3 21l1.7-4.6A9 9 0 1 1 8 19.6L3 21z" />
        <path d="M9 8c-.5 1 0 3 2 5s4 2.500 5 2l.5-1.500-2.500-1-1 1c-1-.5-2-1.500-2.500-2.500l1-1-1-2.500L9 8z" />
    </Icon>
);

export const TelegramIcon = (props: SVGProps<SVGSVGElement>) => (
    <Icon {...props}>
        <path d="M21 4L3 11l6 2 2 6 3-4 5 4 2-15z" />
        <path d="M9 13l8-6" />
    </Icon>
);

export const FacebookIcon = (props: SVGProps<SVGSVGElement>) => (
    <Icon {...props}>
        <path d="M17 3h-3a4 4 0 0 0-4 4v3H7v4h3v7h4v-7h3l1-4h-4V7a1 1 0 0 1 1-1h2V3z" />
    </Icon>
);

export const XIcon = (props: SVGProps<SVGSVGElement>) => (
    <Icon {...props}>
        <path d="M4 4l11.500 16H20L8.500 4H4z" />
        <path d="M4 20l6.800-7M20 4l-6.800 7" />
    </Icon>
);

export const InstagramIcon = (props: SVGProps<SVGSVGElement>) => (
    <Icon {...props}>
        <rect x="3" y="3" width="18" height="18" rx="5" />
        <circle cx="12" cy="12" r="4" />
        <path d="M17.500 6.500h.01" />
    </Icon>
);

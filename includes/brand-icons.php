<?php
declare(strict_types=1);

/**
 * Reusable SVG Brand, Platform & Institution Icons
 */

if (!function_exists('brand_icon')) {
    function brand_icon(string $name, string $class = 'brand-svg-icon'): string
    {
        $cls = e($class);
        $key = strtolower(trim($name));

        return match ($key) {
            'orcid' => '<svg class="' . $cls . ' is-orcid" viewBox="0 0 24 24" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="11" fill="#A6CE39"/>'
                . '<circle cx="8.3" cy="7.6" r="1.15" fill="#FFFFFF"/>'
                . '<rect x="7.35" y="10" width="1.9" height="7.5" rx="0.5" fill="#FFFFFF"/>'
                . '<path d="M11.6 10h2.9c2.55 0 4.3 1.55 4.3 3.75S17.05 17.5 14.5 17.5h-2.9V10zm1.9 1.6v4.3h1.05c1.55 0 2.35-.88 2.35-2.15s-.8-2.15-2.35-2.15H13.5z" fill="#FFFFFF"/>'
                . '</svg>',

            'scholar' => '<svg class="' . $cls . ' is-scholar" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 3 1 9l11 6 9-4.91V16h2V9L12 3z" fill="#4285F4"/>'
                . '<path d="M5 13.4v4.3c0 1.85 3.13 3.3 7 3.3s7-1.45 7-3.3v-4.3l-7 3.82-7-3.82z" fill="#356AC3"/>'
                . '</svg>',

            'academia' => '<svg class="' . $cls . ' is-academia" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="5" fill="currentColor" opacity="0.12"/>'
                . '<path d="M11.2 6h1.6l4.6 12h-2.1l-1-2.8H9.7l-1 2.8H6.6L11.2 6zm.8 3.2-1.7 4.4h3.4L12 9.2z" fill="currentColor"/>'
                . '</svg>',

            'google' => '<svg class="' . $cls . ' is-google" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M21.6 12.23c0-.72-.06-1.42-.19-2.08H12v3.94h5.38a4.6 4.6 0 0 1-2 3.02v2.5h3.23c1.89-1.74 2.99-4.3 2.99-7.38z" fill="#4285F4"/>'
                . '<path d="M12 22c2.7 0 4.96-.9 6.61-2.42l-3.23-2.5c-.9.6-2.04.96-3.38.96-2.6 0-4.81-1.76-5.6-4.12H3.06v2.58A9.99 9.99 0 0 0 12 22z" fill="#34A853"/>'
                . '<path d="M6.4 13.92A6 6 0 0 1 6.08 12c0-.67.12-1.32.32-1.92V7.5H3.06A9.99 9.99 0 0 0 2 12c0 1.61.39 3.14 1.06 4.5l3.34-2.58z" fill="#FBBC05"/>'
                . '<path d="M12 5.96c1.47 0 2.79.5 3.83 1.5l2.87-2.87C16.95 2.98 14.7 2 12 2A9.99 9.99 0 0 0 3.06 7.5l3.34 2.58C7.19 7.72 9.4 5.96 12 5.96z" fill="#EA4335"/>'
                . '</svg>',

            'revou' => '<svg class="' . $cls . ' is-revou" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="5.5" fill="#FACC15"/>'
                . '<path d="M8 7h4.8c2.2 0 3.6 1.25 3.6 3.15 0 1.38-.75 2.4-1.98 2.85L16.8 17h-2.55l-2.05-3.65H10.2V17H8V7zm2.2 1.85v2.75h2.45c1.02 0 1.65-.52 1.65-1.38 0-.85-.63-1.37-1.65-1.37H10.2z" fill="#111827"/>'
                . '</svg>',

            'uipath' => '<svg class="' . $cls . ' is-uipath" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="5.5" fill="#FA4616"/>'
                . '<path d="M7.5 8.5v4.8c0 1.9 1.25 3.2 3.15 3.2s3.15-1.3 3.15-3.2V8.5h-2v4.75c0 .85-.45 1.4-1.15 1.4s-1.15-.55-1.15-1.4V8.5h-2z" fill="#FFFFFF"/>'
                . '<circle cx="16.4" cy="8.5" r="1.15" fill="#FFFFFF"/>'
                . '<rect x="15.45" y="10.7" width="1.9" height="5.6" rx="0.5" fill="#FFFFFF"/>'
                . '</svg>',

            'uhamka' => '<svg class="' . $cls . ' is-uhamka" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 2.5 3.5 6.2v5.4c0 5.15 3.63 9.7 8.5 10.9 4.87-1.2 8.5-5.75 8.5-10.9V6.2L12 2.5z" fill="#1D4ED8" opacity="0.14"/>'
                . '<path d="M12 4.2 5.2 7.15v4.4c0 4.28 2.9 8.05 6.8 9.15 3.9-1.1 6.8-4.87 6.8-9.15v-4.4L12 4.2z" fill="none" stroke="#1D4ED8" stroke-width="1.75"/>'
                . '<path d="M12 8.2 7.8 10.3 12 12.4l4.2-2.1L12 8.2zm-2.8 3.3v2.5c0 .9 1.25 1.6 2.8 1.6s2.8-.7 2.8-1.6v-2.5" fill="none" stroke="#1D4ED8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>'
                . '</svg>',

            'gmail', 'mail' => '<svg class="' . $cls . ' is-mail" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
                . '<rect x="2" y="4" width="20" height="16" rx="2.5"></rect>'
                . '<path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>'
                . '</svg>',

            'linkedin' => '<svg class="' . $cls . ' is-linkedin" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="4.5" fill="#0A66C2"/>'
                . '<circle cx="7.6" cy="8.1" r="1.25" fill="#FFFFFF"/>'
                . '<rect x="6.5" y="10.5" width="2.2" height="7" rx="0.4" fill="#FFFFFF"/>'
                . '<path d="M11 10.5h2.1v1c.48-.7 1.28-1.2 2.38-1.2 1.88 0 2.92 1.18 2.92 3.25v3.95h-2.2v-3.5c0-1.08-.44-1.72-1.35-1.72-.94 0-1.65.65-1.65 1.75v3.47H11v-7z" fill="#FFFFFF"/>'
                . '</svg>',

            'work', 'company' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
                . '<rect x="2" y="7" width="20" height="14" rx="2"></rect>'
                . '<path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"></path>'
                . '</svg>',

            'website' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
                . '<circle cx="12" cy="12" r="9.5"></circle>'
                . '<path d="M2.5 12h19"></path>'
                . '<path d="M12 2.5a14.5 14.5 0 0 1 0 19 14.5 14.5 0 0 1 0-19z"></path>'
                . '</svg>',

            'packaging' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
                . '<path d="m16.5 9.4-9-5.19"></path>'
                . '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>'
                . '<polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>'
                . '<line x1="12" y1="22.08" x2="12" y2="12"></line>'
                . '</svg>',

            'video' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
                . '<rect x="2" y="5" width="15" height="14" rx="2.5"></rect>'
                . '<path d="m17 10 5-3v10l-5-3v-4z"></path>'
                . '</svg>',

            'photoshop' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="4.5" fill="#001E36"/>'
                . '<text x="12" y="15.8" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.2" font-weight="700" fill="#31A8FF">Ps</text>'
                . '</svg>',

            'illustrator' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="4.5" fill="#330000"/>'
                . '<text x="12" y="15.8" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.2" font-weight="700" fill="#FF9A00">Ai</text>'
                . '</svg>',

            'aftereffects' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="4.5" fill="#00005B"/>'
                . '<text x="12" y="15.8" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.2" font-weight="700" fill="#9999FF">Ae</text>'
                . '</svg>',

            'premiere' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="4.5" fill="#00005B"/>'
                . '<text x="12" y="15.8" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.2" font-weight="700" fill="#EA77FF">Pr</text>'
                . '</svg>',

            'msoffice' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M4 5.5 14.5 2l5.5 1.8v16.4L14.5 22 4 18.5l10.5 1.2V5.3L7.8 7.5v8.8L4 17.5V5.5z" fill="#EB3C00"/>'
                . '</svg>',

            'html' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M4 3h16l-1.5 16.2L12 21l-6.5-1.8L4 3z" fill="#E34F26"/>'
                . '<path d="M12 4.3v15.4l5.2-1.4L18.4 4.3H12z" fill="#EF652A"/>'
                . '<path d="M7.5 7.5h9l-.25 2.4H10l.2 2.2h5.85l-.6 5.1-3.45 1-3.45-1-.22-2.4h2.3l.12 1.1 1.25.35 1.25-.35.22-2H8.1L7.5 7.5z" fill="#FFFFFF"/>'
                . '</svg>',

            'css' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M4 3h16l-1.5 16.2L12 21l-6.5-1.8L4 3z" fill="#1572B6"/>'
                . '<path d="M12 4.3v15.4l5.2-1.4L18.4 4.3H12z" fill="#33A9DC"/>'
                . '<path d="M7.5 7.5h9l-.3 2.3H12l-.15.8h4.2l-.55 5.2-3.5 1-3.5-1-.22-2.3h2.3l.12 1 1.3.38 1.3-.38.22-2H8.1l.2-2.2h4.25l.15-.8H7.5z" fill="#FFFFFF"/>'
                . '</svg>',

            'javascript' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="3.5" fill="#F7DF1E"/>'
                . '<text x="14.5" y="18.2" text-anchor="middle" font-family="Inter, sans-serif" font-size="10.2" font-weight="800" fill="#111827">JS</text>'
                . '</svg>',

            'php' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<ellipse cx="12" cy="12" rx="10.5" ry="6.6" fill="#777BB4"/>'
                . '<text x="12" y="14.6" text-anchor="middle" font-family="Inter, sans-serif" font-size="7.8" font-weight="800" fill="#FFFFFF">PHP</text>'
                . '</svg>',

            'laravel' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="#FF2D20" stroke-width="1.75" stroke-linejoin="round">'
                . '<path d="M4.5 5.5 8.5 3.5l4 2v7.2l4.5-2.2 3.5 1.8v4.8l-8 4.2-8-4.2V5.5z"/>'
                . '<path d="M4.5 5.5 8.5 7.5l4-2M8.5 7.5v7.5l4 2.1v-4.4m0 4.4 8-4"/>'
                . '</svg>',

            'mysql' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none">'
                . '<ellipse cx="12" cy="6.5" rx="7.5" ry="3" fill="#00758F" opacity="0.2" stroke="#00758F" stroke-width="1.7"/>'
                . '<path d="M4.5 6.5v11c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3v-11" stroke="#00758F" stroke-width="1.7"/>'
                . '<path d="M4.5 12c0 1.66 3.36 3 7.5 3s7.5-1.34 7.5-3" stroke="#F29111" stroke-width="1.7"/>'
                . '</svg>',

            'python' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 2.5c-3.3 0-3.1 1.43-3.1 1.43l.01 1.48h3.15v.45H7.6S5.5 5.62 5.5 8.95s1.83 3.22 1.83 3.22h1.09v-1.55s-.06-1.83 1.8-1.83h3.11s1.74.03 1.74-1.69V4.25S15.34 2.5 12 2.5zm-1.73 1.01a.56.56 0 1 1 0 1.12.56.56 0 0 1 0-1.12z" fill="#3776AB"/>'
                . '<path d="M12 21.5c3.3 0 3.1-1.43 3.1-1.43l-.01-1.48h-3.15v-.45h4.46s2.1.24 2.1-3.09-1.83-3.22-1.83-3.22h-1.09v1.55s.06 1.83-1.8 1.83h-3.11s-1.74-.03-1.74 1.69v2.85S8.66 21.5 12 21.5zm1.73-1.01a.56.56 0 1 1 0-1.12.56.56 0 0 1 0 1.12z" fill="#FFD43B"/>'
                . '</svg>',

            'cpp' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 2 20.66 7v10L12 22 3.34 17V7L12 2z" fill="#00599C"/>'
                . '<text x="12" y="15" text-anchor="middle" font-family="Inter, sans-serif" font-size="8.2" font-weight="800" fill="#FFFFFF">C++</text>'
                . '</svg>',

            'vscode' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M17.5 2.5 21 4.2v15.6l-3.5 1.7L9.3 14l-4.5 3.4L3 16.2l3.8-4.2L3 7.8l1.8-1.2 4.5 3.4 8.2-7.5zm0 4.3-5.2 5.2 5.2 5.2V6.8z" fill="#007ACC"/>'
                . '</svg>',

            'visualstudio' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M17.2 2.5 21 4.3v15.4l-3.8 1.8-8.2-7.6-4.2 3.1-1.8-1.1 3.5-3.9L3 8.1 4.8 7l4.2 3.1 8.2-7.6zm0 4.5-5.1 5 5.1 5V7z" fill="#865FC5"/>'
                . '</svg>',

            'git' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M21.4 11.1 12.9 2.6a1.3 1.3 0 0 0-1.8 0l-1.8 1.8 2.2 2.2a1.55 1.55 0 0 1 1.97 1.98l2.14 2.14a1.55 1.55 0 1 1-.93.9l-2-2v5.25a1.55 1.55 0 1 1-1.28-.04V9.5a1.55 1.55 0 0 1-.84-2.04L8.38 5.28 2.6 11.06a1.3 1.3 0 0 0 0 1.8l8.5 8.5a1.3 1.3 0 0 0 1.8 0l8.5-8.5a1.3 1.3 0 0 0 0-1.76z" fill="#F05032"/>'
                . '</svg>',

            'github' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 2C6.48 2 2 6.58 2 12.23c0 4.52 2.87 8.35 6.84 9.7.5.1.68-.22.68-.49 0-.24-.01-.88-.01-1.73-2.78.62-3.37-1.37-3.37-1.37-.45-1.18-1.11-1.5-1.11-1.5-.91-.64.07-.63.07-.63 1 .07 1.53 1.06 1.53 1.06.89 1.56 2.34 1.11 2.91.85.09-.66.35-1.11.63-1.37-2.22-.26-4.56-1.14-4.56-5.06 0-1.12.39-2.03 1.03-2.75-.1-.26-.45-1.3.1-2.71 0 0 .84-.27 2.75 1.05a9.3 9.3 0 0 1 5 0c1.91-1.32 2.75-1.05 2.75-1.05.55 1.41.2 2.45.1 2.71.64.72 1.03 1.63 1.03 2.75 0 3.93-2.34 4.8-4.57 5.05.36.32.68.94.68 1.9 0 1.37-.01 2.48-.01 2.82 0 .27.18.6.69.49A10.22 10.22 0 0 0 22 12.23C22 6.58 17.52 2 12 2z" fill="currentColor"/>'
                . '</svg>',

            'capcut' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<rect x="2" y="2" width="20" height="20" rx="5" fill="#111827"/>'
                . '<path d="M6.5 8.2 15.8 12l-9.3 3.8v-2l5.1-1.8-5.1-1.8v-2zm11 0v7.6l-4.2-1.7 2.2-2.1-2.2-2.1 4.2-1.7z" fill="#FFFFFF"/>'
                . '</svg>',

            'canva' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="10" fill="#00C4CC"/>'
                . '<path d="M15.4 14.8c-.7 1.3-2 2.2-3.7 2.2-2.5 0-4.1-2-4.1-4.8 0-3 1.8-5.2 4.4-5.2 1.7 0 2.9.8 3.2 2 .1.5-.2.9-.7 1-.5.1-.9-.2-1-.6-.2-.6-.7-1-1.5-1-1.5 0-2.6 1.5-2.6 3.8 0 2 1 3.4 2.4 3.4 1 0 1.8-.5 2.2-1.4.2-.4.7-.6 1.1-.4.5.2.6.7.3 1z" fill="#FFFFFF"/>'
                . '</svg>',

            'sketchup' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<polygon points="12,2.5 21,6.5 16.5,20.5 7.5,20.5 3,9" fill="#E53935"/>'
                . '<polygon points="12,5.2 18.2,8 15.3,17.2 8.7,17.2 5.8,10" fill="#FFFFFF" opacity="0.92"/>'
                . '<polygon points="12,7.8 16.2,9.7 14.3,15.5 9.7,15.5 7.8,11" fill="#C62828"/>'
                . '</svg>',

            'blender' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12.5 4.5a1.2 1.2 0 0 1 1.7 0l5.6 5.2a5.8 5.8 0 1 1-9.7 4.3c0-.5.1-1 .2-1.4L4.2 12a1.1 1.1 0 1 1 .2-2.2l5.7.5-2.7-2.6a1.1 1.1 0 0 1 1.6-1.5l3.8 3.6h3.2l-3.5-3.6a1.2 1.2 0 0 1 0-1.7z" fill="#EA7600"/>'
                . '<circle cx="14.6" cy="14.2" r="2.9" fill="#FFFFFF"/>'
                . '<circle cx="14.6" cy="14.2" r="1.7" fill="#265787"/>'
                . '</svg>',

            'wordpress' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<circle cx="12" cy="12" r="10" fill="#21759B"/>'
                . '<path d="M4.1 12c0 3.2 1.9 5.9 4.6 7.2L4.8 8.5A7.9 7.9 0 0 0 4.1 12zm13.2-.4c0-1-.3-1.7-.7-2.2-.4-.6-.8-1.2-.8-1.8 0-.7.5-1.4 1.3-1.4h.1A7.9 7.9 0 0 0 12 4.1a7.9 7.9 0 0 0-6.6 3.6h.5c.8 0 2.1-.1 2.1-.1.4 0 .5.6.1.7 0 0-.4.1-.9.1l2.8 8.3 1.7-5-1.2-3.3c-.4 0-.8-.1-.8-.1-.4 0-.4-.7.1-.7 0 0 1.3.1 2.1.1.8 0 2.1-.1 2.1-.1.4 0 .5.6.1.7 0 0-.4.1-.9.1l2.8 8.2.8-2.6c.3-1 .6-1.8.6-2.5zm-5.2 1.1-2.3 6.7c.7.2 1.4.3 2.2.3.9 0 1.8-.2 2.6-.5l-2.5-6.5zm6.8-4.5c0 .3.1.6.1 1 0 1-.2 2.1-.7 3.5l-2.7 7.8A7.9 7.9 0 0 0 19.9 12c0-1.4-.4-2.7-1-3.8z" fill="#FFFFFF"/>'
                . '</svg>',

            'tailwind' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 4.8c-3.2 0-5.2 1.6-6 4.8 1.2-1.6 2.6-2.2 4.2-1.8.91.23 1.57.89 2.29 1.62C13.67 10.62 15.03 12 18 12c3.2 0 5.2-1.6 6-4.8-1.2 1.6-2.6 2.2-4.2 1.8-.91-.23-1.57-.89-2.29-1.62C16.34 6.18 14.98 4.8 12 4.8zM6 12c-3.2 0-5.2 1.6-6 4.8 1.2-1.6 2.6-2.2 4.2-1.8.91.23 1.57.89 2.29 1.62 1.18 1.2 2.54 2.58 5.51 2.58 3.2 0 5.2-1.6 6-4.8-1.2 1.6-2.6 2.2-4.2 1.8-.91-.23-1.57-.89-2.29-1.62C10.34 13.38 8.98 12 6 12z" fill="#06B6D4"/>'
                . '</svg>',

            'webcrypto' => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true">'
                . '<path d="M12 2 4 5v6c0 5 3.4 9.4 8 11 4.6-1.6 8-6 8-11V5l-8-3z" fill="#0F9D58"/>'
                . '<rect x="8.5" y="10.5" width="7" height="6" rx="1.2" fill="#FFFFFF"/>'
                . '<path d="M10 10.5V9a2 2 0 0 1 4 0v1.5" fill="none" stroke="#FFFFFF" stroke-width="1.6"/>'
                . '<circle cx="12" cy="13.5" r="1" fill="#0F9D58"/>'
                . '</svg>',

            default => '<svg class="' . $cls . '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'
                . '<circle cx="12" cy="12" r="9"></circle>'
                . '<path d="m9 12 2 2 4-4"></path>'
                . '</svg>',
        };
    }

    /**
     * Map a skill or technology name to a brand_icon() key, or null when no icon matches.
     */
    function brand_icon_key_for_skill(string $skillName): ?string
    {
        $low = strtolower(trim($skillName));
        $map = [
            'photoshop' => 'photoshop', 'illustrator' => 'illustrator', 'after effect' => 'aftereffects',
            'premiere' => 'premiere', 'capcut' => 'capcut', 'canva' => 'canva', 'sketchup' => 'sketchup',
            'blender' => 'blender', 'office' => 'msoffice', 'tailwind' => 'tailwind', 'html' => 'html',
            'css' => 'css', 'javascript' => 'javascript', 'php' => 'php', 'laravel' => 'laravel',
            'wordpress' => 'wordpress', 'mysql' => 'mysql', 'python' => 'python', 'c++' => 'cpp', 'cpp' => 'cpp',
            'visual studio code' => 'vscode', 'vs code' => 'vscode', 'visual studio' => 'visualstudio',
            'github' => 'github', 'git' => 'git', 'web crypto' => 'webcrypto',
        ];
        if ($low === 'js') {
            return 'javascript';
        }
        foreach ($map as $needle => $key) {
            if (str_contains($low, $needle)) {
                return $key;
            }
        }
        return null;
    }

    function brand_icon_for_skill(string $skillName, string $class = 'brand-svg-icon'): string
    {
        return brand_icon(brand_icon_key_for_skill($skillName) ?? 'default', $class);
    }

    function brand_icon_for_issuer(string $issuer, string $class = 'brand-svg-icon'): string
    {
        $low = strtolower($issuer);
        if (str_contains($low, 'google')) {
            return brand_icon('google', $class);
        }
        if (str_contains($low, 'revou')) {
            return brand_icon('revou', $class);
        }
        if (str_contains($low, 'uipath') || str_contains($low, 'indosat') || str_contains($low, 'ioh') || str_contains($low, 'one indonesia')) {
            return brand_icon('uipath', $class);
        }
        if (str_contains($low, 'uhamka') || str_contains($low, 'hamka')) {
            return brand_icon('uhamka', $class);
        }
        return brand_icon('default', $class);
    }

    function brand_icon_for_category(string $category, string $class = 'brand-svg-icon'): string
    {
        $low = strtolower($category);
        if (str_contains($low, 'web')) {
            return brand_icon('website', $class);
        }
        if (str_contains($low, 'pack')) {
            return brand_icon('packaging', $class);
        }
        if (str_contains($low, 'video')) {
            return brand_icon('video', $class);
        }
        return brand_icon('website', $class);
    }
}

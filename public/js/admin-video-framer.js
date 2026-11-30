(function () {
    'use strict';

    // shortcut: uses native browser Canvas + MediaRecorder (real-time 1x video duration, 0 server load); upgrade to server-side FFmpeg worker if batch multi-minute 4K rendering is ever needed
    const modalEl = document.getElementById('videoFrameModal');
    const canvas = document.getElementById('vf-canvas');
    if (!modalEl || !canvas) return;

    const cfg = window.ADMIN_VIDEO_FRAMER_CONFIG || {};
    const STORE_NAME = cfg.storeName || 'Java Computer Seller';
    const STORE_LOGO = cfg.storeLogo || null;
    const STORE_WA = cfg.storeWa || '6281234567890';
    const STORE_ADDRESS = cfg.storeAddress || '';
    const THEMES = cfg.themes || {};

    const els = {
        supportError: document.getElementById('vf-support-error'),
        videoInput: document.getElementById('vf-video-input'),
        aspectSelect: document.getElementById('vf-aspect-select'),
        qualitySelect: document.getElementById('vf-quality-select'),
        fitSelect: document.getElementById('vf-fit-select'),
        styleSelect: document.getElementById('vf-style-select'),
        themeSelect: document.getElementById('vf-theme-select'),
        customFrameWrap: document.getElementById('vf-custom-frame-wrap'),
        customFrameInput: document.getElementById('vf-custom-frame-input'),
        clearCustomFrame: document.getElementById('vf-clear-custom-frame'),
        thumbMode: document.getElementById('vf-thumb-mode'),
        thumbDuration: document.getElementById('vf-thumb-duration'),
        thumbTimeWrap: document.getElementById('vf-thumb-time-wrap'),
        thumbTimeRange: document.getElementById('vf-thumb-time-range'),
        thumbTimeLabel: document.getElementById('vf-thumb-time-label'),
        thumbUseCurrent: document.getElementById('vf-thumb-use-current'),
        thumbImageWrap: document.getElementById('vf-thumb-image-wrap'),
        thumbImageInput: document.getElementById('vf-thumb-image-input'),
        clearThumbImage: document.getElementById('vf-clear-thumb-image'),
        thumbActions: document.getElementById('vf-thumb-actions'),
        downloadThumbBtn: document.getElementById('vf-download-thumb-btn'),
        productPreset: document.getElementById('vf-product-preset'),
        badgeText: document.getElementById('vf-badge-text'),
        titleText: document.getElementById('vf-title-text'),
        footerText: document.getElementById('vf-footer-text'),
        includeAudio: document.getElementById('vf-include-audio'),
        previewToggle: document.getElementById('vf-preview-toggle'),
        formatBadge: document.getElementById('vf-format-badge'),
        videoMeta: document.getElementById('vf-video-meta'),
        durationWarn: document.getElementById('vf-duration-warn'),
        progressWrap: document.getElementById('vf-progress-wrap'),
        progressBar: document.getElementById('vf-progress-bar'),
        progressPct: document.getElementById('vf-progress-pct'),
        progressDetail: document.getElementById('vf-progress-detail'),
        resultWrap: document.getElementById('vf-result-wrap'),
        resultMeta: document.getElementById('vf-result-meta'),
        resultVideo: document.getElementById('vf-result-video'),
        downloadBtn: document.getElementById('vf-download-btn'),
        shareBtn: document.getElementById('vf-share-btn'),
        renderBtn: document.getElementById('vf-render-btn'),
        cancelBtn: document.getElementById('vf-cancel-btn'),
        resetBtn: document.getElementById('vf-reset-btn'),
    };

    const ctx = canvas.getContext('2d');
    const previewVideo = document.createElement('video');
    previewVideo.playsInline = true;
    previewVideo.preload = 'auto';
    previewVideo.loop = true;

    let currentVideoFile = null;
    let videoObjectUrl = null;
    let videoFileName = 'video';
    let videoDuration = 0;
    let videoNaturalW = 0;
    let videoNaturalH = 0;
    let customFrameUrl = null;
    let customFrameImg = null;
    let customThumbUrl = null;
    let customThumbImg = null;
    let logoImg = null;
    let outputObjectUrl = null;
    let outputBlob = null;
    let outputFileName = 'framed-video.mp4';

    let previewRafId = null;
    let isRendering = false;
    let cancelRequested = false;
    let activeRecorder = null;
    let activeExportVideo = null;
    let activeAudioCtx = null;
    let activeVideoEncoder = null;
    let activeAudioEncoder = null;
    let stopActiveWorkerTimer = null;
    let cancelWaiters = [];
    let activeStreams = [];

    const DEFAULT_THEME = {
        canvasBg: '#FCF9F3',
        frameBorder: '#111111',
        shadowHex: '#111111',
        headerBg: '#F3ECE1',
        headerText: '#1A1A1A',
        headerSubText: '#57534E',
        headerSub: 'PUSAT KOMPUTER, LAPTOP & HARDWARE RESMI',
        stripBg: '#E5AC67',
        stripText: '#1A1A1A',
        brandColor: '#825514',
        titleColor: '#1A1A1A',
        promoBg: '#22C55E',
        promoText: '#1A1A1A',
        footerBg: '#F3ECE1',
        waColor: '#15803D',
    };

    function pickSupportedMimeType() {
        if (typeof window.MediaRecorder === 'undefined' || typeof canvas.captureStream !== 'function') {
            return null;
        }
        const candidates = [
            { mimeType: 'video/mp4;codecs=avc1.42E01E,mp4a.40.2', ext: 'mp4', label: 'MP4 (H.264)' },
            { mimeType: 'video/mp4;codecs=avc1.42E01E', ext: 'mp4', label: 'MP4 (H.264)' },
            { mimeType: 'video/mp4', ext: 'mp4', label: 'MP4' },
            { mimeType: 'video/webm;codecs=vp9,opus', ext: 'webm', label: 'WebM (VP9)' },
            { mimeType: 'video/webm;codecs=vp8,opus', ext: 'webm', label: 'WebM (VP8)' },
            { mimeType: 'video/webm', ext: 'webm', label: 'WebM' },
        ];
        for (const item of candidates) {
            try {
                if (typeof MediaRecorder.isTypeSupported === 'function' && MediaRecorder.isTypeSupported(item.mimeType)) {
                    return item;
                }
            } catch (e) {}
        }
        return { mimeType: '', ext: 'webm', label: 'WebM (Default)' };
    }

    function canUseWebCodecsMp4() {
        return Boolean(
            typeof window.VideoEncoder === 'function' &&
            typeof window.VideoFrame === 'function' &&
            window.Mp4Muxer &&
            typeof window.Mp4Muxer.Muxer === 'function' &&
            typeof window.Mp4Muxer.ArrayBufferTarget === 'function'
        );
    }

    const supportedFormat = pickSupportedMimeType();
    const hasWebCodecsMp4 = canUseWebCodecsMp4();
    const hasAnyExportEngine = hasWebCodecsMp4 || Boolean(supportedFormat);

    if (!hasAnyExportEngine) {
        els.supportError?.classList.remove('d-none');
        if (els.formatBadge) els.formatBadge.textContent = 'Browser Tidak Mendukung';
    } else if (els.formatBadge) {
        els.formatBadge.textContent = hasWebCodecsMp4
            ? 'Output: .MP4 (H.264 FastStart)'
            : `Output: .${supportedFormat.ext.toUpperCase()} (${supportedFormat.label})`;
    }

    if (STORE_LOGO) {
        const img = new Image();
        img.onload = () => {
            logoImg = img;
            if (!isRendering) drawCurrentPreview();
        };
        img.src = STORE_LOGO;
    }

    function getTheme() {
        const key = els.themeSelect?.value || 'default';
        return THEMES[key] || THEMES.default || DEFAULT_THEME;
    }

    function toEven(num) {
        return Math.max(2, Math.round(num / 2) * 2);
    }

    function computeCanvasSize() {
        const aspect = els.aspectSelect?.value || '9:16';
        const q = parseInt(els.qualitySelect?.value || '720', 10) >= 1080 ? 1080 : 720;

        if (aspect === '1:1') {
            const side = q === 1080 ? 1080 : 720;
            return { w: side, h: side };
        }
        if (aspect === '16:9') {
            return q === 1080 ? { w: 1920, h: 1080 } : { w: 1280, h: 720 };
        }
        if (aspect === 'original' && videoNaturalW > 0 && videoNaturalH > 0) {
            const shortSide = Math.min(videoNaturalW, videoNaturalH);
            const scale = shortSide > q ? q / shortSide : 1;
            let w = toEven(videoNaturalW * scale);
            let h = toEven(videoNaturalH * scale);
            const maxLong = q === 1080 ? 1920 : 1280;
            if (Math.max(w, h) > maxLong) {
                const s2 = maxLong / Math.max(w, h);
                w = toEven(w * s2);
                h = toEven(h * s2);
            }
            return { w, h };
        }
        return q === 1080 ? { w: 1080, h: 1920 } : { w: 720, h: 1280 };
    }

    function syncCanvasDimensions() {
        const { w, h } = computeCanvasSize();
        if (canvas.width !== w || canvas.height !== h) {
            canvas.width = w;
            canvas.height = h;
        }
        canvas.style.aspectRatio = `${w} / ${h}`;
        canvas.style.maxWidth = w > h ? '100%' : (w === h ? '350px' : '300px');
        return { w, h };
    }

    function fitTextFont(context, text, template, maxW, startPx, minPx) {
        let size = startPx;
        while (size > minPx) {
            context.font = template.replace('{size}', String(Math.round(size)));
            if (context.measureText(text).width <= maxW) break;
            size -= 1.5;
        }
        context.font = template.replace('{size}', String(Math.round(size)));
        return size;
    }

    function getMediaDimensions(mediaEl) {
        if (!mediaEl) return null;
        if (typeof HTMLVideoElement !== 'undefined' && mediaEl instanceof HTMLVideoElement) {
            return mediaEl.readyState >= 2 && mediaEl.videoWidth > 0 && mediaEl.videoHeight > 0
                ? { w: mediaEl.videoWidth, h: mediaEl.videoHeight }
                : null;
        }
        const w = mediaEl.naturalWidth || mediaEl.width || 0;
        const h = mediaEl.naturalHeight || mediaEl.height || 0;
        return w > 0 && h > 0 ? { w, h } : null;
    }

    function drawVideoIntoRect(context, mediaEl, rect, fitMode, bgFill) {
        context.save();
        context.beginPath();
        context.rect(rect.x, rect.y, rect.w, rect.h);
        context.clip();

        context.fillStyle = bgFill;
        context.fillRect(rect.x, rect.y, rect.w, rect.h);

        const dims = getMediaDimensions(mediaEl);
        if (dims) {
            const vw = dims.w;
            const vh = dims.h;
            const scale = fitMode === 'cover'
                ? Math.max(rect.w / vw, rect.h / vh)
                : Math.min(rect.w / vw, rect.h / vh);
            const dw = vw * scale;
            const dh = vh * scale;
            const dx = rect.x + (rect.w - dw) / 2;
            const dy = rect.y + (rect.h - dh) / 2;
            context.drawImage(mediaEl, dx, dy, dw, dh);
        } else {
            const u = Math.min(rect.w, rect.h);
            context.fillStyle = '#F3ECE1';
            context.fillRect(rect.x, rect.y, rect.w, rect.h);
            context.setLineDash([10, 8]);
            context.lineWidth = 3;
            context.strokeStyle = '#B87834';
            context.strokeRect(rect.x + 16, rect.y + 16, rect.w - 32, rect.h - 32);
            context.setLineDash([]);

            const boxW = Math.min(rect.w - 40, Math.round(u * 0.78));
            const boxH = Math.max(36, Math.round(u * 0.1));
            const bx = rect.x + (rect.w - boxW) / 2;
            const by = rect.y + (rect.h - boxH) / 2 - 12;
            context.fillStyle = '#1A1A1A';
            context.fillRect(bx, by, boxW, boxH);
            context.fillStyle = '#E5AC67';
            fitTextFont(context, '[ PILIH FILE VIDEO LOKAL ]', "bold {size}px 'JetBrains Mono', monospace", boxW - 20, Math.round(u * 0.042), 12);
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText('[ PILIH FILE VIDEO LOKAL ]', rect.x + rect.w / 2, by + boxH / 2 + 1, boxW - 16);
            context.textBaseline = 'alphabetic';
        }
        context.restore();
    }

    function drawLogoBox(context, x, y, size) {
        context.fillStyle = logoImg ? '#FFFFFF' : '#B87834';
        context.fillRect(x, y, size, size);
        context.lineWidth = Math.max(2, Math.round(size * 0.045));
        context.strokeStyle = '#111111';
        context.strokeRect(x, y, size, size);

        if (logoImg && logoImg.naturalWidth > 0) {
            const pad = Math.max(4, Math.round(size * 0.1));
            const maxW = size - pad * 2;
            const maxH = size - pad * 2;
            const s = Math.min(maxW / logoImg.naturalWidth, maxH / logoImg.naturalHeight);
            const dw = logoImg.naturalWidth * s;
            const dh = logoImg.naturalHeight * s;
            context.drawImage(logoImg, x + (size - dw) / 2, y + (size - dh) / 2, dw, dh);
        } else {
            context.fillStyle = '#FFFFFF';
            context.font = `bold ${Math.round(size * 0.44)}px 'Space Grotesk', sans-serif`;
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText('JC', x + size / 2, y + size / 2 + 1);
            context.textBaseline = 'alphabetic';
        }
    }

    function drawBrutalBox(context, x, y, w, h, fill, shadowColor, shadowOff, borderW) {
        if (shadowOff > 0) {
            context.fillStyle = shadowColor;
            context.fillRect(x + shadowOff, y + shadowOff, w, h);
        }
        context.fillStyle = fill;
        context.fillRect(x, y, w, h);
        context.lineWidth = borderW;
        context.strokeStyle = '#111111';
        context.strokeRect(x, y, w, h);
    }

    function drawVideoFrame(context, videoEl) {
        const W = canvas.width;
        const H = canvas.height;
        const u = Math.min(W, H);
        const theme = getTheme();
        const style = els.styleSelect?.value || 'full';
        const fitMode = els.fitSelect?.value || 'contain';
        const badgeStr = (els.badgeText?.value || '').trim();
        const titleStr = (els.titleText?.value || '').trim();
        const footerStr = (els.footerText?.value || '').trim();
        const borderW = Math.max(3, Math.round(u * 0.0055));
        const shadowOff = Math.max(4, Math.round(u * 0.009));
        const shadowHex = theme.shadowHex || '#111111';

        context.fillStyle = theme.canvasBg || '#FCF9F3';
        context.fillRect(0, 0, W, H);

        if (style === 'custom_png') {
            drawVideoIntoRect(context, videoEl, { x: 0, y: 0, w: W, h: H }, fitMode, '#111111');
            if (customFrameImg && customFrameImg.naturalWidth > 0) {
                context.drawImage(customFrameImg, 0, 0, W, H);
            }
            drawCompactOverlayTexts(context, W, H, u, theme, badgeStr, titleStr, footerStr, borderW, shadowHex);
            return;
        }

        if (style === 'minimal') {
            const pad = Math.max(12, Math.round(u * 0.024));
            context.lineWidth = Math.max(4, Math.round(u * 0.008));
            context.strokeStyle = theme.frameBorder || '#111111';
            context.strokeRect(pad / 2, pad / 2, W - pad, H - pad);

            const vRect = { x: pad, y: pad, w: W - pad * 2, h: H - pad * 2 };
            drawVideoIntoRect(context, videoEl, vRect, fitMode, '#141414');
            context.lineWidth = borderW;
            context.strokeStyle = '#111111';
            context.strokeRect(vRect.x, vRect.y, vRect.w, vRect.h);

            // Top-left watermark pill
            const wmPad = Math.max(10, Math.round(u * 0.02));
            const logoSz = Math.max(34, Math.round(u * 0.068));
            const wmX = vRect.x + wmPad;
            const wmY = vRect.y + wmPad;
            context.font = `bold ${Math.round(u * 0.028)}px 'Space Grotesk', sans-serif`;
            const nameW = Math.min(vRect.w * 0.45, context.measureText(STORE_NAME.toUpperCase()).width);
            const pillW = logoSz + nameW + wmPad * 1.4;
            drawBrutalBox(context, wmX, wmY, pillW, logoSz + 8, theme.headerBg || '#F3ECE1', shadowHex, 4, Math.max(2, borderW - 1));
            drawLogoBox(context, wmX + 4, wmY + 4, logoSz);
            context.fillStyle = theme.headerText || '#1A1A1A';
            context.textAlign = 'left';
            context.textBaseline = 'middle';
            fitTextFont(context, STORE_NAME.toUpperCase(), "bold {size}px 'Space Grotesk', sans-serif", nameW + 4, Math.round(u * 0.028), 11);
            context.fillText(STORE_NAME.toUpperCase(), wmX + logoSz + 12, wmY + (logoSz + 8) / 2 + 1, nameW + 4);
            context.textBaseline = 'alphabetic';

            // Top-right badge pill
            if (badgeStr) {
                context.font = `bold ${Math.round(u * 0.023)}px 'JetBrains Mono', monospace`;
                const bw = Math.min(vRect.w * 0.4, context.measureText(badgeStr.toUpperCase()).width + 24);
                const bh = Math.max(32, Math.round(u * 0.05));
                const bx = vRect.x + vRect.w - wmPad - bw;
                drawBrutalBox(context, bx, wmY + 4, bw, bh, theme.stripBg || '#E5AC67', shadowHex, 4, Math.max(2, borderW - 1));
                context.fillStyle = theme.stripText || '#1A1A1A';
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.fillText(badgeStr.toUpperCase(), bx + bw / 2, wmY + 4 + bh / 2 + 1, bw - 14);
                context.textBaseline = 'alphabetic';
            }

            // Bottom floating CTA bar
            if (titleStr || footerStr) {
                const barH = Math.round(u * (titleStr && footerStr ? 0.135 : 0.085));
                const barW = vRect.w - wmPad * 2;
                const barX = vRect.x + wmPad;
                const barY = vRect.y + vRect.h - wmPad - barH;
                drawBrutalBox(context, barX, barY, barW, barH, theme.footerBg || '#F3ECE1', shadowHex, 5, Math.max(2, borderW - 1));

                context.textAlign = 'left';
                context.textBaseline = 'middle';
                if (titleStr && footerStr) {
                    context.fillStyle = theme.headerText || '#1A1A1A';
                    fitTextFont(context, titleStr.toUpperCase(), "bold {size}px 'Space Grotesk', sans-serif", barW - 28, Math.round(u * 0.036), 13);
                    context.fillText(titleStr.toUpperCase(), barX + 14, barY + barH * 0.34, barW - 28);

                    context.fillStyle = theme.waColor || '#15803D';
                    fitTextFont(context, footerStr, "bold {size}px 'JetBrains Mono', monospace", barW - 28, Math.round(u * 0.026), 11);
                    context.fillText(footerStr, barX + 14, barY + barH * 0.72, barW - 28);
                } else {
                    const solo = titleStr ? titleStr.toUpperCase() : footerStr;
                    context.fillStyle = titleStr ? (theme.headerText || '#1A1A1A') : (theme.waColor || '#15803D');
                    fitTextFont(context, solo, "bold {size}px 'Space Grotesk', sans-serif", barW - 28, Math.round(u * 0.034), 12);
                    context.fillText(solo, barX + 14, barY + barH / 2 + 1, barW - 28);
                }
                context.textBaseline = 'alphabetic';
            }
            return;
        }

        // STYLE: full (Industrial Brutalist Promo Frame)
        const pad = Math.max(18, Math.round(u * 0.04));
        const gap = Math.max(12, Math.round(u * 0.022));
        const innerW = W - pad * 2;

        // Outer border
        context.lineWidth = Math.max(5, Math.round(u * 0.009));
        context.strokeStyle = theme.frameBorder || '#111111';
        context.strokeRect(pad * 0.45, pad * 0.45, W - pad * 0.9, H - pad * 0.9);

        // Header bar
        const headerH = Math.round(H * (H >= W ? 0.105 : 0.145));
        const headerY = pad;
        drawBrutalBox(context, pad, headerY, innerW, headerH, theme.headerBg || '#F3ECE1', shadowHex, shadowOff, borderW);

        const logoSz = Math.round(headerH * 0.72);
        const logoX = pad + Math.round((headerH - logoSz) / 2);
        const logoY = headerY + Math.round((headerH - logoSz) / 2);
        drawLogoBox(context, logoX, logoY, logoSz);

        // Optional badge pill on top-right of header
        let rightReserved = 16;
        if (badgeStr) {
            const bFontPx = Math.max(11, Math.round(u * 0.022));
            context.font = `bold ${bFontPx}px 'JetBrains Mono', monospace`;
            const pillW = Math.min(innerW * 0.36, context.measureText(badgeStr.toUpperCase()).width + 24);
            const pillH = Math.round(headerH * 0.48);
            const pillX = pad + innerW - pillW - 14;
            const pillY = headerY + Math.round((headerH - pillH) / 2);
            drawBrutalBox(context, pillX, pillY, pillW, pillH, theme.stripBg || '#E5AC67', '#111111', 3, 2);
            context.fillStyle = theme.stripText || '#1A1A1A';
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText(badgeStr.toUpperCase(), pillX + pillW / 2, pillY + pillH / 2 + 1, pillW - 12);
            context.textBaseline = 'alphabetic';
            rightReserved = pillW + 26;
        }

        const textX = logoX + logoSz + Math.max(12, Math.round(u * 0.02));
        const textMaxW = Math.max(80, innerW - (textX - pad) - rightReserved);
        context.textAlign = 'left';
        context.textBaseline = 'middle';
        context.fillStyle = theme.headerText || '#1A1A1A';
        fitTextFont(context, STORE_NAME.toUpperCase(), "bold {size}px 'Space Grotesk', sans-serif", textMaxW, Math.round(headerH * 0.34), 13);
        context.fillText(STORE_NAME.toUpperCase(), textX, headerY + headerH * 0.36, textMaxW);

        context.fillStyle = theme.headerSubText || '#57534E';
        const subLabel = theme.headerSub || 'PUSAT KOMPUTER, LAPTOP & HARDWARE RESMI';
        fitTextFont(context, subLabel, "bold {size}px 'JetBrains Mono', monospace", textMaxW, Math.round(headerH * 0.19), 9);
        context.fillText(subLabel, textX, headerY + headerH * 0.72, textMaxW);
        context.textBaseline = 'alphabetic';

        // Footer bar
        const footerH = Math.round(H * (H >= W ? 0.145 : 0.18));
        const footerY = H - pad - footerH;
        drawBrutalBox(context, pad, footerY, innerW, footerH, theme.footerBg || '#F3ECE1', shadowHex, shadowOff, borderW);

        // Top accent strip inside footer
        const accentH = Math.max(8, Math.round(footerH * 0.11));
        context.fillStyle = theme.stripBg || '#E5AC67';
        context.fillRect(pad + borderW / 2, footerY + borderW / 2, innerW - borderW, accentH);
        context.beginPath();
        context.moveTo(pad, footerY + accentH + borderW / 2);
        context.lineTo(pad + innerW, footerY + accentH + borderW / 2);
        context.lineWidth = Math.max(2, borderW - 1);
        context.strokeStyle = '#111111';
        context.stroke();

        const ftInnerTop = footerY + accentH + 6;
        const ftInnerH = footerH - accentH - 10;
        const ftPadX = Math.max(14, Math.round(u * 0.025));
        const ftTextMaxW = innerW - ftPadX * 2;
        context.textAlign = 'left';
        context.textBaseline = 'middle';

        const headlineText = (titleStr || STORE_NAME).toUpperCase();
        context.fillStyle = theme.headerText || '#1A1A1A';
        fitTextFont(context, headlineText, "bold {size}px 'Space Grotesk', sans-serif", ftTextMaxW, Math.round(ftInnerH * 0.34), 14);
        context.fillText(headlineText, pad + ftPadX, ftInnerTop + ftInnerH * 0.28, ftTextMaxW);

        const ctaText = footerStr || `Order & Konsultasi WA: +${STORE_WA}`;
        context.fillStyle = theme.waColor || '#15803D';
        fitTextFont(context, ctaText, "bold {size}px 'JetBrains Mono', monospace", ftTextMaxW, Math.round(ftInnerH * 0.24), 11);
        context.fillText(ctaText, pad + ftPadX, ftInnerTop + ftInnerH * 0.63, ftTextMaxW);

        if (STORE_ADDRESS) {
            context.fillStyle = '#57534E';
            fitTextFont(context, STORE_ADDRESS, "600 {size}px 'Work Sans', sans-serif", ftTextMaxW, Math.round(ftInnerH * 0.16), 9);
            context.fillText(STORE_ADDRESS, pad + ftPadX, ftInnerTop + ftInnerH * 0.88, ftTextMaxW);
        }
        context.textBaseline = 'alphabetic';

        // Center Video Slot
        const videoY = headerY + headerH + gap;
        const videoH = Math.max(120, footerY - gap - videoY);
        const vRect = { x: pad, y: videoY, w: innerW, h: videoH };
        context.fillStyle = shadowHex;
        context.fillRect(vRect.x + shadowOff, vRect.y + shadowOff, vRect.w, vRect.h);
        drawVideoIntoRect(context, videoEl, vRect, fitMode, '#141414');
        context.lineWidth = borderW;
        context.strokeStyle = '#111111';
        context.strokeRect(vRect.x, vRect.y, vRect.w, vRect.h);
    }

    function drawCompactOverlayTexts(context, W, H, u, theme, badgeStr, titleStr, footerStr, borderW, shadowHex) {
        const pad = Math.max(16, Math.round(u * 0.03));
        if (badgeStr) {
            context.font = `bold ${Math.round(u * 0.025)}px 'JetBrains Mono', monospace`;
            const bw = Math.min(W - pad * 2, context.measureText(badgeStr.toUpperCase()).width + 26);
            const bh = Math.max(32, Math.round(u * 0.052));
            drawBrutalBox(context, pad, pad, bw, bh, theme.stripBg || '#E5AC67', shadowHex, 4, Math.max(2, borderW - 1));
            context.fillStyle = theme.stripText || '#1A1A1A';
            context.textAlign = 'center';
            context.textBaseline = 'middle';
            context.fillText(badgeStr.toUpperCase(), pad + bw / 2, pad + bh / 2 + 1, bw - 14);
            context.textBaseline = 'alphabetic';
        }
        if (titleStr || footerStr) {
            const barH = Math.round(u * (titleStr && footerStr ? 0.12 : 0.075));
            const barW = W - pad * 2;
            const barY = H - pad - barH;
            drawBrutalBox(context, pad, barY, barW, barH, theme.footerBg || '#F3ECE1', shadowHex, 4, Math.max(2, borderW - 1));
            context.textAlign = 'left';
            context.textBaseline = 'middle';
            if (titleStr && footerStr) {
                context.fillStyle = theme.headerText || '#1A1A1A';
                fitTextFont(context, titleStr.toUpperCase(), "bold {size}px 'Space Grotesk', sans-serif", barW - 24, Math.round(u * 0.034), 12);
                context.fillText(titleStr.toUpperCase(), pad + 12, barY + barH * 0.34, barW - 24);
                context.fillStyle = theme.waColor || '#15803D';
                fitTextFont(context, footerStr, "bold {size}px 'JetBrains Mono', monospace", barW - 24, Math.round(u * 0.024), 10);
                context.fillText(footerStr, pad + 12, barY + barH * 0.72, barW - 24);
            } else {
                const text = titleStr ? titleStr.toUpperCase() : footerStr;
                context.fillStyle = titleStr ? (theme.headerText || '#1A1A1A') : (theme.waColor || '#15803D');
                fitTextFont(context, text, "bold {size}px 'Space Grotesk', sans-serif", barW - 24, Math.round(u * 0.032), 12);
                context.fillText(text, pad + 12, barY + barH / 2 + 1, barW - 24);
            }
            context.textBaseline = 'alphabetic';
        }
    }

    function drawCurrentPreview() {
        syncCanvasDimensions();
        if ((previewVideo.paused || !videoObjectUrl) && !isRendering && els.thumbMode?.value === 'custom_image' && customThumbImg) {
            drawVideoFrame(ctx, customThumbImg);
            return;
        }
        drawVideoFrame(ctx, videoObjectUrl ? previewVideo : null);
    }

    function syncThumbControlsUI() {
        const mode = els.thumbMode?.value || 'none';
        els.thumbTimeWrap?.classList.toggle('d-none', mode !== 'video_time');
        els.thumbImageWrap?.classList.toggle('d-none', mode !== 'custom_image');
        els.thumbActions?.classList.toggle('d-none', mode === 'none');
        if (els.thumbDuration) {
            els.thumbDuration.disabled = isRendering || mode === 'none';
        }
        if (els.thumbTimeRange) {
            els.thumbTimeRange.disabled = isRendering || !videoObjectUrl;
        }
        if (els.thumbUseCurrent) {
            els.thumbUseCurrent.disabled = isRendering || !videoObjectUrl;
        }
        if (els.downloadThumbBtn) {
            const noVideoSrc = mode === 'video_time' && !videoObjectUrl;
            const noImgSrc = mode === 'custom_image' && !customThumbImg;
            els.downloadThumbBtn.disabled = isRendering || mode === 'none' || noVideoSrc || noImgSrc;
        }
    }

    function stopPreviewPlayback() {
        if (previewRafId) {
            cancelAnimationFrame(previewRafId);
            previewRafId = null;
        }
        if (!previewVideo.paused) {
            previewVideo.pause();
        }
        if (els.previewToggle) {
            els.previewToggle.textContent = 'Putar Pratinjau';
        }
    }

    function startPreviewLoop() {
        if (isRendering || previewVideo.paused) return;
        drawVideoFrame(ctx, previewVideo);
        previewRafId = requestAnimationFrame(startPreviewLoop);
    }

    function createWorkerInterval(callback, intervalMs) {
        let worker = null;
        let blobUrl = null;
        let fallbackId = null;
        try {
            const blob = new Blob([
                'let t=null;self.onmessage=function(e){if(t){clearInterval(t);t=null;}if(e.data>0){t=setInterval(function(){self.postMessage(0);},e.data);}};',
            ], { type: 'application/javascript' });
            blobUrl = URL.createObjectURL(blob);
            worker = new Worker(blobUrl);
            worker.onmessage = () => callback();
            worker.postMessage(intervalMs);
        } catch (e) {
            fallbackId = setInterval(callback, intervalMs);
        }
        return function stopTimer() {
            if (worker) {
                try { worker.postMessage(0); worker.terminate(); } catch (e) {}
                worker = null;
            }
            if (blobUrl) {
                URL.revokeObjectURL(blobUrl);
                blobUrl = null;
            }
            if (fallbackId) {
                clearInterval(fallbackId);
                fallbackId = null;
            }
        };
    }

    function waitForVideoPlaybackEnd(videoEl) {
        return new Promise((resolve) => {
            if (!videoEl || videoEl.ended || cancelRequested) {
                resolve();
                return;
            }
            const done = () => {
                videoEl.removeEventListener('ended', done);
                resolve();
            };
            cancelWaiters.push(done);
            videoEl.addEventListener('ended', done, { once: true });
        });
    }

    function setControlsLocked(locked) {
        [
            els.videoInput,
            els.aspectSelect,
            els.qualitySelect,
            els.fitSelect,
            els.styleSelect,
            els.themeSelect,
            els.customFrameInput,
            els.clearCustomFrame,
            els.thumbMode,
            els.thumbDuration,
            els.thumbTimeRange,
            els.thumbUseCurrent,
            els.thumbImageInput,
            els.clearThumbImage,
            els.downloadThumbBtn,
            els.productPreset,
            els.badgeText,
            els.titleText,
            els.footerText,
            els.includeAudio,
            els.previewToggle,
            els.resetBtn,
        ].forEach((el) => {
            if (el) el.disabled = locked;
        });
        if (!locked) {
            syncThumbControlsUI();
        }
        if (els.renderBtn) {
            els.renderBtn.disabled = locked || !videoObjectUrl || !hasAnyExportEngine;
            els.renderBtn.textContent = locked ? 'Sedang Memproses Video...' : 'Proses & Buat Video Berbingkai';
        }
        els.cancelBtn?.classList.toggle('d-none', !locked);
    }

    function cleanupExportResources() {
        if (stopActiveWorkerTimer) {
            stopActiveWorkerTimer();
            stopActiveWorkerTimer = null;
        }
        if (cancelWaiters.length) {
            const waiters = cancelWaiters.slice();
            cancelWaiters = [];
            waiters.forEach((fn) => {
                try { fn(); } catch (e) {}
            });
        }
        if (activeVideoEncoder) {
            try {
                if (activeVideoEncoder.state !== 'closed') {
                    activeVideoEncoder.close();
                }
            } catch (e) {}
            activeVideoEncoder = null;
        }
        if (activeAudioEncoder) {
            try {
                if (activeAudioEncoder.state !== 'closed') {
                    activeAudioEncoder.close();
                }
            } catch (e) {}
            activeAudioEncoder = null;
        }
        if (activeExportVideo) {
            try {
                activeExportVideo.pause();
                activeExportVideo.removeAttribute('src');
                activeExportVideo.load();
            } catch (e) {}
            activeExportVideo = null;
        }
        activeStreams.forEach((stream) => {
            try {
                stream.getTracks().forEach((t) => t.stop());
            } catch (e) {}
        });
        activeStreams = [];
        if (activeAudioCtx) {
            try {
                activeAudioCtx.close();
            } catch (e) {}
            activeAudioCtx = null;
        }
        activeRecorder = null;
    }

    function cancelExport() {
        if (!isRendering) return;
        cancelRequested = true;
        if (activeRecorder && activeRecorder.state !== 'inactive') {
            try {
                activeRecorder.stop();
            } catch (e) {}
        }
        cleanupExportResources();
        isRendering = false;
        els.progressWrap?.classList.add('d-none');
        setControlsLocked(false);
        drawCurrentPreview();
    }

    function presentExportResult(blob, finalExt, isFastStart) {
        if (!blob || blob.size === 0 || cancelRequested) return;
        outputBlob = blob;
        if (outputObjectUrl) URL.revokeObjectURL(outputObjectUrl);
        outputObjectUrl = URL.createObjectURL(outputBlob);

        const safeBase = videoFileName.replace(/\.[^.]+$/, '').replace(/[^a-zA-Z0-9_-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40) || 'video';
        const themeKey = els.themeSelect?.value || 'default';
        outputFileName = `framed-${safeBase}-${themeKey}.${finalExt}`;

        const mb = (outputBlob.size / (1024 * 1024)).toFixed(2);
        const labelPrefix = isFastStart ? `${finalExt.toUpperCase()} FastStart` : finalExt.toUpperCase();

        if (els.resultMeta) {
            els.resultMeta.textContent = `${labelPrefix} • ${mb} MB • ${canvas.width}x${canvas.height}`;
        }
        if (els.resultVideo) {
            els.resultVideo.onloadedmetadata = () => {
                if (!els.resultMeta) return;
                const d = els.resultVideo.duration;
                const durLabel = Number.isFinite(d) && d > 0 ? `${d.toFixed(1)} dtk • ` : '';
                els.resultMeta.textContent = `${labelPrefix} • ${durLabel}${mb} MB • ${canvas.width}x${canvas.height}`;
            };
            els.resultVideo.src = outputObjectUrl;
            els.resultVideo.load();
        }
        if (els.downloadBtn) {
            els.downloadBtn.href = outputObjectUrl;
            els.downloadBtn.download = outputFileName;
            els.downloadBtn.textContent = `Unduh Video (.${finalExt.toUpperCase()})`;
        }
        if (els.shareBtn) {
            els.shareBtn.classList.toggle('d-none', !navigator.share);
        }
        els.resultWrap?.classList.remove('d-none');
    }

    async function findSupportedH264Config(width, height, bitrate, framerate) {
        const codecs = [
            'avc1.640028',
            'avc1.4d0028',
            'avc1.420028',
            'avc1.64002a',
            'avc1.42001f',
        ];
        for (const codec of codecs) {
            try {
                const candidate = { codec, width, height, bitrate, framerate };
                const res = await VideoEncoder.isConfigSupported(candidate);
                if (res && res.supported) {
                    return res.config || candidate;
                }
            } catch (e) {}
        }
        return null;
    }

    function seekVideoTo(videoEl, timeSec) {
        return new Promise((resolve) => {
            if (!videoEl) return resolve();
            const target = Math.max(0, timeSec);
            if (videoEl.readyState >= 2 && Math.abs((videoEl.currentTime || 0) - target) < 0.02) {
                return resolve();
            }
            let settled = false;
            const finish = () => {
                if (settled) return;
                settled = true;
                videoEl.removeEventListener('seeked', finish);
                resolve();
            };
            const timer = setTimeout(finish, 1500);
            videoEl.addEventListener('seeked', () => {
                clearTimeout(timer);
                finish();
            }, { once: true });
            try {
                videoEl.currentTime = target;
            } catch (e) {
                clearTimeout(timer);
                finish();
            }
        });
    }

    async function resolveThumbnailSource(expVideo, totalDur) {
        const mode = els.thumbMode?.value || 'none';
        if (mode === 'custom_image' && customThumbImg && customThumbImg.naturalWidth > 0) {
            return customThumbImg;
        }
        if (mode === 'video_time' && expVideo) {
            const targetSec = Math.min(
                Math.max(0, parseFloat(els.thumbTimeRange?.value || '0') || 0),
                Math.max(0, totalDur - 0.05)
            );
            await seekVideoTo(expVideo, targetSec);
            const snap = document.createElement('canvas');
            snap.width = expVideo.videoWidth || canvas.width;
            snap.height = expVideo.videoHeight || canvas.height;
            snap.getContext('2d').drawImage(expVideo, 0, 0, snap.width, snap.height);
            await seekVideoTo(expVideo, 0);
            return snap;
        }
        if (expVideo) {
            await seekVideoTo(expVideo, 0);
        }
        return null;
    }

    async function decodeAndResampleAudio(file, maxDurationSec, introDelaySec = 0) {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!file || !AudioCtx || typeof window.AudioEncoder !== 'function') {
            return null;
        }
        let decodeCtx = null;
        try {
            const rawBuf = await file.arrayBuffer();
            decodeCtx = new AudioCtx();
            const decodedBuf = await decodeCtx.decodeAudioData(rawBuf.slice(0));
            if (!decodedBuf || !decodedBuf.duration || decodedBuf.numberOfChannels < 1) {
                return null;
            }
            const targetSampleRate = 48000;
            const numChannels = Math.min(2, Math.max(1, decodedBuf.numberOfChannels));
            const targetDuration = Math.min(decodedBuf.duration, maxDurationSec > 0 ? maxDurationSec : decodedBuf.duration);
            const delaySec = Math.max(0, Number(introDelaySec) || 0);
            const totalAudioSec = delaySec + targetDuration;
            const targetFrames = Math.max(1, Math.ceil(totalAudioSec * targetSampleRate));

            const offlineCtx = new OfflineAudioContext(numChannels, targetFrames, targetSampleRate);
            const src = offlineCtx.createBufferSource();
            src.buffer = decodedBuf;
            src.connect(offlineCtx.destination);
            src.start(delaySec);
            const rendered = await offlineCtx.startRendering();

            const audioCfg = {
                codec: 'mp4a.40.2',
                sampleRate: targetSampleRate,
                numberOfChannels: numChannels,
                bitrate: 128000,
            };
            const support = await AudioEncoder.isConfigSupported(audioCfg);
            if (!support || !support.supported) {
                return null;
            }
            return {
                audioBuffer: rendered,
                encoderConfig: support.config || audioCfg,
                sampleRate: targetSampleRate,
                numberOfChannels: numChannels,
            };
        } catch (e) {
            return null;
        } finally {
            if (decodeCtx) {
                try { await decodeCtx.close(); } catch (e) {}
            }
        }
    }

    async function exportWithWebCodecsMp4(expVideo, totalDur) {
        if (!canUseWebCodecsMp4()) return false;

        const FPS = 30;
        const q = parseInt(els.qualitySelect?.value || '720', 10);
        const bitrate = q >= 1080 ? 6000000 : 3500000;
        const videoConfig = await findSupportedH264Config(canvas.width, canvas.height, bitrate, FPS);
        if (!videoConfig) return false;
        if (cancelRequested) return true;

        const thumbSource = await resolveThumbnailSource(expVideo, totalDur);
        if (cancelRequested) return true;

        const rawHoldSec = thumbSource ? Math.max(0, parseFloat(els.thumbDuration?.value || '0') || 0) : 0;
        const introFrames = thumbSource && rawHoldSec > 0 ? Math.max(1, Math.round(rawHoldSec * FPS)) : 0;
        const introHoldSec = introFrames / FPS;
        const totalOutputDur = introHoldSec + totalDur;

        const wantAudio = Boolean(els.includeAudio?.checked);
        const audioPrepared = wantAudio && currentVideoFile
            ? await decodeAndResampleAudio(currentVideoFile, totalDur, introHoldSec)
            : null;
        if (cancelRequested) return true;

        let encoderError = null;
        const muxer = new window.Mp4Muxer.Muxer({
            target: new window.Mp4Muxer.ArrayBufferTarget(),
            video: {
                codec: 'avc',
                width: canvas.width,
                height: canvas.height,
                frameRate: FPS,
            },
            ...(audioPrepared ? {
                audio: {
                    codec: 'aac',
                    sampleRate: audioPrepared.sampleRate,
                    numberOfChannels: audioPrepared.numberOfChannels,
                },
            } : {}),
            fastStart: 'in-memory',
            firstTimestampBehavior: 'offset',
        });

        const videoEncoder = new VideoEncoder({
            output: (chunk, meta) => muxer.addVideoChunk(chunk, meta),
            error: (err) => { encoderError = err; },
        });
        activeVideoEncoder = videoEncoder;
        videoEncoder.configure(videoConfig);

        expVideo.muted = true;
        expVideo.currentTime = 0;

        const videoFrames = Math.max(1, Math.round(totalDur * FPS));
        const totalOutputFrames = introFrames + videoFrames;
        const frameDurUs = Math.round(1000000 / FPS);

        if (introFrames > 0) {
            drawVideoFrame(ctx, thumbSource);
            for (let i = 0; i < introFrames && !cancelRequested; i++) {
                if (encoderError) throw encoderError;
                if (videoEncoder.encodeQueueSize > 24) {
                    await new Promise((resolve) => setTimeout(resolve, 10));
                    i--;
                    continue;
                }
                const ts = Math.round((i * 1000000) / FPS);
                const ivf = new VideoFrame(canvas, { timestamp: ts, duration: frameDurUs });
                try {
                    videoEncoder.encode(ivf, { keyFrame: i === 0 });
                } finally {
                    ivf.close();
                }
            }
            if (cancelRequested) return true;
            drawVideoFrame(ctx, expVideo);
            const firstVidFrame = new VideoFrame(canvas, {
                timestamp: Math.round((introFrames * 1000000) / FPS),
                duration: frameDurUs,
            });
            try {
                videoEncoder.encode(firstVidFrame, { keyFrame: true });
            } finally {
                firstVidFrame.close();
            }
        } else {
            drawVideoFrame(ctx, thumbSource || expVideo);
            const firstFrame = new VideoFrame(canvas, { timestamp: 0, duration: frameDurUs });
            try {
                videoEncoder.encode(firstFrame, { keyFrame: true });
            } finally {
                firstFrame.close();
            }
        }

        let nextVideoIdx = 1;
        stopActiveWorkerTimer = createWorkerInterval(() => {
            if (cancelRequested || encoderError || !activeExportVideo) return;
            const curSec = expVideo.currentTime || 0;
            const targetIdx = Math.min(videoFrames - 1, Math.floor(curSec * FPS));
            if (nextVideoIdx <= targetIdx && videoEncoder.encodeQueueSize <= 24) {
                drawVideoFrame(ctx, expVideo);
                while (nextVideoIdx <= targetIdx && videoEncoder.encodeQueueSize <= 24) {
                    const globalIdx = introFrames + nextVideoIdx;
                    const ts = Math.round((globalIdx * 1000000) / FPS);
                    const forceInstantKeyframe = Boolean(thumbSource && introFrames === 0 && nextVideoIdx === 1);
                    const vf = new VideoFrame(canvas, { timestamp: ts, duration: frameDurUs });
                    try {
                        videoEncoder.encode(vf, { keyFrame: forceInstantKeyframe || nextVideoIdx % 60 === 0 });
                    } finally {
                        vf.close();
                    }
                    nextVideoIdx++;
                }
            }
            const encodedCount = introFrames + nextVideoIdx;
            const pct = Math.min(96, Math.round((encodedCount / totalOutputFrames) * 96));
            updateProgressUI(pct, introHoldSec + curSec, totalOutputDur);
        }, 16);

        await expVideo.play();
        await waitForVideoPlaybackEnd(expVideo);

        if (stopActiveWorkerTimer) {
            stopActiveWorkerTimer();
            stopActiveWorkerTimer = null;
        }
        if (encoderError) throw encoderError;
        if (cancelRequested) return true;

        drawVideoFrame(ctx, expVideo);
        while (nextVideoIdx < videoFrames && !cancelRequested) {
            if (encoderError) throw encoderError;
            if (videoEncoder.encodeQueueSize > 24) {
                await new Promise((resolve) => setTimeout(resolve, 10));
                continue;
            }
            const globalIdx = introFrames + nextVideoIdx;
            const ts = Math.round((globalIdx * 1000000) / FPS);
            const forceInstantKeyframe = Boolean(thumbSource && introFrames === 0 && nextVideoIdx === 1);
            const vf = new VideoFrame(canvas, { timestamp: ts, duration: frameDurUs });
            try {
                videoEncoder.encode(vf, { keyFrame: forceInstantKeyframe || nextVideoIdx % 60 === 0 });
            } finally {
                vf.close();
            }
            nextVideoIdx++;
        }

        await videoEncoder.flush();
        if (videoEncoder.state !== 'closed') videoEncoder.close();
        activeVideoEncoder = null;
        if (encoderError) throw encoderError;
        if (cancelRequested) return true;

        if (audioPrepared && audioPrepared.audioBuffer) {
            const audioBuffer = audioPrepared.audioBuffer;
            const numChannels = audioPrepared.numberOfChannels;
            const sampleRate = audioPrepared.sampleRate;
            const totalSamples = audioBuffer.length;
            const audioEncoder = new AudioEncoder({
                output: (chunk, meta) => muxer.addAudioChunk(chunk, meta),
                error: (err) => { encoderError = err; },
            });
            activeAudioEncoder = audioEncoder;
            audioEncoder.configure(audioPrepared.encoderConfig);

            const chunkFrames = 4096;
            for (let offset = 0; offset < totalSamples && !cancelRequested; offset += chunkFrames) {
                if (encoderError) throw encoderError;
                while (audioEncoder.encodeQueueSize > 20 && !cancelRequested) {
                    await new Promise((resolve) => setTimeout(resolve, 8));
                }
                if (cancelRequested) break;
                const frameCount = Math.min(chunkFrames, totalSamples - offset);
                const planar = new Float32Array(frameCount * numChannels);
                for (let ch = 0; ch < numChannels; ch++) {
                    const chData = audioBuffer.getChannelData(ch);
                    planar.set(chData.subarray(offset, offset + frameCount), ch * frameCount);
                }
                const audioData = new AudioData({
                    format: 'f32-planar',
                    sampleRate,
                    numberOfFrames: frameCount,
                    numberOfChannels: numChannels,
                    timestamp: Math.round((offset / sampleRate) * 1000000),
                    data: planar,
                });
                try {
                    audioEncoder.encode(audioData);
                } finally {
                    audioData.close();
                }
            }

            await audioEncoder.flush();
            if (audioEncoder.state !== 'closed') audioEncoder.close();
            activeAudioEncoder = null;
            if (encoderError) throw encoderError;
            if (cancelRequested) return true;
        }

        updateProgressUI(100, totalOutputDur, totalOutputDur);
        muxer.finalize();
        cleanupExportResources();

        const blob = new Blob([muxer.target.buffer], { type: 'video/mp4' });
        presentExportResult(blob, 'mp4', true);
        return true;
    }

    async function exportWithMediaRecorder(expVideo, totalDur) {
        if (!supportedFormat) {
            throw new Error('Browser ini belum mendukung MediaRecorder.');
        }

        const thumbSource = await resolveThumbnailSource(expVideo, totalDur);
        if (cancelRequested) return;
        const rawHoldSec = thumbSource ? Math.max(0, parseFloat(els.thumbDuration?.value || '0') || 0) : 0;

        expVideo.currentTime = 0;
        drawVideoFrame(ctx, thumbSource || expVideo);

        const canvasStream = canvas.captureStream(30);
        activeStreams.push(canvasStream);

        let recordStream = canvasStream;
        const wantAudio = Boolean(els.includeAudio?.checked);

        if (wantAudio) {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (AudioCtx) {
                try {
                    const audioCtx = new AudioCtx();
                    activeAudioCtx = audioCtx;
                    if (audioCtx.state === 'suspended') {
                        await audioCtx.resume();
                    }
                    const srcNode = audioCtx.createMediaElementSource(expVideo);
                    const destNode = audioCtx.createMediaStreamDestination();
                    srcNode.connect(destNode);
                    activeStreams.push(destNode.stream);
                    const audioTracks = destNode.stream.getAudioTracks();
                    if (audioTracks.length > 0) {
                        recordStream = new MediaStream([
                            ...canvasStream.getVideoTracks(),
                            ...audioTracks,
                        ]);
                    }
                } catch (audioErr) {
                    expVideo.muted = true;
                }
            } else {
                expVideo.muted = true;
            }
        } else {
            expVideo.muted = true;
        }

        const q = parseInt(els.qualitySelect?.value || '720', 10);
        const recorderOpts = {
            videoBitsPerSecond: q >= 1080 ? 6000000 : 3500000,
        };
        if (supportedFormat.mimeType) {
            recorderOpts.mimeType = supportedFormat.mimeType;
        }

        let recorder;
        try {
            recorder = new MediaRecorder(recordStream, recorderOpts);
        } catch (e) {
            recorder = new MediaRecorder(canvasStream, supportedFormat.mimeType ? { mimeType: supportedFormat.mimeType } : {});
        }
        activeRecorder = recorder;

        const chunks = [];
        recorder.ondataavailable = (ev) => {
            if (ev.data && ev.data.size > 0) {
                chunks.push(ev.data);
            }
        };

        const exportDone = new Promise((resolve, reject) => {
            recorder.onerror = (ev) => reject(ev.error || new Error('Terjadi kendala saat merekam video.'));
            recorder.onstop = () => resolve();
        });

        recorder.start();

        if (thumbSource) {
            if (rawHoldSec > 0) {
                stopActiveWorkerTimer = createWorkerInterval(() => {
                    if (!cancelRequested) drawVideoFrame(ctx, thumbSource);
                }, 33);
                await new Promise((resolve) => setTimeout(resolve, Math.round(rawHoldSec * 1000)));
                if (stopActiveWorkerTimer) {
                    stopActiveWorkerTimer();
                    stopActiveWorkerTimer = null;
                }
                if (cancelRequested) return;
            } else {
                await new Promise((resolve) => setTimeout(resolve, 50));
                if (cancelRequested) return;
            }
        }

        await expVideo.play();

        stopActiveWorkerTimer = createWorkerInterval(() => {
            if (cancelRequested || !activeExportVideo) return;
            drawVideoFrame(ctx, expVideo);
            const cur = expVideo.currentTime || 0;
            const pct = totalDur > 0 ? Math.min(99, Math.round((cur / totalDur) * 100)) : 50;
            updateProgressUI(pct, cur, totalDur);
        }, 33);

        await waitForVideoPlaybackEnd(expVideo);

        if (!cancelRequested) {
            drawVideoFrame(ctx, expVideo);
            updateProgressUI(100, totalDur, totalDur);
            await new Promise((resolve) => setTimeout(resolve, 140));
            if (recorder.state !== 'inactive') {
                recorder.stop();
            }
            await exportDone;
        }

        cleanupExportResources();

        if (!cancelRequested && chunks.length > 0) {
            const finalType = recorder.mimeType || supportedFormat.mimeType || `video/${supportedFormat.ext}`;
            const finalExt = finalType.includes('mp4') ? 'mp4' : 'webm';
            const blob = new Blob(chunks, { type: finalType });
            presentExportResult(blob, finalExt, false);
        }
    }

    async function startExport() {
        if (!videoObjectUrl || !hasAnyExportEngine || isRendering) return;

        stopPreviewPlayback();
        isRendering = true;
        cancelRequested = false;
        setControlsLocked(true);
        els.resultWrap?.classList.add('d-none');
        els.progressWrap?.classList.remove('d-none');
        updateProgressUI(0, 0, videoDuration);

        try {
            if (document.fonts && document.fonts.ready) {
                await Promise.race([
                    document.fonts.ready,
                    new Promise((resolve) => setTimeout(resolve, 1000)),
                ]);
            }
            if (cancelRequested) return;

            syncCanvasDimensions();

            const expVideo = document.createElement('video');
            expVideo.playsInline = true;
            expVideo.preload = 'auto';
            expVideo.src = videoObjectUrl;
            activeExportVideo = expVideo;

            await new Promise((resolve, reject) => {
                expVideo.onloadeddata = () => resolve();
                expVideo.onerror = () => reject(new Error('Gagal memuat ulang file video untuk ekspor.'));
                expVideo.load();
            });
            if (cancelRequested) return;

            const totalDur = Number.isFinite(expVideo.duration) && expVideo.duration > 0 ? expVideo.duration : videoDuration;
            const handledByWebCodecs = await exportWithWebCodecsMp4(expVideo, totalDur);
            if (!handledByWebCodecs && !cancelRequested) {
                await exportWithMediaRecorder(expVideo, totalDur);
            }
        } catch (err) {
            cleanupExportResources();
            if (!cancelRequested) {
                alert(`Gagal memproses video: ${err?.message || 'Coba format MP4 standar atau resolusi 720p.'}`);
            }
        } finally {
            isRendering = false;
            els.progressWrap?.classList.add('d-none');
            setControlsLocked(false);
            drawCurrentPreview();
        }
    }

    function updateProgressUI(pct, curSec, totalSec) {
        if (els.progressBar) {
            els.progressBar.style.width = `${pct}%`;
            els.progressBar.setAttribute('aria-valuenow', String(pct));
        }
        if (els.progressPct) {
            els.progressPct.textContent = `${pct}%`;
        }
        if (els.progressDetail) {
            const rem = Math.max(0, totalSec - curSec);
            els.progressDetail.textContent = `Waktu: ${curSec.toFixed(1)} / ${totalSec.toFixed(1)} dtk (sisa ~${rem.toFixed(0)} dtk). Jangan tutup tab ini.`;
        }
    }

    function resetAll() {
        cancelExport();
        stopPreviewPlayback();
        currentVideoFile = null;
        if (videoObjectUrl) {
            URL.revokeObjectURL(videoObjectUrl);
            videoObjectUrl = null;
        }
        if (outputObjectUrl) {
            URL.revokeObjectURL(outputObjectUrl);
            outputObjectUrl = null;
        }
        if (customThumbUrl) {
            URL.revokeObjectURL(customThumbUrl);
            customThumbUrl = null;
        }
        customThumbImg = null;
        outputBlob = null;
        videoDuration = 0;
        videoNaturalW = 0;
        videoNaturalH = 0;
        previewVideo.removeAttribute('src');
        previewVideo.load();
        if (els.videoInput) els.videoInput.value = '';
        if (els.thumbImageInput) els.thumbImageInput.value = '';
        if (els.thumbMode) els.thumbMode.value = 'none';
        if (els.thumbDuration) els.thumbDuration.value = '0';
        if (els.thumbTimeRange) {
            els.thumbTimeRange.value = '0';
            els.thumbTimeRange.max = '10';
        }
        if (els.thumbTimeLabel) els.thumbTimeLabel.textContent = '0.0 dtk';
        if (els.resultVideo) {
            els.resultVideo.removeAttribute('src');
            els.resultVideo.load();
        }
        els.resultWrap?.classList.add('d-none');
        els.durationWarn?.classList.add('d-none');
        if (els.previewToggle) els.previewToggle.disabled = true;
        if (els.renderBtn) els.renderBtn.disabled = true;
        if (els.videoMeta) els.videoMeta.textContent = 'Belum ada video dipilih. Video hanya diproses di perangkat Anda.';
        syncThumbControlsUI();
        drawCurrentPreview();
    }

    // Event bindings
    els.videoInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;

        currentVideoFile = file;
        stopPreviewPlayback();
        els.resultWrap?.classList.add('d-none');
        if (videoObjectUrl) URL.revokeObjectURL(videoObjectUrl);
        videoObjectUrl = URL.createObjectURL(file);
        videoFileName = file.name || 'video';

        previewVideo.src = videoObjectUrl;
        previewVideo.onloadedmetadata = () => {
            videoDuration = Number.isFinite(previewVideo.duration) ? previewVideo.duration : 0;
            videoNaturalW = previewVideo.videoWidth || 0;
            videoNaturalH = previewVideo.videoHeight || 0;
            const mb = (file.size / (1024 * 1024)).toFixed(2);
            if (els.videoMeta) {
                els.videoMeta.textContent = `${file.name} (${videoNaturalW}x${videoNaturalH} • ${videoDuration.toFixed(1)} dtk • ${mb} MB)`;
            }
            els.durationWarn?.classList.toggle('d-none', videoDuration <= 90);
            if (els.previewToggle) els.previewToggle.disabled = false;
            if (els.renderBtn) els.renderBtn.disabled = !hasAnyExportEngine;
            if (els.thumbTimeRange) {
                const maxTime = Math.max(0.1, Number(videoDuration.toFixed(1)));
                els.thumbTimeRange.max = String(maxTime);
                const curVal = Math.min(maxTime, Math.max(0, parseFloat(els.thumbTimeRange.value || '0') || 0));
                els.thumbTimeRange.value = curVal.toFixed(1);
                if (els.thumbTimeLabel) els.thumbTimeLabel.textContent = `${curVal.toFixed(1)} dtk`;
            }
            syncThumbControlsUI();

            if (els.thumbMode?.value === 'video_time') {
                previewVideo.currentTime = Math.min(videoDuration, Math.max(0, parseFloat(els.thumbTimeRange?.value || '0') || 0));
            } else {
                previewVideo.currentTime = Math.min(0.1, videoDuration / 2 || 0);
            }
        };
        previewVideo.onseeked = () => {
            if (previewVideo.paused && !isRendering) {
                drawCurrentPreview();
            }
        };
        previewVideo.onerror = () => {
            alert('File video tidak dapat dibaca oleh browser. Pastikan formatnya MP4, MOV, atau WebM yang valid.');
            resetAll();
        };
        previewVideo.load();
    });

    els.previewToggle?.addEventListener('click', async () => {
        if (!videoObjectUrl || isRendering) return;
        if (previewVideo.paused) {
            try {
                previewVideo.muted = !els.includeAudio?.checked;
                await previewVideo.play();
                els.previewToggle.textContent = 'Jeda Pratinjau';
                startPreviewLoop();
            } catch (e) {}
        } else {
            stopPreviewPlayback();
            drawCurrentPreview();
        }
    });

    els.styleSelect?.addEventListener('change', () => {
        const isCustom = els.styleSelect.value === 'custom_png';
        els.customFrameWrap?.classList.toggle('d-none', !isCustom);
        drawCurrentPreview();
    });

    els.customFrameInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        if (customFrameUrl) URL.revokeObjectURL(customFrameUrl);
        customFrameUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            customFrameImg = img;
            drawCurrentPreview();
        };
        img.onerror = () => {
            alert('Gambar bingkai PNG gagal dibaca.');
        };
        img.src = customFrameUrl;
    });

    els.clearCustomFrame?.addEventListener('click', () => {
        if (customFrameUrl) {
            URL.revokeObjectURL(customFrameUrl);
            customFrameUrl = null;
        }
        customFrameImg = null;
        if (els.customFrameInput) els.customFrameInput.value = '';
        drawCurrentPreview();
    });

    els.thumbMode?.addEventListener('change', () => {
        const mode = els.thumbMode.value || 'none';
        syncThumbControlsUI();
        if (mode === 'video_time' && videoObjectUrl) {
            stopPreviewPlayback();
            previewVideo.currentTime = Math.min(videoDuration, Math.max(0, parseFloat(els.thumbTimeRange?.value || '0') || 0));
        } else if (mode === 'custom_image') {
            stopPreviewPlayback();
            drawCurrentPreview();
        } else {
            drawCurrentPreview();
        }
    });

    els.thumbTimeRange?.addEventListener('input', () => {
        const t = Math.max(0, parseFloat(els.thumbTimeRange.value || '0') || 0);
        if (els.thumbTimeLabel) els.thumbTimeLabel.textContent = `${t.toFixed(1)} dtk`;
        if (videoObjectUrl && !isRendering) {
            stopPreviewPlayback();
            previewVideo.currentTime = Math.min(videoDuration, t);
        }
    });

    els.thumbUseCurrent?.addEventListener('click', () => {
        if (!videoObjectUrl || isRendering) return;
        const cur = Math.min(videoDuration, Math.max(0, previewVideo.currentTime || 0));
        stopPreviewPlayback();
        if (els.thumbTimeRange) els.thumbTimeRange.value = cur.toFixed(1);
        if (els.thumbTimeLabel) els.thumbTimeLabel.textContent = `${cur.toFixed(1)} dtk`;
        drawCurrentPreview();
    });

    els.thumbImageInput?.addEventListener('change', (e) => {
        const file = e.target.files?.[0];
        if (!file) return;
        if (customThumbUrl) URL.revokeObjectURL(customThumbUrl);
        customThumbUrl = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => {
            customThumbImg = img;
            stopPreviewPlayback();
            syncThumbControlsUI();
            drawCurrentPreview();
        };
        img.onerror = () => {
            alert('Gambar cover gagal dibaca.');
        };
        img.src = customThumbUrl;
    });

    els.clearThumbImage?.addEventListener('click', () => {
        if (customThumbUrl) {
            URL.revokeObjectURL(customThumbUrl);
            customThumbUrl = null;
        }
        customThumbImg = null;
        if (els.thumbImageInput) els.thumbImageInput.value = '';
        syncThumbControlsUI();
        drawCurrentPreview();
    });

    els.downloadThumbBtn?.addEventListener('click', async () => {
        if (isRendering) return;
        const mode = els.thumbMode?.value || 'none';
        if (mode === 'none') return;
        if (mode === 'video_time' && !videoObjectUrl) return;
        if (mode === 'custom_image' && !customThumbImg) return;

        syncCanvasDimensions();
        if (mode === 'video_time') {
            stopPreviewPlayback();
            const targetSec = Math.min(videoDuration, Math.max(0, parseFloat(els.thumbTimeRange?.value || '0') || 0));
            await seekVideoTo(previewVideo, targetSec);
            drawVideoFrame(ctx, previewVideo);
        } else {
            drawVideoFrame(ctx, customThumbImg);
        }

        const safeBase = videoFileName.replace(/\.[^.]+$/, '').replace(/[^a-zA-Z0-9_-]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40) || 'video';
        const themeKey = els.themeSelect?.value || 'default';
        const a = document.createElement('a');
        a.href = canvas.toDataURL('image/png');
        a.download = `cover-${safeBase}-${themeKey}.png`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        drawCurrentPreview();
    });

    els.productPreset?.addEventListener('change', () => {
        const opt = els.productPreset.options[els.productPreset.selectedIndex];
        if (!opt || !opt.value) return;
        const name = opt.getAttribute('data-name') || '';
        const brand = opt.getAttribute('data-brand') || '';
        const badge = opt.getAttribute('data-badge') || 'READY STOCK';
        const price = parseInt(opt.getAttribute('data-price') || '0', 10) || 0;
        if (els.badgeText) els.badgeText.value = badge;
        if (els.titleText) els.titleText.value = `${name}${brand ? ' (' + brand + ')' : ''}`;
        if (els.footerText) {
            const priceLabel = price > 0 ? `Mulai Rp ${price.toLocaleString('id-ID')} • ` : '';
            els.footerText.value = `${priceLabel}WA +${STORE_WA}`;
        }
        drawCurrentPreview();
    });

    [els.aspectSelect, els.qualitySelect, els.fitSelect, els.themeSelect, els.includeAudio].forEach((el) => {
        el?.addEventListener('change', () => {
            if (el === els.includeAudio && !previewVideo.paused) {
                previewVideo.muted = !els.includeAudio.checked;
            }
            drawCurrentPreview();
        });
    });

    [els.badgeText, els.titleText, els.footerText].forEach((el) => {
        el?.addEventListener('input', () => {
            if (!isRendering) drawCurrentPreview();
        });
    });

    els.renderBtn?.addEventListener('click', startExport);
    els.cancelBtn?.addEventListener('click', cancelExport);
    els.resetBtn?.addEventListener('click', resetAll);

    els.shareBtn?.addEventListener('click', async () => {
        if (!outputBlob || !navigator.share) return;
        try {
            const file = new File([outputBlob], outputFileName, { type: outputBlob.type || 'video/mp4' });
            if (navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({
                    title: `${STORE_NAME} - Video Promo`,
                    files: [file],
                });
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                console.error(err);
            }
        }
    });

    modalEl.addEventListener('shown.bs.modal', () => {
        if (!isRendering) drawCurrentPreview();
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
        if (isRendering) cancelExport();
        stopPreviewPlayback();
    });

    syncThumbControlsUI();
    drawCurrentPreview();
})();

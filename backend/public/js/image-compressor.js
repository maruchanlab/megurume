(() => {
    const MIME_EXTENSION = {
        'image/jpeg': '.jpg',
        'image/png': '.png',
        'image/webp': '.webp',
    };

    const EXTENSION_MIME = {
        jpg: 'image/jpeg',
        jpeg: 'image/jpeg',
        png: 'image/png',
        webp: 'image/webp',
    };

    const QUALITY_STEPS = [0.85, 0.75, 0.65, 0.55, 0.45];

    function detectMimeType(file) {
        if (file.type) {
            return file.type.toLowerCase();
        }

        const match = /\.([^.]+)$/.exec(file.name || '');
        if (!match) {
            return '';
        }

        return EXTENSION_MIME[match[1].toLowerCase()] || '';
    }

    function renameWithExtension(fileName, mimeType) {
        const ext = MIME_EXTENSION[mimeType] || '.jpg';
        const base = (fileName || 'photo').replace(/\.[^.]+$/, '');
        return `${base}${ext}`;
    }

    function loadImage(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.decoding = 'async';

            img.onload = () => {
                URL.revokeObjectURL(url);
                resolve({
                    source: img,
                    width: img.naturalWidth || img.width,
                    height: img.naturalHeight || img.height,
                    release: () => {},
                });
            };

            img.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('画像を読み込めませんでした。別の写真を選び直してください。'));
            };

            img.src = url;
        });
    }

    let cachedWebpSupport = null;

    function supportsWebpEncoding() {
        if (cachedWebpSupport !== null) {
            return cachedWebpSupport;
        }

        try {
            const canvas = document.createElement('canvas');
            canvas.width = 1;
            canvas.height = 1;
            cachedWebpSupport = canvas.toDataURL('image/webp').startsWith('data:image/webp');
        } catch {
            cachedWebpSupport = false;
        }

        return cachedWebpSupport;
    }

    function canvasToBlob(canvas, mimeType, quality) {
        return new Promise((resolve) => {
            canvas.toBlob((blob) => resolve(blob), mimeType, quality);
        });
    }

    function drawScaled(source, width, height, fillWhite) {
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;

        const ctx = canvas.getContext('2d');
        if (!ctx) {
            throw new Error('画像の圧縮処理を開始できませんでした。');
        }

        if (fillWhite) {
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, width, height);
        }

        ctx.drawImage(source, 0, 0, width, height);
        return canvas;
    }

    /**
     * 送信前にブラウザ側で画像をリサイズ・圧縮する。
     * 許容形式外のファイルは圧縮せず拒否する。
     */
    async function compressImageFile(file, options) {
        const {
            allowedTypes,
            maxBytes,
            targetBytes = Math.min(maxBytes, Math.round(1.5 * 1024 * 1024)),
            maxDimension = 1920,
            outputType = 'image/jpeg',
            invalidTypeMessage = '対応していない画像形式です。',
            tooLargeMessage = '圧縮後も容量上限を超えています。別の写真を選び直してください。',
        } = options;

        const mimeType = detectMimeType(file);
        if (!mimeType || !allowedTypes.includes(mimeType)) {
            throw new Error(invalidTypeMessage);
        }

        const loaded = await loadImage(file);
        try {
            const { source, width, height } = loaded;
            if (!width || !height) {
                throw new Error('画像を読み込めませんでした。別の写真を選び直してください。');
            }

            // すでに十分小さく解像度も上限以内ならそのまま使う
            if (file.size <= targetBytes && Math.max(width, height) <= maxDimension) {
                return { file, compressed: false };
            }

            let activeOutput =
                outputType === 'auto'
                    ? (mimeType === 'image/webp' && supportsWebpEncoding() ? 'image/webp' : 'image/jpeg')
                    : outputType;

            const scale = Math.min(1, maxDimension / Math.max(width, height));
            let currentWidth = Math.max(1, Math.round(width * scale));
            let currentHeight = Math.max(1, Math.round(height * scale));
            let bestBlob = null;

            for (let resizeAttempt = 0; resizeAttempt < 4; resizeAttempt++) {
                let canvas = drawScaled(source, currentWidth, currentHeight, activeOutput === 'image/jpeg');

                for (let qi = 0; qi < QUALITY_STEPS.length; qi++) {
                    const quality = QUALITY_STEPS[qi];
                    let blob = await canvasToBlob(canvas, activeOutput, quality);

                    // WebP非対応ブラウザでPNG等へフォールバックした場合はJPEGへ切り替えて再描画する
                    if (blob && activeOutput === 'image/webp' && blob.type && blob.type !== 'image/webp') {
                        cachedWebpSupport = false;
                        activeOutput = 'image/jpeg';
                        canvas.width = 0;
                        canvas.height = 0;
                        canvas = drawScaled(source, currentWidth, currentHeight, true);
                        blob = await canvasToBlob(canvas, activeOutput, quality);
                    }

                    if (!blob) {
                        continue;
                    }

                    if (!bestBlob || blob.size < bestBlob.size) {
                        bestBlob = blob;
                    }

                    if (blob.size <= targetBytes) {
                        bestBlob = blob;
                        break;
                    }
                }

                // Canvas のピクセルバッファを早期解放
                canvas.width = 0;
                canvas.height = 0;

                if (bestBlob && bestBlob.size <= targetBytes) {
                    break;
                }

                if (Math.max(currentWidth, currentHeight) <= 640) {
                    break;
                }

                currentWidth = Math.max(1, Math.round(currentWidth * 0.75));
                currentHeight = Math.max(1, Math.round(currentHeight * 0.75));
            }

            if (!bestBlob) {
                if (file.size <= maxBytes) {
                    return { file, compressed: false };
                }
                throw new Error(tooLargeMessage);
            }

            // 圧縮後の方が大きく、元画像が上限以内なら元画像を維持する
            if (bestBlob.size >= file.size && file.size <= maxBytes) {
                return { file, compressed: false };
            }

            if (bestBlob.size > maxBytes) {
                throw new Error(tooLargeMessage);
            }

            const finalType = bestBlob.type || activeOutput;
            const compressedFile = new File(
                [bestBlob],
                renameWithExtension(file.name, finalType),
                {
                    type: finalType,
                    lastModified: file.lastModified || Date.now(),
                }
            );

            return { file: compressedFile, compressed: true };
        } finally {
            loaded.release();
        }
    }

    window.compressImageFile = compressImageFile;
})();

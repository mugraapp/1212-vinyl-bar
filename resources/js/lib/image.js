const toJpeg = (canvas, quality) => new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));

// Shrinks a photo in the browser until it fits maxBytes. Files that already fit are left as they are.
export async function shrinkImage(file, maxBytes, maxSide = 2000) {
    if (file.size <= maxBytes) return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
    } catch {
        return file; // Not readable here: the server answers with the validation error.
    }

    let scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
    for (let attempt = 0; attempt < 6; attempt++, scale *= 0.75) {
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        for (const quality of [0.88, 0.78, 0.68]) {
            const blob = await toJpeg(canvas, quality);
            if (blob && blob.size <= maxBytes) {
                return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' });
            }
        }
    }

    return file;
}

export function createSignaturePad(canvas) {
    const pad = new window.SignaturePad(canvas);
    let previousSize;

    const resize = () => {
        const width = canvas.clientWidth;
        const height = canvas.clientHeight;
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        if (!width || !height) return;
        if (previousSize?.width === width && previousSize.height === height && previousSize.ratio === ratio) return;

        const strokes = previousSize ? pad.toData().map(stroke => ({
            ...stroke,
            points: stroke.points.map(point => ({
                ...point,
                x: point.x * width / previousSize.width,
                y: point.y * height / previousSize.height,
            })),
        })) : [];

        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        canvas.getContext('2d').scale(ratio, ratio);
        pad.fromData(strokes);
        previousSize = { width, height, ratio };
    };

    resize();
    const observer = new ResizeObserver(resize);
    observer.observe(canvas);

    canvas.closest('.modal').addEventListener('hidden.bs.modal', () => {
        observer.disconnect();
        pad.off();
    }, { once: true });

    return pad;
}

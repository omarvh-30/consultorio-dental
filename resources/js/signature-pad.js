const pads = new WeakMap();

export function createSignaturePad(canvas) {
    const existing = pads.get(canvas);
    if (existing) return existing;

    const pad = new window.SignaturePad(canvas);
    pads.set(canvas, pad);

    let previousSize;
    let drawing = false;
    let frame;

    const resize = () => {
        if (drawing) return;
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

    const scheduleResize = () => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(resize);
    };
    pad.addEventListener('beginStroke', () => {
        drawing = true;
    });
    pad.addEventListener('endStroke', () => {
        drawing = false;
        scheduleResize();
    });

    resize();
    const observer = new ResizeObserver(scheduleResize);
    observer.observe(canvas);

    const modal = canvas.closest('.modal');
    const liberar = (event) => {
        if (event.target !== modal) return;

        modal.removeEventListener('hidden.bs.modal', liberar);
        cancelAnimationFrame(frame);
        observer.disconnect();
        pad.clear();
        pad.off();
        pads.delete(canvas);
    };
    modal.addEventListener('hidden.bs.modal', liberar);

    return pad;
}

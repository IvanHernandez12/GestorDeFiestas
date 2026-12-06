/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Zoom, desplazamiento, ajuste a pantalla y pantalla completa del lienzo.
 */

import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import { CANVAS_WIDTH } from './useFloorPlan';

const MIN_SCALE = 0.2;
const MAX_SCALE = 2.5;

export function useFloorViewport(contentHeight) {
    const container = ref(null);
    const fullscreenTarget = ref(null);
    const size = reactive({ width: CANVAS_WIDTH, height: 600 });
    const view = reactive({ x: 0, y: 0, scale: 1 });
    const isFullscreen = ref(false);
    let observer = null;
    let isFitted = false;

    const clampScale = (scale) => Math.max(MIN_SCALE, Math.min(MAX_SCALE, scale));

    function zoomAt(factor, point = { x: size.width / 2, y: size.height / 2 }) {
        const scale = clampScale(view.scale * factor);
        const ratio = scale / view.scale;

        view.x = point.x - (point.x - view.x) * ratio;
        view.y = point.y - (point.y - view.y) * ratio;
        view.scale = scale;
    }

    function fitWidth() {
        view.scale = clampScale(size.width / CANVAS_WIDTH);
        view.x = (size.width - CANVAS_WIDTH * view.scale) / 2;
        view.y = 0;
    }

    function fitScreen() {
        view.scale = clampScale(Math.min(size.width / CANVAS_WIDTH, size.height / contentHeight.value));
        view.x = (size.width - CANVAS_WIDTH * view.scale) / 2;
        view.y = (size.height - contentHeight.value * view.scale) / 2;
    }

    function centerOn(point) {
        view.scale = clampScale(Math.max(view.scale, 1));
        view.x = size.width / 2 - point.x * view.scale;
        view.y = size.height / 2 - point.y * view.scale;
    }

    function handleWheel(event) {
        event.preventDefault();
        const bounds = container.value.getBoundingClientRect();

        zoomAt(event.deltaY < 0 ? 1.1 : 1 / 1.1, { x: event.clientX - bounds.left, y: event.clientY - bounds.top });
    }

    function toLogical(clientX, clientY) {
        const bounds = container.value.getBoundingClientRect();

        return { x: (clientX - bounds.left - view.x) / view.scale, y: (clientY - bounds.top - view.y) / view.scale };
    }

    function measure() {
        if (!container.value?.clientWidth) {
            return;
        }

        size.width = container.value.clientWidth;
        size.height = isFullscreen.value
            ? container.value.clientHeight
            : Math.round(Math.max(360, Math.min(window.innerHeight * 0.7, size.width * 1.15)));

        if (!isFitted) {
            isFitted = true;
            fitWidth();
        }
    }

    function setFullscreen(value) {
        isFullscreen.value = value;
        document.body.style.overflow = value ? 'hidden' : '';
        document.body.classList.toggle('is-canvas-fullscreen', value);
        setTimeout(() => {
            measure();
            fitScreen();
        }, 100);
    }

    /** Usa la pantalla completa del navegador y, si la niega, ocupa toda la ventana. */
    async function toggleFullscreen() {
        if (isFullscreen.value) {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                setFullscreen(false);
            }

            return;
        }

        try {
            await fullscreenTarget.value.requestFullscreen();
        } catch {
            setFullscreen(true);
        }
    }

    function handleFullscreenChange() {
        setFullscreen(document.fullscreenElement === fullscreenTarget.value);
    }

    onMounted(() => {
        observer = new ResizeObserver(measure);
        observer.observe(container.value);
        container.value.addEventListener('wheel', handleWheel, { passive: false });
        document.addEventListener('fullscreenchange', handleFullscreenChange);
    });

    onBeforeUnmount(() => {
        observer?.disconnect();
        document.body.style.overflow = '';
        document.body.classList.remove('is-canvas-fullscreen');
        container.value?.removeEventListener('wheel', handleWheel);
        document.removeEventListener('fullscreenchange', handleFullscreenChange);
    });

    return { container, fullscreenTarget, size, view, isFullscreen, zoomAt, fitWidth, fitScreen, centerOn, toLogical, toggleFullscreen };
}

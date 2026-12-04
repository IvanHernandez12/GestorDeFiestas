/**
 * @empresa Bigbitbyte
 * @autor Claude AI
 * @creado 02/diciembre/2026
 * @modificado 02/diciembre/2026
 * @descripción Geometría de colisiones del plano. Debe coincidir con app/Services/FloorPlanService.php.
 */

export const CANVAS_WIDTH = 900;
export const MAX_HEIGHT = 3000;
export const TOP = 104;
const SEAT_MARGIN = 29;
const GAP = 2;

export function boxOf(item, isTable, x = item.x, y = item.y) {
    const margin = isTable ? SEAT_MARGIN : 0;

    return {
        key: `${isTable ? 'table' : 'space'}-${item.id}`,
        x,
        y,
        halfWidth: Number(item.width) / 2 + margin,
        halfHeight: Number(item.height) / 2 + margin,
    };
}

export function findBlocker(box, others) {
    return others.find((other) => other.key !== box.key
        && Math.abs(box.x - other.x) < box.halfWidth + other.halfWidth + GAP
        && Math.abs(box.y - other.y) < box.halfHeight + other.halfHeight + GAP) ?? null;
}

/**
 * Devuelve la posición más cercana a la deseada sin encimar otros elementos:
 * avanza hasta tocar el obstáculo y permite deslizarse sobre cada eje.
 */
export function resolveDrag(box, wanted, others, height) {
    const clamp = (value, minimum, maximum) => Math.max(minimum, Math.min(maximum, value));
    const target = {
        x: clamp(wanted.x, box.halfWidth, CANVAS_WIDTH - box.halfWidth),
        y: clamp(wanted.y, TOP + box.halfHeight, height - box.halfHeight),
    };
    const blocker = findBlocker({ ...box, ...target }, others);

    // Un elemento que ya estaba encimado debe poder salir libremente.
    if (!blocker || findBlocker(box, others)) {
        return { ...target, blocker: null };
    }

    const position = { x: box.x, y: box.y };

    for (const axis of ['x', 'y']) {
        let reached = 0;
        let limit = 1;
        const start = position[axis];

        if (!findBlocker({ ...box, ...position, [axis]: target[axis] }, others)) {
            position[axis] = target[axis];

            continue;
        }

        for (let step = 0; step < 8; step++) {
            const middle = (reached + limit) / 2;

            if (findBlocker({ ...box, ...position, [axis]: start + (target[axis] - start) * middle }, others)) {
                limit = middle;
            } else {
                reached = middle;
            }
        }

        position[axis] = start + (target[axis] - start) * reached;
    }

    return { ...position, blocker: blocker.key };
}

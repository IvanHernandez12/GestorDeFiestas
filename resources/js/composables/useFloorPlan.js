/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines

 * @creado 02/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Geometría de colisiones, rejilla y guías del plano. Debe coincidir con app/Services/FloorPlanService.php.
 */

export const CANVAS_WIDTH = 900;
export const MAX_HEIGHT = 3000;
export const GRID = 10;
const SEAT_MARGIN = 29;
const GAP = 2;
const GUIDE_DISTANCE = 6;

export function boxOf(item, isTable, x = item.x, y = item.y) {
    const margin = isTable ? SEAT_MARGIN : 0;

    return {
        key: `${isTable ? 'table' : 'space'}-${item.id}`,
        floor: Number(item.floor || 1),
        x,
        y,
        halfWidth: Number(item.width) / 2 + margin,
        halfHeight: Number(item.height) / 2 + margin,
    };
}

export function findBlocker(box, others) {
    return others.find((other) => other.key !== box.key
        && (other.floor ?? 1) === (box.floor ?? 1)
        && Math.abs(box.x - other.x) < box.halfWidth + other.halfWidth + GAP
        && Math.abs(box.y - other.y) < box.halfHeight + other.halfHeight + GAP) ?? null;
}

/**
 * Calcula cuánto puede desplazarse un grupo sin encimar a los demás ni salir del plano:
 * avanza hasta tocar el obstáculo y permite deslizarse sobre cada eje.
 */
export function resolveMove(moving, wanted, others, height) {
    const movingKeys = new Set(moving.map((box) => box.key));
    const fixed = others.filter((box) => !movingKeys.has(box.key));
    const limit = (value, minimum, maximum) => Math.max(Math.min(minimum, 0), Math.min(Math.max(maximum, 0), value));
    const target = {
        x: limit(wanted.x, Math.max(...moving.map((box) => box.halfWidth - box.x)), Math.min(...moving.map((box) => CANVAS_WIDTH - box.halfWidth - box.x))),
        y: limit(wanted.y, Math.max(...moving.map((box) => box.halfHeight - box.y)), Math.min(...moving.map((box) => height - box.halfHeight - box.y))),
    };
    const blockerAt = (delta) => {
        for (const box of moving) {
            const blocker = findBlocker({ ...box, x: box.x + delta.x, y: box.y + delta.y }, fixed);

            if (blocker) {
                return blocker;
            }
        }

        return null;
    };
    const blocker = blockerAt(target);

    // Un elemento que ya estaba encimado debe poder salir libremente.
    if (!blocker || blockerAt({ x: 0, y: 0 })) {
        return { ...target, blocker: null };
    }

    const delta = { x: 0, y: 0 };

    for (const axis of ['x', 'y']) {
        if (!blockerAt({ ...delta, [axis]: target[axis] })) {
            delta[axis] = target[axis];

            continue;
        }

        let reached = 0;
        let ceiling = 1;

        for (let step = 0; step < 8; step++) {
            const middle = (reached + ceiling) / 2;

            if (blockerAt({ ...delta, [axis]: target[axis] * middle })) {
                ceiling = middle;
            } else {
                reached = middle;
            }
        }

        delta[axis] = target[axis] * reached;
    }

    return { ...delta, blocker: blocker.key };
}

export function snapToGrid(position) {
    return { x: Math.round(position.x / GRID) * GRID, y: Math.round(position.y / GRID) * GRID };
}

/** Atrae el centro hacia el de otro elemento cercano o hacia el eje central del salón. */
export function alignToGuides(position, others) {
    const nearest = (value, candidates) => candidates
        .filter((candidate) => Math.abs(candidate - value) <= GUIDE_DISTANCE)
        .sort((first, second) => Math.abs(first - value) - Math.abs(second - value))[0];
    const x = nearest(position.x, [CANVAS_WIDTH / 2, ...others.map((box) => box.x)]);
    const y = nearest(position.y, others.map((box) => box.y));

    return { x: x ?? position.x, y: y ?? position.y, guideX: x ?? null, guideY: y ?? null };
}

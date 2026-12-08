<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Renderiza y organiza mesas, espacios y sillas reservadas en el plano del salón.
 */

import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import FloorGuestPanel from './FloorGuestPanel.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import { notify } from '../composables/useToast';
import { searchable } from '../composables/text';
import { CANVAS_WIDTH, MAX_HEIGHT, alignToGuides, boxOf, findBlocker, resolveMove, snapToGrid } from '../composables/useFloorPlan';
import { useFloorHistory } from '../composables/useFloorHistory';
import { useFloorViewport } from '../composables/useFloorViewport';

const props = defineProps({
    event: {
        type: Object,
        required: true,
    },
    tables: {
        type: Array,
        default: () => [],
    },
    spaces: {
        type: Array,
        default: () => [],
    },
    venues: {
        type: Array,
        default: () => [],
    },
    guests: {
        type: Array,
        default: () => [],
    },
    readOnly: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['close', 'tables-change', 'spaces-change', 'guest-seats', 'guests-refresh', 'event-updated']);
const templateOptions = [
    { value: 'banquet', label: 'Banquete (filas)' },
    { value: 'aisle', label: 'Pasillo central' },
    { value: 'horseshoe', label: 'Herradura' },
    { value: 'dance_floor', label: 'Pista al centro' },
];
const alignOptions = [
    { value: 'left', label: 'Alinear izquierda', minimum: 2 },
    { value: 'centerX', label: 'Centrar en columna', minimum: 2 },
    { value: 'top', label: 'Alinear arriba', minimum: 2 },
    { value: 'centerY', label: 'Centrar en fila', minimum: 2 },
    { value: 'distributeX', label: 'Repartir a lo ancho', minimum: 3 },
    { value: 'distributeY', label: 'Repartir a lo alto', minimum: 3 },
];
const mainStagePreset = { value: 'main_stage', label: 'Escenario principal', color: '#15803d', stroke: '#166534', width: 300, height: 54 };
const spaceTypeOptions = [
    { value: 'main_stage', label: 'Escenario principal', color: '#15803d', stroke: '#166534', width: 300, height: 54 },
    { value: 'bar', label: 'Bar', color: '#fed7aa', stroke: '#ea580c', width: 180, height: 90 },
    { value: 'dance_floor', label: 'Pista de baile', color: '#ede9fe', stroke: '#7c3aed', width: 260, height: 180 },
    { value: 'gift_table', label: 'Mesa de regalos', color: '#fef3c7', stroke: '#d97706', width: 150, height: 90 },
    { value: 'stage', label: 'Escenario secundario', color: '#bbf7d0', stroke: '#16a34a', width: 260, height: 80 },
    { value: 'catering', label: 'Catering', color: '#e0f2fe', stroke: '#0284c7', width: 180, height: 100 },
    { value: 'photo_zone', label: 'Zona de fotos', color: '#fce7f3', stroke: '#db2777', width: 160, height: 120 },
    { value: 'other', label: 'Otro', color: '#e2e8f0', stroke: '#475569', width: 160, height: 100 },
];
const GRID_STEP = 10;
const canvasWidth = CANVAS_WIDTH;
const activeFloor = ref(1);
const localVenue = ref(props.event.venue ?? null);
const customWidthM = ref(props.event.custom_width_m ? Number(props.event.custom_width_m) : null);
const customHeightM = ref(props.event.custom_height_m ? Number(props.event.custom_height_m) : null);
const showAreaForm = ref(false);
const showVenueForm = ref(false);
const areaWidthInput = ref(customWidthM.value ?? 10);
const areaHeightInput = ref(customHeightM.value ?? 10);
const selectedVenueId = ref(props.event.venue_id ?? '');
const isUpdatingArea = ref(false);
const dragMaxHeight = ref(null);

watch(
    () => [props.event.venue, props.event.venue_id, props.event.custom_width_m, props.event.custom_height_m],
    ([venue, venueId, widthM, heightM]) => {
        localVenue.value = venue ?? null;
        selectedVenueId.value = venueId ?? '';
        customWidthM.value = widthM ? Number(widthM) : null;
        customHeightM.value = heightM ? Number(heightM) : null;

        if (customWidthM.value) {
            areaWidthInput.value = customWidthM.value;
        }

        if (customHeightM.value) {
            areaHeightInput.value = customHeightM.value;
        }
    },
);
const pendingRequests = ref(0);
const isSaving = computed(() => pendingRequests.value > 0);
const saveError = ref('');
const selection = ref([]);
const newSpaceType = ref('bar');
const tableNodes = ref([]);
const spaceNodes = ref([]);
const pendingDeletion = ref(null);
const blockedKey = ref(null);
const formVersion = ref(0);
const snapEnabled = ref(true);
const guides = ref({ x: null, y: null });
const chosenTemplate = ref('banquet');
const guestSearch = ref('');
const selectedGuestId = ref(null);
const draggingGuestId = ref(null);
const dropSeat = ref(null);
const hover = ref(null);
const transformerRef = ref(null);
let dragState = null;
let nudgeBefore = null;
let nudgeTimer = null;
let queue = Promise.resolve();

function insideWidth(x, halfWidth) {
    return Math.max(halfWidth, Math.min(CANVAS_WIDTH - halfWidth, x));
}

function normalizeTable(table, index) {
    const width = Number(table.width) || 76;
    const height = Number(table.height) || 76;
    const hasPosition = Number(table.position_x) !== 0 || Number(table.position_y) !== 0;

    return {
        ...table,
        floor: Number(table.floor || 1),
        shape: table.shape === 'round' ? 'round' : 'rectangle',
        width,
        height,
        capacity: Number(table.capacity) || 8,
        x: hasPosition ? Number(table.position_x) : insideWidth(100 + (index % 6) * 135, width / 2 + 29),
        y: hasPosition ? Number(table.position_y) : 160 + Math.floor(index / 6) * 115,
    };
}

function syncTables(tables) {
    tableNodes.value = [...tables]
        .sort((firstTable, secondTable) => {
            const firstPriority = Number(firstTable.guest_category?.priority ?? Number.MAX_SAFE_INTEGER);
            const secondPriority = Number(secondTable.guest_category?.priority ?? Number.MAX_SAFE_INTEGER);

            return firstPriority - secondPriority || Number(firstTable.table_number) - Number(secondTable.table_number);
        })
        .map((table, index) => normalizeTable(table, index));
}

watch(() => props.tables, syncTables, { immediate: true });

function normalizeSpace(space, index) {
    const preset = spaceType(space.type);
    const width = Number(space.width) || preset.width;
    const height = Number(space.height) || preset.height;
    const hasPosition = Number(space.position_x) !== 0 || Number(space.position_y) !== 0;

    return {
        ...space,
        floor: Number(space.floor || 1),
        name: space.name || preset.label,
        type: preset.value,
        width,
        height,
        x: hasPosition ? Number(space.position_x) : insideWidth(160 + (index % 3) * 280, width / 2),
        y: hasPosition ? Number(space.position_y) : 170 + Math.floor(index / 3) * 170,
    };
}

function syncSpaces(spaces) {
    spaceNodes.value = spaces.map((space, index) => normalizeSpace(space, index));
}

watch(() => props.spaces, syncSpaces, { immediate: true });

const keyOf = (item, isTable) => `${isTable ? 'table' : 'space'}-${item.id}`;
const nodes = computed(() => [
    ...tableNodes.value.map((item) => ({ key: keyOf(item, true), item, isTable: true })),
    ...spaceNodes.value.map((item) => ({ key: keyOf(item, false), item, isTable: false })),
]);
const selectedNodes = computed(() => nodes.value.filter((node) => selection.value.includes(node.key)));
const singleNode = computed(() => (selectedNodes.value.length === 1 ? selectedNodes.value[0] : null));
const selectedTable = computed(() => (singleNode.value?.isTable ? singleNode.value.item : null));
const selectedSpace = computed(() => (singleNode.value && !singleNode.value.isTable ? singleNode.value.item : null));
const boxes = computed(() => nodes.value.map((node) => boxOf(node.item, node.isTable)));
const hasMainStage = computed(() => spaceNodes.value.some((space) => space.type === 'main_stage'));
const availableSpaceOptions = computed(() => spaceTypeOptions.filter((option) => option.value !== 'main_stage' || !hasMainStage.value));
const isTwoFloors = computed(() => localVenue.value?.layout_preset === 'two_floors'
    || tableNodes.value.some((table) => Number(table.floor || 1) === 2)
    || spaceNodes.value.some((space) => Number(space.floor || 1) === 2));
const needsSpaceChoice = computed(() => !localVenue.value && (!customWidthM.value || !customHeightM.value));
const customAreaMetrics = computed(() => {
    if (localVenue.value || !customWidthM.value || !customHeightM.value) {
        return null;
    }

    const wM = Number(customWidthM.value);
    const hM = Number(customHeightM.value);
    const originX = 64;
    const originY = 48;
    const maxPx = 760;
    const pxPerM = (wM <= 20 && hM <= 20) ? (maxPx / 20) : (maxPx / Math.max(wM, hM));
    const boxW = Math.round(wM * pxPerM);
    const boxH = Math.round(hM * pxPerM);
    const physicalMaxTables = Math.max(0, Math.floor(wM / 2.3) * Math.floor(hM / 2.3));
    const xTicks = [0, Math.round((wM / 2) * 10) / 10, wM];
    const yTicks = [0, Math.round((hM / 2) * 10) / 10, hM];

    return { wM, hM, originX, originY, boxW, boxH, pxPerM, physicalMaxTables, xTicks, yTicks };
});
const overPhysicalArea = computed(() => Boolean(customAreaMetrics.value && tableNodes.value.length > customAreaMetrics.value.physicalMaxTables));
const orderedSpaces = computed(() => {
    if (!isTwoFloors.value) {
        return spaceNodes.value;
    }

    return [...spaceNodes.value].sort((a, b) => (Number(a.floor || 1) === activeFloor.value ? 1 : 0) - (Number(b.floor || 1) === activeFloor.value ? 1 : 0));
});
const orderedTables = computed(() => {
    if (!isTwoFloors.value) {
        return tableNodes.value;
    }

    return [...tableNodes.value].sort((a, b) => (Number(a.floor || 1) === activeFloor.value ? 1 : 0) - (Number(b.floor || 1) === activeFloor.value ? 1 : 0));
});
const floorCounts = computed(() => ({
    p1: tableNodes.value.filter((table) => Number(table.floor || 1) === 1).length,
    p2: tableNodes.value.filter((table) => Number(table.floor || 1) === 2).length,
}));
const canvasHeight = computed(() => {
    if (dragMaxHeight.value !== null) {
        return dragMaxHeight.value;
    }

    const activeBoxes = isTwoFloors.value
        ? boxes.value.filter((box) => Number(box.floor || 1) === activeFloor.value)
        : boxes.value;
    const bottom = activeBoxes.reduce((maximum, box) => Math.max(maximum, box.y + box.halfHeight), 0);
    const areaBottom = customAreaMetrics.value ? customAreaMetrics.value.originY + customAreaMetrics.value.boxH + 80 : 0;

    return Math.min(MAX_HEIGHT, Math.max(760, bottom + 150, areaBottom));
});
const isOutside = (box) => box.x - box.halfWidth < 0 || box.x + box.halfWidth > CANVAS_WIDTH || box.y - box.halfHeight < 0 || box.y + box.halfHeight > MAX_HEIGHT;
const misplacedCount = computed(() => boxes.value.filter((box) => isOutside(box) || findBlocker(box, boxes.value)).length);
const tableNumbers = computed(() => Object.fromEntries(tableNodes.value.map((table) => [table.id, table.table_number])));
const matchedGuestIds = computed(() => {
    const query = searchable(guestSearch.value);
    const found = query ? props.guests.filter((guest) => searchable(guest.name).includes(query)).map((guest) => guest.id) : [];

    return new Set(selectedGuestId.value ? [...found, selectedGuestId.value] : found);
});
const highlightedTableIds = computed(() => new Set(props.guests.filter((guest) => matchedGuestIds.value.has(guest.id) && guest.table_id).map((guest) => Number(guest.table_id))));
const categoryLegend = computed(() => [...new Map(props.guests.filter((guest) => guest.category).map((guest) => [guest.category.id, guest.category])).values()]);

const { container, fullscreenTarget, size, view, isFullscreen, zoomAt, fitWidth, fitScreen, centerOn, toLogical, toggleFullscreen } = useFloorViewport(canvasHeight);

const round = (value) => Math.round(value * 100) / 100;

/** Fotografía del plano en el formato que acepta el servidor. */
function snapshot() {
    return {
        tables: tableNodes.value.map((table) => ({
            id: table.id,
            table_number: Number(table.table_number),
            guest_category_id: table.guest_category_id ?? null,
            capacity: table.capacity,
            shape: table.shape,
            width: table.width,
            height: table.height,
            position_x: round(table.x),
            position_y: round(table.y),
            floor: Number(table.floor || 1),
        })),
        spaces: spaceNodes.value.map((space) => ({
            id: space.id,
            name: space.name,
            type: space.type,
            width: space.width,
            height: space.height,
            position_x: round(space.x),
            position_y: round(space.y),
            floor: Number(space.floor || 1),
        })),
        guests: props.guests.map((guest) => ({
            id: guest.id,
            table_number: tableNumbers.value[guest.table_id] ?? null,
            seat_number: tableNumbers.value[guest.table_id] ? Number(guest.seat_number) : null,
        })),
    };
}

function restoreGeometry(state) {
    for (const [list, saved] of [[tableNodes.value, state.tables], [spaceNodes.value, state.spaces]]) {
        for (const item of list) {
            const previous = saved.find((entry) => entry.id === item.id);

            if (previous) {
                item.x = previous.position_x;
                item.y = previous.position_y;
                item.width = previous.width;
                item.height = previous.height;
            }
        }
    }
}

function syncLayout(result) {
    syncTables(result.tables);
    syncSpaces(result.spaces);
    emitTables();
    emitSpaces();
    selection.value = selection.value.filter((key) => nodes.value.some((node) => node.key === key));

    if (result.guests) {
        emit('guest-seats', result.guests);
        emit('guests-refresh');
    }
}

async function applySnapshot(state) {
    syncLayout(await requestJson(`/events/${props.event.id}/layout`, 'PUT', state));
}

/** Guarda solo la geometría: las sillas no se reescriben con datos que pueden estar atrasados. */
function saveGeometry(state) {
    return applySnapshot({ ...state, guests: [] });
}

const history = useFloorHistory(snapshot, applySnapshot);
const { canUndo, canRedo } = history;

/** Ejecuta las operaciones en orden y revierte el lienzo si el servidor las rechaza. */
function enqueue(task, failureTitle) {
    queue = queue.then(async () => {
        saveError.value = '';
        pendingRequests.value++;

        try {
            await task();
        } catch (error) {
            saveError.value = error.message;
            formVersion.value++;
            notify.error(failureTitle, error.message);
        } finally {
            pendingRequests.value--;
        }
    });

    return queue;
}

function perform(action, { before = null, guestIds = [], failureTitle = 'No fue posible guardar el cambio' } = {}) {
    flushNudge();
    const previous = before ?? snapshot();

    return enqueue(async () => {
        try {
            await action();
            history.record(previous, guestIds);
        } catch (error) {
            restoreGeometry(previous);

            throw error;
        }
    }, failureTitle);
}

function undo() {
    flushNudge();

    return enqueue(history.undo, 'No fue posible deshacer');
}

function redo() {
    flushNudge();

    return enqueue(history.redo, 'No fue posible rehacer');
}

function selectNode(item, isTable, event) {
    const key = keyOf(item, isTable);

    if (event.evt.shiftKey || event.evt.ctrlKey || event.evt.metaKey) {
        selection.value = selection.value.includes(key) ? selection.value.filter((entry) => entry !== key) : [...selection.value, key];
    } else {
        selection.value = [key];
    }
}

function selectedBoxes() {
    return selectedNodes.value.map((node) => boxOf(node.item, node.isTable));
}

function dragBound(item, position) {
    let wanted = { x: (position.x - view.x) / view.scale, y: (position.y - view.y) / view.scale };

    if (snapEnabled.value) {
        wanted = snapToGrid(wanted);
    }

    const others = boxes.value.filter((box) => !selection.value.includes(box.key));
    const aligned = snapEnabled.value ? alignToGuides(wanted, others) : { ...wanted, guideX: null, guideY: null };
    const result = resolveMove(selectedBoxes(), { x: aligned.x - item.x, y: aligned.y - item.y }, boxes.value, canvasHeight.value);
    const next = { x: item.x + result.x, y: item.y + result.y };

    blockedKey.value = result.blocker;
    guides.value = {
        x: aligned.guideX !== null && Math.abs(next.x - aligned.guideX) < 0.5 ? aligned.guideX : null,
        y: aligned.guideY !== null && Math.abs(next.y - aligned.guideY) < 0.5 ? aligned.guideY : null,
    };

    return { x: next.x * view.scale + view.x, y: next.y * view.scale + view.y };
}

function startDrag(item, isTable) {
    flushNudge();
    dragMaxHeight.value = canvasHeight.value;
    const key = keyOf(item, isTable);

    if (!selection.value.includes(key)) {
        selection.value = [key];
    }

    hover.value = null;
    dragState = { before: snapshot() };
}

function followDrag(item, event) {
    const deltaX = event.target.x() - item.x;
    const deltaY = event.target.y() - item.y;

    for (const node of selectedNodes.value) {
        node.item.x += deltaX;
        node.item.y += deltaY;
    }
}

function endDrag(item, isTable) {
    const before = dragState?.before;

    dragMaxHeight.value = null;
    dragState = null;
    blockedKey.value = null;
    guides.value = { x: null, y: null };

    if (!before) {
        return;
    }

    const previous = (isTable ? before.tables : before.spaces).find((entry) => entry.id === item.id);

    if (previous.position_x === round(item.x) && previous.position_y === round(item.y)) {
        return;
    }

    const moveOne = async () => {
        const url = `/events/${props.event.id}/${isTable ? `tables/${item.id}/position` : `spaces/${item.id}`}`;
        await requestJson(url, 'PATCH', { position_x: round(item.x), position_y: round(item.y) });
        item.position_x = round(item.x);
        item.position_y = round(item.y);
        emitTables();
        emitSpaces();
    };

    perform(selection.value.length > 1 ? () => saveGeometry(snapshot()) : moveOne, { before, failureTitle: 'No fue posible mover' });
}

const transformerConfig = computed(() => {
    const node = singleNode.value;
    const isStage = !node?.isTable && node?.item.type === 'main_stage';
    const minimum = node?.isTable || isStage ? 40 : 60;
    const maximum = node?.isTable ? 200 : 450;

    return {
        rotateEnabled: false,
        flipEnabled: false,
        keepRatio: node?.isTable === true && node.item.shape === 'round',
        enabledAnchors: ['top-left', 'top-right', 'bottom-left', 'bottom-right'],
        anchorSize: 10,
        padding: 6,
        ignoreStroke: true,
        anchorStroke: '#2563eb',
        borderStroke: '#2563eb',
        boundBoxFunc: (previous, next) => {
            const logicalWidth = next.width / view.scale;
            const logicalHeight = next.height / view.scale;
            const outOfBounds = logicalWidth < minimum - 1
                || logicalHeight < minimum - 1
                || logicalWidth > Math.min(maximum, canvasWidth) + 1
                || logicalHeight > Math.min(maximum, canvasHeight.value) + 1;

            return outOfBounds ? previous : next;
        },
    };
});

/** Las asas de tamaño acompañan al único elemento seleccionado. */
async function attachTransformer() {
    await nextTick();
    const transformer = transformerRef.value?.getNode();

    if (!transformer) {
        return;
    }

    const shape = singleNode.value && !props.readOnly ? transformer.getStage()?.findOne(`#${singleNode.value.key}`) : null;
    transformer.nodes(shape ? [shape] : []);
    transformer.forceUpdate();
}

watch(() => [selection.value, activeFloor.value, singleNode.value?.item.width, singleNode.value?.item.height, singleNode.value?.item.shape], attachTransformer, { deep: true });

function endResize(item, isTable, event) {
    const node = event.target;
    const before = snapshot();
    const isRound = isTable && item.shape === 'round';
    const isStage = !isTable && item.type === 'main_stage';
    const clamp = (value) => Math.round(Math.max(isTable || isStage ? 40 : 60, Math.min(isTable ? 200 : 600, value)));
    const width = clamp((isRound ? node.radius() * 2 : node.width()) * Math.abs(node.scaleX()));
    const height = isRound ? width : clamp(node.height() * Math.abs(node.scaleY()));

    node.scale({ x: 1, y: 1 });
    Object.assign(item, { width, height, x: round(node.x()), y: round(node.y()) });

    const box = boxOf(item, isTable);

    if (findBlocker(box, boxes.value) || isOutside(box)) {
        restoreGeometry(before);
        attachTransformer();
        notify.error('No hay espacio para ese tamaño', 'El elemento se encimaría o saldría del plano.');

        return;
    }

    const after = snapshot();
    perform(() => saveGeometry(after), { before, failureTitle: 'No fue posible cambiar el tamaño' });
}

function changeSelectedShape(event) {
    const shape = event.target.value;
    const before = snapshot();
    const after = snapshot();

    event.target.value = '';

    for (const node of selectedNodes.value.filter((entry) => entry.isTable)) {
        const table = after.tables.find((entry) => entry.id === node.item.id);
        Object.assign(table, { shape, ...(shape === 'round' ? { height: table.width } : {}) });
    }

    perform(() => saveGeometry(after), { before, failureTitle: 'No fue posible cambiar la forma' });
}

function nudge(deltaX, deltaY) {
    nudgeBefore ??= snapshot();
    const result = resolveMove(selectedBoxes(), { x: deltaX, y: deltaY }, boxes.value, canvasHeight.value);

    blockedKey.value = result.blocker;

    for (const node of selectedNodes.value) {
        node.item.x = round(node.item.x + result.x);
        node.item.y = round(node.item.y + result.y);
    }

    clearTimeout(nudgeTimer);
    nudgeTimer = setTimeout(flushNudge, 450);
}

function flushNudge() {
    if (!nudgeBefore) {
        return;
    }

    const before = nudgeBefore;

    nudgeBefore = null;
    blockedKey.value = null;
    clearTimeout(nudgeTimer);

    if (JSON.stringify(before) !== JSON.stringify(snapshot())) {
        const after = snapshot();
        perform(() => saveGeometry(after), { before, failureTitle: 'No fue posible mover' });
    }
}

function alignSelection(mode) {
    const before = snapshot();
    const list = selectedBoxes();
    const items = selectedNodes.value.map((node) => node.item);
    const average = (axis) => list.reduce((total, box) => total + box[axis], 0) / list.length;
    const targets = list.map((box) => ({ x: box.x, y: box.y }));

    if (mode === 'left' || mode === 'top') {
        const [axis, half] = mode === 'left' ? ['x', 'halfWidth'] : ['y', 'halfHeight'];
        const edge = Math.min(...list.map((box) => box[axis] - box[half]));
        targets.forEach((target, index) => { target[axis] = edge + list[index][half]; });
    } else if (mode === 'centerX' || mode === 'centerY') {
        const axis = mode === 'centerX' ? 'x' : 'y';
        const middle = average(axis);
        targets.forEach((target) => { target[axis] = middle; });
    } else {
        const axis = mode === 'distributeX' ? 'x' : 'y';
        const order = list.map((box, index) => index).sort((first, second) => list[first][axis] - list[second][axis]);
        const start = list[order[0]][axis];
        const step = (list[order.at(-1)][axis] - start) / (order.length - 1);
        order.forEach((index, position) => { targets[index][axis] = start + step * position; });
    }

    items.forEach((item, index) => {
        item.x = round(targets[index].x);
        item.y = round(targets[index].y);
    });

    const crowded = selectedBoxes().some((box) => findBlocker(box, boxes.value) || isOutside(box));

    if (crowded) {
        restoreGeometry(before);
        notify.error('No hay espacio para alinear', 'Los elementos se encimarían. Sepáralos o prueba otra alineación.');

        return;
    }

    const after = snapshot();
    perform(() => saveGeometry(after), { before, failureTitle: 'No fue posible alinear' });
}

function duplicateSelection() {
    if (!selectedNodes.value.length || props.readOnly) {
        return;
    }

    const sources = selectedNodes.value.filter((node) => node.item.type !== 'main_stage');

    perform(async () => {
        const created = [];
        const duplicate = async ({ item, isTable }) => {
            const box = boxOf(item, isTable);
            const step = box.halfWidth * 2 + 12;
            const x = [item.x + step, item.x - step].find((value) => value >= box.halfWidth && value <= CANVAS_WIDTH - box.halfWidth);
            const saved = await requestJson(`/events/${props.event.id}/${isTable ? 'tables' : 'spaces'}`, 'POST', {
                ...(isTable ? { capacity: item.capacity, shape: item.shape } : { name: item.name, type: item.type }),
                width: item.width,
                height: item.height,
                ...(x === undefined ? {} : { position_x: round(x), position_y: round(item.y) }),
            });
            const list = isTable ? tableNodes.value : spaceNodes.value;
            list.push(isTable ? normalizeTable(saved, list.length) : normalizeSpace(saved, list.length));
            created.push(keyOf(saved, isTable));
        };

        try {
            for (const source of sources) {
                await duplicate(source);
            }
        } catch (error) {
            if (!created.length) {
                throw error;
            }

            // Lo ya creado se conserva y puede deshacerse.
            notify.error('Solo se duplicó una parte', error.message);
        }

        selection.value = created;
        emitTables();
        emitSpaces();
    }, { failureTitle: 'No fue posible duplicar' });
}

function applyTemplate() {
    const label = templateOptions.find((option) => option.value === chosenTemplate.value)?.label;

    perform(async () => {
        syncLayout(await requestJson(`/events/${props.event.id}/layout/template`, 'POST', { template: chosenTemplate.value }));
        fitWidth();
        notify.success('Plantilla aplicada', `${label}. Usa Ctrl+Z para deshacer.`);
    }, { failureTitle: 'No fue posible aplicar la plantilla' });
}

function arrangeLayout() {
    perform(async () => {
        const result = await requestJson(`/events/${props.event.id}/layout/arrange`, 'POST');
        syncLayout(result);
        notify.success('Plano acomodado', `${result.moved} elementos reubicados.`);
    }, { failureTitle: 'No fue posible acomodar el plano' });
}

function guestById(id) {
    return props.guests.find((guest) => guest.id === id) ?? null;
}

function placeGuest(guestId, table, seatNumber) {
    const guest = guestById(guestId);
    const occupant = guestForSeat(table, seatNumber);

    if (!guest || props.readOnly || occupant?.id === guestId) {
        return;
    }

    if (guest.invitation_status === 'rejected') {
        notify.error('No asistirá', `${guest.name} rechazó la invitación: no se le puede asignar silla.`);

        return;
    }

    const changes = [{ id: guestId, table_number: Number(table.table_number), seat_number: seatNumber }];

    if (occupant) {
        // Si quien llega ya tenía silla, intercambian lugares.
        const previousTable = tableNumbers.value[guest.table_id] ?? null;
        changes.push({ id: occupant.id, table_number: previousTable, seat_number: previousTable ? Number(guest.seat_number) : null });
    }

    changeSeats(changes);
}

function unseatGuest(guestId) {
    changeSeats([{ id: guestId, table_number: null, seat_number: null }]);
}

function changeSeats(changes) {
    const state = { ...snapshot(), guests: changes };

    perform(() => applySnapshot(state), { guestIds: changes.map((change) => change.id), failureTitle: 'No fue posible cambiar la silla' });
}

function firstFreeSeat(table) {
    return Array.from({ length: table.capacity }, (_, index) => index + 1).find((seat) => !guestForSeat(table, seat)) ?? null;
}

function selectGuest(guestId) {
    selectedGuestId.value = selectedGuestId.value === guestId ? null : guestId;
    const table = tableNodes.value.find((node) => node.id === Number(guestById(guestId)?.table_id));

    if (selectedGuestId.value && table) {
        centerOn(table);
    }
}

function clickSeat(table, seatNumber) {
    selection.value = [keyOf(table, true)];

    if (selectedGuestId.value && !props.readOnly) {
        placeGuest(selectedGuestId.value, table, seatNumber);
        selectedGuestId.value = null;
    } else {
        selectedGuestId.value = guestForSeat(table, seatNumber)?.id ?? null;
    }
}

function showSeatTooltip(table, seatNumber, event) {
    const pointer = event.target.getStage().getPointerPosition();

    hover.value = { x: pointer.x, y: pointer.y, tableId: table.id, seatNumber };
}

const tooltip = computed(() => {
    const table = tableNodes.value.find((node) => node.id === hover.value?.tableId);

    if (!table) {
        return null;
    }

    const guest = guestForSeat(table, hover.value.seatNumber);

    return {
        x: hover.value.x,
        y: hover.value.y,
        title: guest?.name ?? 'Silla libre',
        detail: `Mesa ${table.table_number}, silla ${hover.value.seatNumber}${guest?.category?.name ? ` · ${guest.category.name}` : ''}`,
    };
});

/** Silla bajo el puntero o, si se suelta sobre la mesa, su primera silla libre. */
function dropTargetAt(event) {
    const point = toLogical(event.clientX, event.clientY);

    for (const table of tableNodes.value) {
        for (let seat = 1; seat <= table.capacity; seat++) {
            const position = seatPosition(table, seat);

            if (Math.hypot(position.x - point.x, position.y - point.y) <= 13) {
                return { table, seat };
            }
        }
    }

    const table = tableNodes.value.find((node) => Math.abs(node.x - point.x) <= node.width / 2 && Math.abs(node.y - point.y) <= node.height / 2);
    const seat = table ? firstFreeSeat(table) : null;

    return table && seat ? { table, seat } : null;
}

function dragGuestOver(event) {
    if (!draggingGuestId.value) {
        return;
    }

    const target = dropTargetAt(event);
    dropSeat.value = target ? `${target.table.id}-${target.seat}` : null;
}

function dropGuest(event) {
    const guestId = draggingGuestId.value ?? Number(event.dataTransfer.getData('text/plain'));
    const target = dropTargetAt(event);

    endGuestDrag();

    if (target) {
        placeGuest(guestId, target.table, target.seat);
    } else if (guestId) {
        notify.error('Suelta sobre una silla', 'Acerca al invitado a una silla o a una mesa con lugar libre.');
    }
}

function endGuestDrag() {
    draggingGuestId.value = null;
    dropSeat.value = null;
}

function handleKeydown(event) {
    if (pendingDeletion.value || event.target.closest?.('input, select, textarea, [contenteditable]')) {
        return;
    }

    const key = event.key.toLowerCase();
    const hasModifier = event.ctrlKey || event.metaKey;
    const isOnCanvas = document.activeElement === container.value;

    if (key === 'escape') {
        if (isFullscreen.value) {
            toggleFullscreen();

            return;
        }

        selection.value = [];
        selectedGuestId.value = null;

        return;
    }

    if (props.readOnly) {
        return;
    }

    if (hasModifier && (key === 'z' || key === 'y')) {
        event.preventDefault();
        (key === 'y' || event.shiftKey) ? redo() : undo();
    } else if ((key === 'delete' || key === 'backspace') && isOnCanvas && selection.value.length) {
        event.preventDefault();
        requestDeleteSelection();
    } else if (hasModifier && key === 'd' && selection.value.length) {
        event.preventDefault();
        duplicateSelection();
    } else if (hasModifier && key === 'a' && isOnCanvas) {
        event.preventDefault();
        selection.value = nodes.value.map((node) => node.key);
    } else if (isOnCanvas && key.startsWith('arrow') && selection.value.length) {
        event.preventDefault();
        const step = event.shiftKey ? GRID_STEP : 1;
        const [deltaX, deltaY] = { arrowleft: [-step, 0], arrowright: [step, 0], arrowup: [0, -step], arrowdown: [0, step] }[key];
        nudge(deltaX, deltaY);
    }
}

function focusCanvas() {
    container.value.focus({ preventScroll: true });
}

function stageClick(event) {
    if (event.target === event.target.getStage()) {
        selection.value = [];
        selectedGuestId.value = null;
    }
}

function followPan(event) {
    if (event.target === event.target.getStage()) {
        view.x = event.target.x();
        view.y = event.target.y();
        hover.value = null;
    }
}

onMounted(() => window.addEventListener('keydown', handleKeydown));
onBeforeUnmount(() => {
    flushNudge();
    window.removeEventListener('keydown', handleKeydown);
});

const venueCapacity = computed(() => Number(localVenue.value?.capacity) || 0);
const isOverVenue = computed(() => venueCapacity.value > 0 && canvasStats.value.capacity > venueCapacity.value);

const canvasStats = computed(() => {
    const tableIds = new Set(tableNodes.value.map((table) => Number(table.id)));
    const capacity = tableNodes.value.reduce((total, table) => total + Number(table.capacity || 0), 0);
    const assigned = props.guests.filter((guest) => tableIds.has(Number(guest.table_id))).length;

    return {
        tables: tableNodes.value.length,
        capacity,
        assigned,
        occupancy: capacity > 0 ? Math.round((assigned / capacity) * 100) : 0,
    };
});

function emitTables() {
    emit('tables-change', tableNodes.value.map((table) => ({
        ...table,
        position_x: table.x,
        position_y: table.y,
    })));
}

function emitSpaces() {
    emit('spaces-change', spaceNodes.value.map((space) => ({
        ...space,
        position_x: space.x,
        position_y: space.y,
    })));
}

function spaceType(value) {
    if (value === 'main_stage') {
        return mainStagePreset;
    }

    return spaceTypeOptions.find((option) => option.value === value) ?? spaceTypeOptions[spaceTypeOptions.length - 1];
}

function guestForSeat(table, seatNumber) {
    return props.guests.find((guest) => Number(guest.table_id) === Number(table.id) && Number(guest.seat_number) === Number(seatNumber)) ?? null;
}

function getCookie(name) {
    const cookie = document.cookie.split('; ').find((item) => item.startsWith(`${name}=`));

    return cookie ? decodeURIComponent(cookie.split('=').slice(1).join('=')) : '';
}

function getValidationMessage(responseData) {
    return Object.values(responseData.errors ?? {})[0]?.[0]
        || responseData.message
        || 'No fue posible completar la operación.';
}

async function requestJson(url, method, body) {
    const headers = {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-XSRF-TOKEN': getCookie('XSRF-TOKEN'),
    };

    if (body) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        body: body ? JSON.stringify(body) : undefined,
    });
    const responseData = await response.json().catch(() => ({}));

    if (!response.ok) {
        throw new Error(getValidationMessage(responseData));
    }

    return responseData;
}

function patchTable(table, changes) {
    const guestIds = changes.capacity === undefined
        ? []
        : props.guests.filter((guest) => Number(guest.table_id) === table.id && Number(guest.seat_number) > changes.capacity).map((guest) => guest.id);

    return perform(async () => {
        const savedTable = await requestJson(`/events/${props.event.id}/tables/${table.id}`, 'PATCH', changes);
        const index = tableNodes.value.findIndex((node) => node.id === savedTable.id);

        if (index !== -1) {
            tableNodes.value[index] = normalizeTable({ ...tableNodes.value[index], ...savedTable }, index);
        }

        emitTables();

        if (changes.capacity !== undefined) {
            emit('guests-refresh');
        }
    }, { guestIds, failureTitle: 'No fue posible aplicar el cambio' });
}

function isInactiveFloor(item) {
    return isTwoFloors.value && Number(item.floor || 1) !== activeFloor.value;
}

function switchFloor(floor) {
    activeFloor.value = floor;
    selection.value = [];
    selectedGuestId.value = null;
}

async function moveTableFloor(table) {
    const targetFloor = Number(table.floor || 1) === 1 ? 2 : 1;

    await patchTable(table, { floor: targetFloor });
    activeFloor.value = targetFloor;
    notify.success(`Mesa ${table.table_number} movida`, `Ahora se encuentra en el Piso ${targetFloor} (P${targetFloor}).`);
}

async function saveCustomArea() {
    if (isUpdatingArea.value) {
        return;
    }

    isUpdatingArea.value = true;
    saveError.value = '';

    try {
        const result = await requestJson(`/events/${props.event.id}`, 'PATCH', {
            venue_id: null,
            custom_width_m: Number(areaWidthInput.value),
            custom_height_m: Number(areaHeightInput.value),
        });
        localVenue.value = null;
        customWidthM.value = Number(result.custom_width_m ?? areaWidthInput.value);
        customHeightM.value = Number(result.custom_height_m ?? areaHeightInput.value);
        showAreaForm.value = false;
        showVenueForm.value = false;
        emit('event-updated', {
            venue: null,
            venue_id: null,
            custom_width_m: customWidthM.value,
            custom_height_m: customHeightM.value,
        });
        notify.success('Espacio propio guardado', `Área de ${customWidthM.value} × ${customHeightM.value} m configurada.`);
    } catch (error) {
        saveError.value = error.message;
        notify.error('No se pudo guardar el área', error.message);
    } finally {
        isUpdatingArea.value = false;
    }
}

async function assignVenue() {
    if (isUpdatingArea.value || !selectedVenueId.value) {
        return;
    }

    isUpdatingArea.value = true;
    saveError.value = '';

    try {
        const result = await requestJson(`/events/${props.event.id}`, 'PATCH', {
            venue_id: Number(selectedVenueId.value),
        });
        localVenue.value = result.venue ?? props.venues.find((v) => v.id === Number(selectedVenueId.value)) ?? null;
        customWidthM.value = null;
        customHeightM.value = null;
        showVenueForm.value = false;
        showAreaForm.value = false;
        activeFloor.value = 1;
        if (result.tables || result.event_spaces) {
            syncLayout({ tables: result.tables ?? props.tables, spaces: result.event_spaces ?? props.spaces });
        }
        emit('event-updated', {
            venue: localVenue.value,
            venue_id: localVenue.value?.id ?? Number(selectedVenueId.value),
            custom_width_m: null,
            custom_height_m: null,
        });
        notify.success('Salón asignado', `${localVenue.value?.name ?? 'Salón'} aplicado al croquis 2D.`);
    } catch (error) {
        saveError.value = error.message;
        notify.error('No se pudo asignar el salón', error.message);
    } finally {
        isUpdatingArea.value = false;
    }
}

function addTable() {
    return perform(async () => {
        const savedTable = await requestJson(`/events/${props.event.id}/tables`, 'POST', { capacity: 8, shape: 'round', width: 76, height: 76, floor: activeFloor.value });

        tableNodes.value.push(normalizeTable(savedTable, tableNodes.value.length));
        selection.value = [keyOf(savedTable, true)];
        emitTables();
        notify.success('Mesa agregada', `Mesa ${savedTable.table_number}`);
    }, { failureTitle: 'No fue posible agregar la mesa' });
}

function deleteTable(table) {
    const guestIds = props.guests.filter((guest) => Number(guest.table_id) === table.id).map((guest) => guest.id);

    return perform(async () => {
        await requestJson(`/events/${props.event.id}/tables/${table.id}`, 'DELETE');
        tableNodes.value = tableNodes.value.filter((node) => node.id !== table.id);
        selection.value = [];
        emitTables();
        emit('guest-seats', guestIds.map((id) => ({ id, table_id: null, seat_number: null })));
        emit('guests-refresh');
        notify.success('Mesa eliminada', `Mesa ${table.table_number}`);
    }, { guestIds, failureTitle: 'No fue posible eliminar la mesa' });
}

function patchSpace(space, changes) {
    return perform(async () => {
        const savedSpace = await requestJson(`/events/${props.event.id}/spaces/${space.id}`, 'PATCH', changes);
        const index = spaceNodes.value.findIndex((node) => node.id === savedSpace.id);

        if (index !== -1) {
            spaceNodes.value[index] = normalizeSpace({ ...spaceNodes.value[index], ...savedSpace }, index);
        }

        emitSpaces();
    }, { failureTitle: 'No fue posible aplicar el cambio' });
}

function changeSpaceType(space, event) {
    const preset = spaceType(event.target.value);

    patchSpace(space, { type: preset.value, width: preset.width, height: preset.height });
}

function addSpace() {
    const preset = spaceType(newSpaceType.value);

    return perform(async () => {
        const savedSpace = await requestJson(`/events/${props.event.id}/spaces`, 'POST', { name: preset.label, type: preset.value, width: preset.width, height: preset.height, floor: activeFloor.value });

        spaceNodes.value.push(normalizeSpace(savedSpace, spaceNodes.value.length));
        selection.value = [keyOf(savedSpace, false)];
        emitSpaces();
        if (savedSpace.type === 'main_stage' && !availableSpaceOptions.value.some((opt) => opt.value === newSpaceType.value)) {
            newSpaceType.value = 'bar';
        }
        notify.success('Espacio agregado', savedSpace.name);
    }, { failureTitle: 'No fue posible agregar el espacio' });
}

function deleteSpace(space) {
    return perform(async () => {
        await requestJson(`/events/${props.event.id}/spaces/${space.id}`, 'DELETE');
        spaceNodes.value = spaceNodes.value.filter((node) => node.id !== space.id);
        selection.value = [];
        emitSpaces();
        notify.success('Espacio eliminado', space.name);
    }, { failureTitle: 'No fue posible eliminar el espacio' });
}

/** Todos los elementos seleccionados (incluyendo el escenario principal) pueden eliminarse. */
const deletableNodes = computed(() => selectedNodes.value);

/** Pide confirmación para eliminar todo lo seleccionado. */
function requestDeleteSelection() {
    const targets = deletableNodes.value;

    if (!targets.length || props.readOnly) {
        return;
    }

    if (targets.length === 1) {
        requestDelete(targets[0].item, targets[0].isTable ? 'table' : 'space');
    } else {
        requestDelete(targets, 'selection');
    }
}

/** Elimina varias mesas y espacios en un solo paso, que puede deshacerse. */
function deleteNodes(targets) {
    const idsOf = (isTable) => new Set(targets.filter((node) => node.isTable === isTable).map((node) => node.item.id));
    const tableIds = idsOf(true);
    const spaceIds = idsOf(false);
    const guestIds = props.guests.filter((guest) => tableIds.has(Number(guest.table_id))).map((guest) => guest.id);
    const current = snapshot();
    const state = {
        tables: current.tables.filter((table) => !tableIds.has(table.id)),
        spaces: current.spaces.filter((space) => !spaceIds.has(space.id)),
        guests: [],
    };

    return perform(async () => {
        await applySnapshot(state);
        notify.success('Elementos eliminados', `${targets.length} elementos quitados del plano.`);
    }, { guestIds, failureTitle: 'No fue posible eliminar la selección' });
}

function requestDelete(tableOrSpace, type) {
    if (isSaving.value) {
        return;
    }

    pendingDeletion.value = { type, item: tableOrSpace };
}

function cancelDelete() {
    if (!isSaving.value) {
        pendingDeletion.value = null;
    }
}

async function confirmDelete() {
    const target = pendingDeletion.value;

    if (!target) {
        return;
    }

    if (target.type === 'selection') {
        await deleteNodes(target.item);
    } else if (target.type === 'table') {
        await deleteTable(target.item);
    } else {
        await deleteSpace(target.item);
    }

    pendingDeletion.value = null;
}

const deletionTitle = computed(() => ({ space: 'Eliminar espacio', selection: 'Eliminar selección' })[pendingDeletion.value?.type] ?? 'Eliminar mesa');
const deletionMessage = computed(() => {
    const target = pendingDeletion.value;

    if (!target) {
        return '';
    }

    if (target.type === 'selection') {
        return `Se eliminarán ${target.item.length} elementos del plano y se liberarán los asientos de sus mesas. Puedes recuperarlos con Deshacer mientras sigas en el plano.`;
    }

    return target.type === 'space'
        ? `Se eliminará «${target.item.name}» del plano. Puedes recuperarlo con Deshacer mientras sigas en el plano.`
        : `Se eliminará la mesa ${target.item.table_number} del plano y se liberarán sus asientos. Puedes recuperarla con Deshacer mientras sigas en el plano.`;
});

const categoryFillColors = {
    '#3B82F6': '#dbeafe',
    '#8B5CF6': '#ede9fe',
    '#10B981': '#d1fae5',
    '#F59E0B': '#fef3c7',
    '#EC4899': '#fce7f3',
};

function tableConfig(table) {
    const inactive = isInactiveFloor(table);
    const identity = { id: keyOf(table, true) };
    const isSelected = !inactive && selection.value.includes(keyOf(table, true));
    const isHighlighted = !inactive && highlightedTableIds.value.has(table.id);
    const categoryColor = table.guest_category?.color;
    const isPriority = Number(table.guest_category?.priority) === 1;
    const defaultStroke = isPriority ? '#2563eb' : '#7c3aed';
    const defaultFill = isPriority ? '#dbeafe' : '#ede9fe';
    const strokeColor = inactive ? '#94a3b8' : (categoryColor || defaultStroke);
    const fillColor = inactive ? '#e2e8f0' : (categoryColor ? (categoryFillColors[categoryColor] ?? '#f1f5f9') : defaultFill);
    const selectedStroke = strokeColor === '#F59E0B' ? '#0f172a' : '#f59e0b';
    const isBlocking = !inactive && blockedKey.value === `table-${table.id}`;

    return {
        ...identity,
        x: table.x,
        y: table.y,
        scaleX: 1,
        scaleY: 1,
        fill: fillColor,
        stroke: isBlocking ? '#dc2626' : isHighlighted ? '#ea580c' : isSelected ? selectedStroke : strokeColor,
        strokeWidth: isHighlighted ? 7 : isBlocking || isSelected ? 5 : 3,
        opacity: inactive ? 0.35 : 1,
        shadowColor: '#ea580c',
        shadowBlur: isHighlighted ? 24 : 0,
        listening: !inactive,
        draggable: !props.readOnly && !inactive,
        dragBoundFunc: (position) => dragBound(table, position),
    };
}

function labelConfig(table) {
    const inactive = isInactiveFloor(table);
    const width = Number(table.width) || 76;

    return {
        x: table.x - width / 2 + 6,
        y: table.y - 12,
        width: width - 12,
        text: `Mesa ${table.table_number}\n${table.capacity} personas`,
        align: 'center',
        fontSize: 11,
        lineHeight: 1.35,
        fill: inactive ? '#64748b' : '#0f172a',
        opacity: inactive ? 0.45 : 1,
        listening: false,
    };
}

function spaceConfig(space) {
    const inactive = isInactiveFloor(space);
    const preset = spaceType(space.type);
    const isSelected = !inactive && selection.value.includes(keyOf(space, false));

    return {
        id: keyOf(space, false),
        x: space.x,
        y: space.y,
        scaleX: 1,
        scaleY: 1,
        width: Number(space.width) || preset.width,
        height: Number(space.height) || preset.height,
        offsetX: (Number(space.width) || preset.width) / 2,
        offsetY: (Number(space.height) || preset.height) / 2,
        fill: inactive ? '#e2e8f0' : preset.color,
        stroke: inactive ? '#94a3b8' : blockedKey.value === `space-${space.id}` ? '#dc2626' : isSelected ? '#f59e0b' : preset.stroke,
        strokeWidth: !inactive && (blockedKey.value === `space-${space.id}` || isSelected) ? 5 : 2,
        opacity: inactive ? 0.35 : 1,
        cornerRadius: 10,
        listening: !inactive,
        draggable: !props.readOnly && !inactive,
        dragBoundFunc: (position) => dragBound(space, position),
    };
}

function spaceLabelConfig(space) {
    const inactive = isInactiveFloor(space);
    const width = Number(space.width) || spaceType(space.type).width;

    return {
        x: space.x - width / 2 + 6,
        y: space.y - 8,
        width: width - 12,
        text: space.name,
        align: 'center',
        fontSize: 12,
        fontStyle: 'bold',
        fill: inactive ? '#64748b' : space.type === 'main_stage' ? '#ffffff' : '#0f172a',
        opacity: inactive ? 0.45 : 1,
        listening: false,
    };
}

function seatPosition(table, seatNumber) {
    const capacity = Math.max(Number(table.capacity) || 8, 1);

    if (table.shape === 'round') {
        const angle = ((seatNumber - 1) / capacity) * Math.PI * 2 - Math.PI / 2;
        const radius = Number(table.width) / 2 + 18;

        return { x: table.x + Math.cos(angle) * radius, y: table.y + Math.sin(angle) * radius };
    }

    const topSeats = Math.ceil(capacity / 2);
    const isTop = seatNumber <= topSeats;
    const sideNumber = isTop ? seatNumber : seatNumber - topSeats;
    const sideSeats = isTop ? topSeats : capacity - topSeats;

    return {
        // Separación mínima para que las sillas no se encimen en mesas angostas.
        x: table.x + (sideNumber - (sideSeats + 1) / 2) * Math.max(19, Number(table.width) / (sideSeats + 1)),
        y: table.y + (isTop ? -1 : 1) * (Number(table.height) / 2 + 18),
    };
}

function seatConfig(table, seatNumber, guest) {
    const inactive = isInactiveFloor(table);
    const isOccupied = guest !== null;
    const isDropTarget = !inactive && dropSeat.value === `${table.id}-${seatNumber}`;
    const isMatch = !inactive && isOccupied && matchedGuestIds.value.has(guest.id);

    return {
        ...seatPosition(table, seatNumber),
        radius: isDropTarget || isMatch ? 12 : 9,
        fill: inactive ? '#e2e8f0' : isOccupied ? guest.category?.color || '#475569' : '#ffffff',
        stroke: inactive ? '#cbd5e1' : isDropTarget ? '#2563eb' : isMatch ? '#ea580c' : isOccupied ? '#0f172a' : '#94a3b8',
        strokeWidth: isDropTarget || isMatch ? 4 : isOccupied ? 1.5 : 2,
        opacity: inactive ? 0.35 : 1,
        listening: !inactive,
    };
}

function seatLabelConfig(table, seatNumber, guest) {
    const inactive = isInactiveFloor(table);
    const config = seatConfig(table, seatNumber, guest);

    return {
        x: config.x - 5,
        y: config.y - 6,
        width: 10,
        text: String(seatNumber),
        align: 'center',
        fontSize: 9,
        fontStyle: 'bold',
        fill: inactive ? '#94a3b8' : guest !== null ? '#ffffff' : '#475569',
        opacity: inactive ? 0.45 : 1,
        listening: false,
    };
}
</script>

<template>
    <section class="space-y-5" aria-label="Lienzo del salón">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-blue-600">Distribución del salón</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-950">{{ event.name }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ readOnly ? 'Consulta la ubicación de mesas e invitados. Solo lectura.' : 'Edita mesas, espacios y sillas; los cambios se guardan al instante.' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <p v-if="!readOnly" class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500" aria-live="polite">
                    <LoadingSpinner v-if="isSaving" :size="13" label="Guardando cambios" />
                    <AppIcon v-else name="check" :size="13" class="text-emerald-500" />
                    {{ isSaving ? 'Guardando…' : 'Cambios guardados automáticamente' }}
                </p>
                <button type="button" class="grid size-11 place-items-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-slate-200" aria-label="Cerrar lienzo" @click="emit('close')">
                    <AppIcon name="x" :size="18" />
                </button>
            </div>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Mesas</p>
                <p class="mt-1 text-xl font-bold text-slate-950">{{ canvasStats.tables }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Capacidad</p>
                <p class="mt-1 text-xl font-bold" :class="isOverVenue ? 'text-rose-600' : 'text-slate-950'">{{ canvasStats.capacity }}<span v-if="venueCapacity" class="ml-1 text-xs font-semibold text-slate-500">/ cupo del salón {{ venueCapacity }}</span></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Asignados</p>
                <p class="mt-1 text-xl font-bold text-emerald-600">{{ canvasStats.assigned }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <div class="flex items-center justify-between gap-2"><p class="text-xs font-semibold text-slate-500">Ocupación</p><span class="text-xs font-bold text-blue-600">{{ canvasStats.occupancy }}%</span></div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-500 transition-[width] duration-500" :style="{ width: `${canvasStats.occupancy}%` }"></div></div>
            </div>
        </div>

        <p v-if="!readOnly && isOverVenue" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900" role="status">
            <AppIcon name="alert-triangle" :size="16" />Hay más sillas que el cupo del salón. Selecciona las mesas sobrantes y usa «Eliminar»; ajusta el total de invitados en Info.
        </p>

        <div v-if="!readOnly && !localVenue" class="space-y-3 rounded-2xl border border-blue-200 bg-blue-50/70 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-slate-950">
                        {{ needsSpaceChoice ? 'No elegiste salón de proveedores' : `Espacio propio: ${customWidthM} × ${customHeightM} metros` }}
                    </p>
                    <p class="text-xs text-slate-600">
                        {{ needsSpaceChoice ? 'Elige si deseas solicitar uno de nuestros salones o definir las medidas de tu propio espacio.' : 'El recuadro representativo (máx. 20×20) incluye reglas métricas arriba y a un lado como guía.' }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-blue-300 bg-white px-4 text-xs font-bold text-blue-700 hover:bg-blue-50" @click="showVenueForm = !showVenueForm; showAreaForm = false">
                        <AppIcon name="building" :size="14" />Solicitar salón
                    </button>
                    <button type="button" class="inline-flex min-h-10 items-center gap-2 rounded-xl bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700" @click="showAreaForm = !showAreaForm; showVenueForm = false">
                        <AppIcon name="layout-grid" :size="14" />{{ needsSpaceChoice ? 'Tendré mi espacio propio' : 'Ajustar medidas' }}
                    </button>
                </div>
            </div>

            <form v-if="showAreaForm" class="flex flex-wrap items-end gap-3 rounded-xl border border-blue-100 bg-white p-3.5" @submit.prevent="saveCustomArea">
                <label class="w-36 space-y-1 text-xs font-bold text-slate-700">Ancho (metros)
                    <input v-model.number="areaWidthInput" type="number" min="2" max="500" step="0.5" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-normal">
                </label>
                <label class="w-36 space-y-1 text-xs font-bold text-slate-700">Largo (metros)
                    <input v-model.number="areaHeightInput" type="number" min="2" max="500" step="0.5" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-normal">
                </label>
                <button type="submit" :disabled="isUpdatingArea" class="min-h-10 rounded-lg bg-blue-600 px-4 text-xs font-bold text-white hover:bg-blue-700 disabled:opacity-60">
                    {{ isUpdatingArea ? 'Guardando…' : 'Aplicar medidas' }}
                </button>
            </form>

            <form v-if="showVenueForm" class="flex flex-wrap items-end gap-3 rounded-xl border border-blue-100 bg-white p-3.5" @submit.prevent="assignVenue">
                <label class="min-w-64 flex-1 space-y-1 text-xs font-bold text-slate-700">Selecciona un salón disponible
                    <select v-model="selectedVenueId" required class="w-full rounded-lg border border-slate-200 px-3 py-2 text-sm font-normal">
                        <option disabled value="">Elige un salón…</option>
                        <option v-for="venue in venues" :key="venue.id" :value="venue.id" :disabled="venue.capacity < event.guest_count">
                            {{ venue.name }} ({{ venue.capacity }} personas){{ venue.capacity < event.guest_count ? ' · Cupo insuficiente' : '' }}
                        </option>
                    </select>
                </label>
                <button type="submit" :disabled="isUpdatingArea || !selectedVenueId" class="min-h-10 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-60">
                    {{ isUpdatingArea ? 'Aplicando…' : 'Usar este salón' }}
                </button>
            </form>
        </div>

        <p v-if="overPhysicalArea" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-900" role="status">
            <AppIcon name="alert-triangle" :size="16" />En {{ customAreaMetrics.wM }} × {{ customAreaMetrics.hM }} m caben aprox. {{ customAreaMetrics.physicalMaxTables }} mesas circulares estándar sin colisiones. Tu evento tiene {{ tableNodes.length }} mesas; ajusta las medidas si necesitas más espacio.
        </p>

        <div v-if="isTwoFloors" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-1" aria-hidden="true">
                    <span class="h-6 w-5 rounded border border-slate-300 bg-slate-100"></span>
                    <span class="h-6 w-6 rounded border-2 border-emerald-500 bg-emerald-50"></span>
                    <span class="h-6 w-5 rounded border border-slate-300 bg-slate-100"></span>
                </div>
                <div>
                    <p class="text-xs font-bold text-slate-900">Salón de 2 pisos · Vista General</p>
                    <p class="text-[11px] text-slate-500">P1: {{ floorCounts.p1 }} mesas · P2: {{ floorCounts.p2 }} mesas. El piso inactivo aparece en gris y bloqueado.</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5" role="group" aria-label="Selector de pisos">
                <button
                    type="button"
                    class="min-h-10 rounded-xl px-4 text-xs font-bold transition"
                    :class="activeFloor === 1 ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'"
                    @click="switchFloor(1)"
                >P1 · Planta Baja</button>
                <button
                    type="button"
                    class="min-h-10 rounded-xl px-4 text-xs font-bold transition"
                    :class="activeFloor === 2 ? 'bg-blue-600 text-white shadow-sm' : 'border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100'"
                    @click="switchFloor(2)"
                >P2 · Planta Alta</button>
            </div>
        </div>

        <div v-if="!readOnly && misplacedCount" class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
            <span class="inline-flex items-center gap-2 font-semibold"><AppIcon name="alert-triangle" :size="16" />{{ misplacedCount }} elementos están encimados o fuera del plano.</span>
            <button type="button" class="min-h-10 rounded-lg bg-amber-600 px-4 text-xs font-bold text-white hover:bg-amber-700 disabled:opacity-60" :disabled="isSaving" @click="arrangeLayout">Acomodar automáticamente</button>
        </div>

        <div ref="fullscreenTarget" class="flex flex-col gap-3" :class="{ 'fixed inset-0 z-50 overflow-hidden bg-slate-50 p-4': isFullscreen }">
            <ConfirmDialog
                :open="Boolean(pendingDeletion)"
                :title="deletionTitle"
                :message="deletionMessage"
                :loading="isSaving"
                @confirm="confirmDelete"
                @cancel="cancelDelete"
            />

            <div v-if="!readOnly" class="flex flex-wrap items-center gap-2" role="toolbar" aria-label="Herramientas del plano">
                <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-blue-600 px-4 text-sm font-bold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:bg-slate-300" :disabled="isSaving" @click="addTable">
                    <AppIcon name="plus" :size="16" />Agregar mesa
                </button>
                <select v-model="newSpaceType" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50" aria-label="Tipo de espacio a agregar">
                    <option v-for="option in availableSpaceOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
                <button type="button" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-emerald-600 px-4 text-sm font-bold text-white transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-100 disabled:bg-slate-300" :disabled="isSaving" @click="addSpace">
                    <AppIcon name="plus" :size="16" />Agregar espacio
                </button>
                <span class="mx-1 hidden h-7 w-px bg-slate-200 sm:block"></span>
                <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:text-slate-700" :disabled="!canUndo || isSaving" title="Deshacer (Ctrl+Z)" @click="undo">↶ Deshacer</button>
                <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:text-slate-700" :disabled="!canRedo || isSaving" title="Rehacer (Ctrl+Y)" @click="redo">↷ Rehacer</button>
                <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:text-slate-700" :disabled="!selectedNodes.length || isSaving" title="Duplicar (Ctrl+D)" @click="duplicateSelection"><AppIcon name="copy" :size="14" />Duplicar</button>
                <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl bg-rose-600 px-3 text-xs font-bold text-white transition hover:bg-rose-700 focus:outline-none focus:ring-4 focus:ring-rose-100 disabled:cursor-not-allowed disabled:opacity-40" :disabled="!deletableNodes.length || isSaving" title="Eliminar mesas o espacios seleccionados (Supr)" @click="requestDeleteSelection"><AppIcon name="trash" :size="14" />Eliminar{{ deletableNodes.length > 1 ? ` (${deletableNodes.length})` : '' }}</button>
                <span class="mx-1 hidden h-7 w-px bg-slate-200 sm:block"></span>
                <select v-model="chosenTemplate" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50" aria-label="Plantilla de acomodo">
                    <option v-for="option in templateOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
                <button type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:text-slate-700" :disabled="!tableNodes.length || isSaving" @click="applyTemplate"><AppIcon name="layout-grid" :size="14" />Aplicar plantilla</button>
                <label class="ml-auto inline-flex min-h-11 cursor-pointer items-center gap-2 text-xs font-bold text-slate-600">
                    <input v-model="snapEnabled" type="checkbox" class="size-4 rounded border-slate-300 text-blue-600">
                    Imán y guías
                </label>
            </div>

            <div v-if="!readOnly && selectedNodes.length > 1" class="flex flex-wrap items-center gap-2 rounded-xl border border-blue-200 bg-blue-50 px-3 py-2" role="toolbar" aria-label="Acciones de grupo">
                <span class="text-sm font-bold text-blue-900">{{ selectedNodes.length }} seleccionados</span>
                <select v-if="selectedNodes.some((node) => node.isTable)" class="min-h-11 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700" aria-label="Cambiar forma de las mesas seleccionadas" :disabled="isSaving" @change="changeSelectedShape">
                    <option value="">Cambiar forma…</option>
                    <option value="round">Redonda</option>
                    <option value="rectangle">Rectangular</option>
                </select>
                <button v-for="option in alignOptions" :key="option.value" type="button" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-bold text-slate-700 transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:border-slate-200 disabled:hover:text-slate-700" :disabled="selectedNodes.length < option.minimum || isSaving" @click="alignSelection(option.value)">{{ option.label }}</button>
            </div>

            <p v-if="saveError" class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ saveError }}</p>

            <div class="grid min-h-0 gap-3 lg:grid-cols-[minmax(0,1fr)_17rem]" :class="{ 'flex-1 grid-rows-[minmax(0,1fr)]': isFullscreen }">
                <div class="relative min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-slate-200" :style="{ height: isFullscreen ? '100%' : `${size.height}px` }">
                    <div
                        ref="container"
                        class="absolute inset-0 cursor-grab touch-none outline-none focus-visible:ring-4 focus-visible:ring-inset focus-visible:ring-blue-300 active:cursor-grabbing"
                        tabindex="0"
                        role="application"
                        aria-label="Plano interactivo del salón. Flechas mueven la selección."
                        @pointerdown="focusCanvas"
                        @pointerleave="hover = null"
                        @dragover.prevent="dragGuestOver"
                        @dragleave="dropSeat = null"
                        @drop.prevent="dropGuest"
                    >
                        <v-stage
                            :config="{ width: size.width, height: size.height, x: view.x, y: view.y, scaleX: view.scale, scaleY: view.scale, draggable: true }"
                            @click="stageClick"
                            @tap="stageClick"
                            @dragmove="followPan"
                            @dragend="followPan"
                        >
                            <v-layer>
                                <v-rect :config="{ x: 0, y: 0, width: canvasWidth, height: canvasHeight, fill: '#f8fafc', stroke: '#cbd5e1', listening: false }" />
                                <template v-if="customAreaMetrics">
                                    <v-rect :config="{ x: customAreaMetrics.originX, y: customAreaMetrics.originY, width: customAreaMetrics.boxW, height: customAreaMetrics.boxH, fill: '#ffffff', stroke: '#2563eb', strokeWidth: 2, dash: [8, 6], listening: false }" />
                                    <v-line :config="{ points: [customAreaMetrics.originX, customAreaMetrics.originY - 12, customAreaMetrics.originX + customAreaMetrics.boxW, customAreaMetrics.originY - 12], stroke: '#64748b', strokeWidth: 1.5, listening: false }" />
                                    <v-text v-for="(tick, idx) in customAreaMetrics.xTicks" :key="`xt-${idx}`" :config="{ x: customAreaMetrics.originX + (idx === 0 ? 0 : idx === 1 ? customAreaMetrics.boxW / 2 - 22 : customAreaMetrics.boxW - 44), y: customAreaMetrics.originY - 30, width: 44, text: `${tick} m`, align: idx === 0 ? 'left' : idx === 1 ? 'center' : 'right', fontSize: 11, fontStyle: 'bold', fill: '#1e40af', listening: false }" />
                                    <v-line :config="{ points: [customAreaMetrics.originX - 12, customAreaMetrics.originY, customAreaMetrics.originX - 12, customAreaMetrics.originY + customAreaMetrics.boxH], stroke: '#64748b', strokeWidth: 1.5, listening: false }" />
                                    <v-text v-for="(tick, idx) in customAreaMetrics.yTicks" :key="`yt-${idx}`" :config="{ x: 4, y: customAreaMetrics.originY + (idx === 0 ? 0 : idx === 1 ? customAreaMetrics.boxH / 2 - 7 : customAreaMetrics.boxH - 14), width: 44, text: `${tick} m`, align: 'right', fontSize: 11, fontStyle: 'bold', fill: '#1e40af', listening: false }" />
                                </template>
                                <template v-for="space in orderedSpaces" :key="`space-${space.id}`">
                                    <v-rect
                                        :config="spaceConfig(space)"
                                        @click="selectNode(space, false, $event)"
                                        @tap="selectNode(space, false, $event)"
                                        @dragstart="startDrag(space, false)"
                                        @dragmove="followDrag(space, $event)"
                                        @dragend="endDrag(space, false)"
                                        @transformend="endResize(space, false, $event)"
                                    />
                                    <v-text :config="spaceLabelConfig(space)" />
                                </template>

                                <template v-for="table in orderedTables" :key="`table-${table.id}`">
                                    <v-circle
                                        v-if="table.shape === 'round'"
                                        :config="{ ...tableConfig(table), radius: Number(table.width) / 2 }"
                                        @click="selectNode(table, true, $event)"
                                        @tap="selectNode(table, true, $event)"
                                        @dragstart="startDrag(table, true)"
                                        @dragmove="followDrag(table, $event)"
                                        @dragend="endDrag(table, true)"
                                        @transformend="endResize(table, true, $event)"
                                    />
                                    <v-rect
                                        v-else
                                        :config="{ ...tableConfig(table), width: Number(table.width), height: Number(table.height), offsetX: Number(table.width) / 2, offsetY: Number(table.height) / 2, cornerRadius: 8 }"
                                        @click="selectNode(table, true, $event)"
                                        @tap="selectNode(table, true, $event)"
                                        @dragstart="startDrag(table, true)"
                                        @dragmove="followDrag(table, $event)"
                                        @dragend="endDrag(table, true)"
                                        @transformend="endResize(table, true, $event)"
                                    />
                                    <template v-for="seat in table.capacity" :key="`seat-${table.id}-${seat}`">
                                        <v-circle
                                            :config="seatConfig(table, seat, guestForSeat(table, seat))"
                                            @click="clickSeat(table, seat)"
                                            @tap="clickSeat(table, seat)"
                                            @mouseenter="showSeatTooltip(table, seat, $event)"
                                            @mouseleave="hover = null"
                                        />
                                        <v-text :config="seatLabelConfig(table, seat, guestForSeat(table, seat))" />
                                    </template>
                                    <v-text :config="labelConfig(table)" />
                                </template>

                                <v-transformer ref="transformerRef" :config="transformerConfig" />
                                <v-line v-if="guides.x !== null" :config="{ points: [guides.x, 0, guides.x, canvasHeight], stroke: '#db2777', strokeWidth: 1, dash: [6, 4], listening: false }" />
                                <v-line v-if="guides.y !== null" :config="{ points: [0, guides.y, canvasWidth, guides.y], stroke: '#db2777', strokeWidth: 1, dash: [6, 4], listening: false }" />
                            </v-layer>
                        </v-stage>
                    </div>

                    <div v-if="tooltip" class="pointer-events-none absolute z-10 max-w-56 rounded-lg bg-slate-900 px-3 py-2 text-xs text-white shadow-lg" :style="{ left: `${Math.min(tooltip.x + 14, size.width - 230)}px`, top: `${tooltip.y + 14}px` }" role="tooltip">
                        <p class="font-bold">{{ tooltip.title }}</p>
                        <p class="text-slate-300">{{ tooltip.detail }}</p>
                    </div>

                    <div class="absolute inset-x-2 bottom-2 flex flex-wrap items-center justify-center gap-1 rounded-xl sm:left-auto sm:right-3 sm:bottom-3 border border-slate-200 bg-white/95 p-1 shadow-md" role="group" aria-label="Vista del plano">
                        <button type="button" class="grid size-10 place-items-center rounded-lg text-lg font-bold text-slate-600 hover:bg-slate-100" aria-label="Alejar" @click="zoomAt(1 / 1.2)">−</button>
                        <span class="min-w-11 text-center text-xs font-bold tabular-nums text-slate-600">{{ Math.round(view.scale * 100) }}%</span>
                        <button type="button" class="grid size-10 place-items-center rounded-lg text-lg font-bold text-slate-600 hover:bg-slate-100" aria-label="Acercar" @click="zoomAt(1.2)">+</button>
                        <button type="button" class="min-h-10 rounded-lg px-2 text-xs font-bold text-slate-600 hover:bg-slate-100" @click="fitWidth">Ancho</button>
                        <button type="button" class="min-h-10 rounded-lg px-2 text-xs font-bold text-slate-600 hover:bg-slate-100" @click="fitScreen">Ajustar</button>
                        <button type="button" class="min-h-10 rounded-lg px-2 text-xs font-bold text-blue-700 hover:bg-blue-50" @click="toggleFullscreen">{{ isFullscreen ? 'Salir' : 'Pantalla completa' }}</button>
                    </div>
                </div>

                <FloorGuestPanel
                    v-model:search="guestSearch"
                    :guests="guests"
                    :table-numbers="tableNumbers"
                    :selected-guest-id="selectedGuestId"
                    :read-only="readOnly"
                    :class="isFullscreen ? 'h-full' : 'max-lg:max-h-96'"
                    :style="isFullscreen ? undefined : { height: `${size.height}px` }"
                    @select="selectGuest"
                    @unseat="unseatGuest"
                    @drag-start="draggingGuestId = $event"
                    @drag-end="endGuestDrag"
                />
            </div>

            <p class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs font-semibold text-slate-500">
                <span v-for="category in categoryLegend" :key="category.id" class="inline-flex items-center gap-1.5"><span class="size-3 rounded-full ring-1 ring-black/10" :style="{ backgroundColor: category.color || '#475569' }"></span>{{ category.name }}</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-full border-2 border-slate-400 bg-white"></span>Silla libre</span>
                <span class="ml-auto">{{ readOnly ? 'Rueda: zoom · Arrastra el fondo: desplazar' : 'Rueda: zoom · Arrastra el fondo: desplazar · Esquinas azules: tamaño · Shift+clic: varios · Flechas: mover · Supr: eliminar · Ctrl+Z / Ctrl+Y · Ctrl+D' }}</span>
            </p>
        </div>

        <div v-if="selectedSpace && !readOnly" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-slate-900">Espacio: {{ selectedSpace.name }}</p>
                    <p class="text-xs text-slate-500">Los cambios se guardan al modificar cada campo.</p>
                </div>
                <button
                    type="button"
                    class="rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                    :disabled="isSaving"
                    @click="requestDelete(selectedSpace, 'space')"
                >Eliminar espacio</button>
            </div>
            <div :key="`space-${selectedSpace.id}-${formVersion}`" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Nombre
                    <input
                        type="text"
                        maxlength="100"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedSpace.name"
                        :disabled="isSaving"
                        @change="patchSpace(selectedSpace, { name: $event.target.value })"
                    >
                </label>
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Tipo
                    <select
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedSpace.type"
                        :disabled="isSaving"
                        @change="changeSpaceType(selectedSpace, $event)"
                    >
                        <option v-for="option in spaceTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </label>
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Ancho
                    <input
                        type="number"
                        min="60"
                        max="600"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedSpace.width"
                        :disabled="isSaving"
                        @change="patchSpace(selectedSpace, { width: Number($event.target.value) })"
                    >
                </label>
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Alto
                    <input
                        type="number"
                        :min="selectedSpace.type === 'main_stage' ? 40 : 60"
                        max="600"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedSpace.height"
                        :disabled="isSaving"
                        @change="patchSpace(selectedSpace, { height: Number($event.target.value) })"
                    >
                </label>
            </div>
        </div>

        <div v-if="selectedTable && readOnly" class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm font-bold text-slate-900">Mesa {{ selectedTable.table_number }}</p>
            <ul class="mt-3 grid gap-2 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <li v-for="seat in selectedTable.capacity" :key="seat" class="rounded-lg bg-slate-50 px-3 py-2">
                    <span class="block text-xs font-semibold text-slate-500">Silla {{ seat }}</span>
                    <span class="font-semibold text-slate-800">{{ guestForSeat(selectedTable, seat)?.name ?? 'Libre' }}</span>
                </li>
            </ul>
        </div>

        <div v-else-if="selectedTable" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-slate-900">Mesa {{ selectedTable.table_number }}<span v-if="isTwoFloors" class="ml-2 rounded-full bg-blue-50 px-2 py-0.5 text-xs font-bold text-blue-700">P{{ selectedTable.floor || 1 }}</span></p>
                    <p class="text-xs text-slate-500">Los cambios se guardan al modificar cada campo.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        v-if="isTwoFloors"
                        type="button"
                        class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-semibold text-blue-700 transition hover:bg-blue-100 disabled:opacity-50"
                        :disabled="isSaving"
                        @click="moveTableFloor(selectedTable)"
                    >{{ Number(selectedTable.floor || 1) === 1 ? 'Enviar al piso de arriba' : 'Enviar al piso de abajo' }}</button>
                    <button
                        type="button"
                        class="rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                        :disabled="isSaving"
                        @click="requestDelete(selectedTable, 'table')"
                    >Eliminar mesa</button>
                </div>
            </div>
            <div :key="`table-${selectedTable.id}-${formVersion}`" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Forma
                    <select
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedTable.shape"
                        :disabled="isSaving"
                        @change="patchTable(selectedTable, { shape: $event.target.value })"
                    >
                        <option value="round">Redonda</option>
                        <option value="rectangle">Rectangular</option>
                    </select>
                </label>
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Aforo
                    <select
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedTable.capacity"
                        :disabled="isSaving"
                        @change="patchTable(selectedTable, { capacity: Number($event.target.value) })"
                    >
                        <option v-for="seat in 8" :key="seat" :value="seat">{{ seat }} personas</option>
                    </select>
                </label>
                <label v-if="selectedTable.shape === 'round'" class="space-y-1.5 text-sm font-semibold text-slate-700">Diámetro
                    <input
                        type="number"
                        min="40"
                        max="200"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedTable.width"
                        :disabled="isSaving"
                        @change="patchTable(selectedTable, { width: Number($event.target.value), height: Number($event.target.value) })"
                    >
                </label>
                <template v-else>
                    <label class="space-y-1.5 text-sm font-semibold text-slate-700">Ancho
                        <input
                            type="number"
                            min="40"
                            max="200"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                            :value="selectedTable.width"
                            :disabled="isSaving"
                            @change="patchTable(selectedTable, { width: Number($event.target.value) })"
                        >
                    </label>
                    <label class="space-y-1.5 text-sm font-semibold text-slate-700">Alto
                        <input
                            type="number"
                            min="40"
                            max="200"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                            :value="selectedTable.height"
                            :disabled="isSaving"
                            @change="patchTable(selectedTable, { height: Number($event.target.value) })"
                        >
                    </label>
                </template>
            </div>
            <div class="border-t border-slate-100 pt-4">
                <p class="text-sm font-semibold text-slate-700">Sillas de la mesa</p>
                <p class="mt-1 text-xs text-slate-500">Elige un invitado en el panel y toca la silla, o arrástralo hasta ella.</p>
                <ul class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    <li v-for="seat in selectedTable.capacity" :key="seat">
                        <button type="button" class="min-h-12 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-left transition hover:border-blue-300 hover:bg-white focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:opacity-60" :disabled="isSaving" @click="clickSeat(selectedTable, seat)">
                            <span class="block text-xs font-semibold text-slate-500">Silla {{ seat }}</span>
                            <span class="block truncate text-sm font-semibold text-slate-800">{{ guestForSeat(selectedTable, seat)?.name ?? 'Libre' }}</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <div v-if="!tableNodes.length" class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900">
            <AppIcon name="table" :size="18" class="mt-0.5 shrink-0" />
            <div>
                <p class="font-semibold">Este evento todavía no tiene mesas distribuidas.</p>
                <p v-if="!readOnly" class="mt-0.5 text-xs text-amber-800">Usa «Agregar mesa» para comenzar a armar el croquis del salón.</p>
            </div>
        </div>
    </section>
</template>

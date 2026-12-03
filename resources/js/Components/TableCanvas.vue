<script setup>
/**
 * @empresa Bigbitbyte
 * @autor Ivan Hernandez Hinojosa
 * @creado 24/noviembre/2026
 * @modificado 25/noviembre/2026
 * @descripción Renderiza y organiza mesas, espacios y sillas reservadas en el plano del salón.
 */

<<<<<<< HEAD
import { computed, nextTick, ref, watch } from 'vue';
=======
import { computed, ref, watch } from 'vue';
import AppIcon from './AppIcon.vue';
import ConfirmDialog from './ConfirmDialog.vue';
import LoadingSpinner from './LoadingSpinner.vue';
import { notify } from '../composables/useToast';
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e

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
    guests: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['close', 'tables-change', 'spaces-change', 'guest-seat-change', 'guests-refresh']);
const canvasWidth = 900;
const mainStagePreset = {
    value: 'main_stage',
    label: 'Escenario principal',
    color: '#15803d',
    stroke: '#166534',
    width: 300,
    height: 54,
};
const spaceTypeOptions = [
    { value: 'bar', label: 'Bar', color: '#fed7aa', stroke: '#ea580c', width: 180, height: 90 },
    { value: 'dance_floor', label: 'Pista de baile', color: '#ede9fe', stroke: '#7c3aed', width: 260, height: 180 },
    { value: 'gift_table', label: 'Mesa de regalos', color: '#fef3c7', stroke: '#d97706', width: 150, height: 90 },
    { value: 'stage', label: 'Escenario', color: '#bbf7d0', stroke: '#16a34a', width: 260, height: 80 },
    { value: 'catering', label: 'Catering', color: '#e0f2fe', stroke: '#0284c7', width: 180, height: 100 },
    { value: 'photo_zone', label: 'Zona de fotos', color: '#fce7f3', stroke: '#db2777', width: 160, height: 120 },
    { value: 'other', label: 'Otro', color: '#e2e8f0', stroke: '#475569', width: 160, height: 100 },
];
const pendingRequests = ref(0);
const isSaving = computed(() => pendingRequests.value > 0);
const saveError = ref('');
const selectedTableIds = ref([]);
const selectedSpaceId = ref(null);
const newSpaceType = ref('bar');
const tableNodes = ref([]);
const spaceNodes = ref([]);
<<<<<<< HEAD
const tableTransformer = ref(null);
const elementShapeNodes = new Map();
const selectedTables = computed(() => tableNodes.value.filter((table) => selectedTableIds.value.includes(table.id)));
const selectedTable = computed(() => selectedTables.value.length === 1 ? selectedTables.value[0] : null);
const selectedTableShape = computed(() => {
    const shape = selectedTables.value[0]?.shape;

    return selectedTables.value.every((table) => table.shape === shape) ? shape : '';
});
const selectedSpace = computed(() => spaceNodes.value.find((space) => space.id === selectedSpaceId.value) ?? null);
let isSavingSelectionTransform = false;
const tableTransformerConfig = computed(() => {
    const isTableSelection = selectedTables.value.length > 0;
    const minimum = isTableSelection ? 40 : 60;
    const maximum = isTableSelection ? 200 : 600;

    return {
        rotateEnabled: false,
        keepRatio: selectedTable.value?.shape === 'round',
        flipEnabled: false,
        enabledAnchors: ['top-left', 'top-right', 'bottom-left', 'bottom-right'],
        anchorSize: 10,
        anchorFill: '#ffffff',
        anchorStroke: '#2563eb',
        borderStroke: '#2563eb',
        boundBoxFunc: (oldBox, newBox) => {
            if (newBox.width < minimum || newBox.height < minimum || newBox.width > maximum || newBox.height > maximum) {
                return oldBox;
            }

            return newBox;
        },
    };
});

function setElementShapeNode(elementType, elementId, nodeRef) {
    const key = elementType + ':' + elementId;

    if (nodeRef) {
        elementShapeNodes.set(key, nodeRef.getNode());
    } else {
        elementShapeNodes.delete(key);
    }
}

function clearTableTransformer() {
    const transformer = tableTransformer.value?.getNode();

    if (transformer) {
        transformer.nodes([]);
        transformer.getLayer()?.batchDraw();
    }
}

function attachSelectedTables() {
    const transformer = tableTransformer.value?.getNode();

    if (!transformer) {
        return;
    }

    const nodes = selectedTableIds.value
        .map((tableId) => elementShapeNodes.get('table:' + tableId))
        .filter(Boolean);

    transformer.nodes(nodes);
    transformer.getLayer()?.batchDraw();
}

function selectTable(table, event) {
    if (event?.evt?.shiftKey) {
        selectedTableIds.value = selectedTableIds.value.includes(table.id)
            ? selectedTableIds.value.filter((tableId) => tableId !== table.id)
            : [...selectedTableIds.value, table.id];
    } else {
        selectedTableIds.value = [table.id];
    }

    selectedSpaceId.value = null;
    attachSelectedTables();
}

function selectSpace(space) {
    selectedSpaceId.value = space.id;
    selectedTableIds.value = [];

    const spaceNode = elementShapeNodes.get('space:' + space.id);
    const transformer = tableTransformer.value?.getNode();

    if (spaceNode && transformer) {
        transformer.nodes([spaceNode]);
        transformer.getLayer()?.batchDraw();
    }
}

function handleStageClick(event) {
    if (event.target === event.target.getStage()) {
        selectedTableIds.value = [];
        selectedSpaceId.value = null;
        clearTableTransformer();
    }
}
=======
const pendingDeletion = ref(null);
const zoomLevel = ref(1);
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e

function normalizeTable(table, index) {
    const width = Number(table.width) || 76;
    const height = Number(table.height) || 76;
    const hasPosition = Number(table.position_x) !== 0 || Number(table.position_y) !== 0;

    return {
        ...table,
        shape: table.shape === 'round' ? 'round' : 'rectangle',
        width,
        height,
        capacity: Number(table.capacity) || 8,
        x: hasPosition ? Number(table.position_x) : 100 + (index % 6) * 135,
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
    selectedTableIds.value = selectedTableIds.value.filter((tableId) => tableNodes.value.some((table) => table.id === tableId));
}

watch(() => props.tables, syncTables, { immediate: true });

function normalizeSpace(space, index) {
    const type = space.type === 'main_stage' ? 'main_stage' : spaceType(space.type).value;
    const preset = spaceType(type);
    const width = Number(space.width) || preset.width;
    const height = Number(space.height) || preset.height;
    const hasPosition = Number(space.position_x) !== 0 || Number(space.position_y) !== 0;

    return {
        ...space,
        name: space.name || preset.label,
        type,
        width,
        height,
        x: hasPosition ? Number(space.position_x) : 60 + (index % 3) * 280,
        y: hasPosition ? Number(space.position_y) : 170 + Math.floor(index / 3) * 170,
    };
}

function syncSpaces(spaces) {
    spaceNodes.value = spaces.map((space, index) => normalizeSpace(space, index));
}

watch(() => props.spaces, syncSpaces, { immediate: true });

const maxTableHeight = computed(() => tableNodes.value.reduce((maximum, table) => Math.max(maximum, Number(table.height) || 76), 76));
const canvasHeight = computed(() => {
    const tableRows = Math.ceil(tableNodes.value.length / 6) * (maxTableHeight.value + 39);
    const spaceBottom = spaceNodes.value.reduce((maximum, space) => Math.max(maximum, space.y + Number(space.height) / 2 + 40), 0);

    return Math.min(700, Math.max(600, 160 + tableRows, spaceBottom));
});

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

function setZoom(step) {
    zoomLevel.value = Math.min(1.5, Math.max(0.6, Number((zoomLevel.value + step).toFixed(2))));
}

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

async function savePosition(table, event) {
    const position = event.target.position();
    const previousX = table.x;
    const previousY = table.y;
    const nextX = Math.max(Number(table.width) / 2, Math.min(canvasWidth - Number(table.width) / 2, position.x));
    const nextY = Math.max(Number(table.height) / 2, Math.min(canvasHeight.value - Number(table.height) / 2, position.y));

    table.x = nextX;
    table.y = nextY;
    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedTable = await requestJson(`/events/${props.event.id}/tables/${table.id}/position`, 'PATCH', {
            position_x: nextX,
            position_y: nextY,
        });

        table.position_x = savedTable.position_x;
        table.position_y = savedTable.position_y;
        emitTables();
    } catch (error) {
        table.x = previousX;
        table.y = previousY;
        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
    }
}

async function saveTableTransform(table, event) {
    const node = event.target;
    const previous = {
        x: table.x,
        y: table.y,
        width: Number(table.width),
        height: Number(table.height),
    };
    const scaleX = Math.abs(node.scaleX());
    const scaleY = Math.abs(node.scaleY());
    const rawWidth = table.shape === 'round' ? node.radius() * 2 * Math.max(scaleX, scaleY) : node.width() * scaleX;
    const rawHeight = table.shape === 'round' ? rawWidth : node.height() * scaleY;
    const nextWidth = Math.max(40, Math.min(200, Math.round(rawWidth)));
    const nextHeight = table.shape === 'round'
        ? nextWidth
        : Math.max(40, Math.min(200, Math.round(rawHeight)));
    const transformedBounds = node.getClientRect();
    const centerX = transformedBounds.x + transformedBounds.width / 2;
    const centerY = transformedBounds.y + transformedBounds.height / 2;
    const nextX = Math.max(nextWidth / 2, Math.min(canvasWidth - nextWidth / 2, centerX));
    const nextY = Math.max(nextHeight / 2, Math.min(canvasHeight.value - nextHeight / 2, centerY));

    node.scale({ x: 1, y: 1 });
    if (table.shape !== 'round') {
        node.offset({ x: nextWidth / 2, y: nextHeight / 2 });
    }
    node.position({ x: nextX, y: nextY });

    if (table.shape === 'round') {
        node.radius(nextWidth / 2);
    } else {
        node.width(nextWidth);
        node.height(nextHeight);
    }

    table.x = nextX;
    table.y = nextY;
    table.width = nextWidth;
    table.height = nextHeight;
    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedTable = await requestJson('/events/' + props.event.id + '/tables/' + table.id + '/position', 'PATCH', {
            position_x: nextX,
            position_y: nextY,
            width: nextWidth,
            height: nextHeight,
        });

        table.position_x = savedTable.position_x;
        table.position_y = savedTable.position_y;
        table.width = Number(savedTable.width);
        table.height = Number(savedTable.height);
        emitTables();
    } catch (error) {
        table.x = previous.x;
        table.y = previous.y;
        table.width = previous.width;
        table.height = previous.height;
        if (table.shape !== 'round') {
            node.offset({ x: previous.width / 2, y: previous.height / 2 });
        }
        node.position({ x: previous.x, y: previous.y });

        if (table.shape === 'round') {
            node.radius(previous.width / 2);
        } else {
            node.width(previous.width);
            node.height(previous.height);
        }

        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
        tableTransformer.value?.getNode()?.forceUpdate();
        node.getLayer()?.batchDraw();
    }
}

async function patchTable(table, changes) {
    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedTable = await requestJson(`/events/${props.event.id}/tables/${table.id}`, 'PATCH', changes);
        const index = tableNodes.value.findIndex((node) => node.id === savedTable.id);

        if (index !== -1) {
            tableNodes.value[index] = normalizeTable({ ...tableNodes.value[index], ...savedTable }, index);
        }

        await nextTick();
        attachSelectedTables();
        emitTables();

        if (changes.capacity !== undefined) {
            emit('guests-refresh');
        }
    } catch (error) {
        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
    }
}

async function changeSelectedTablesShape(shape) {
    const tablesToUpdate = [...selectedTables.value];

    if (!tablesToUpdate.length || !['round', 'rectangle'].includes(shape)) {
        return;
    }

    saveError.value = '';
    pendingRequests.value += tablesToUpdate.length;

    try {
        const results = await Promise.allSettled(tablesToUpdate.map((table) => requestJson(
            `/events/${props.event.id}/tables/${table.id}`,
            'PATCH',
            { shape },
        )));

        results.forEach((result, resultIndex) => {
            if (result.status === 'rejected') {
                saveError.value = result.reason?.message ?? 'No fue posible actualizar una de las mesas.';

                return;
            }

            const table = tablesToUpdate[resultIndex];
            const index = tableNodes.value.findIndex((node) => node.id === table.id);

            if (index !== -1) {
                tableNodes.value[index] = normalizeTable({ ...tableNodes.value[index], ...result.value }, index);
            }
        });

        await nextTick();
        attachSelectedTables();
        emitTables();
    } finally {
        pendingRequests.value -= tablesToUpdate.length;
    }
}

async function handleTableTransform(table, event) {
    if (selectedTables.value.length < 2) {
        await saveTableTransform(table, event);

        return;
    }

    if (isSavingSelectionTransform) {
        return;
    }

    isSavingSelectionTransform = true;

    try {
        await Promise.all(selectedTables.value.map((selected) => {
            const node = elementShapeNodes.get('table:' + selected.id);

            return node ? saveTableTransform(selected, { target: node }) : Promise.resolve();
        }));
    } finally {
        isSavingSelectionTransform = false;
        attachSelectedTables();
    }
}

async function addTable() {
    const index = tableNodes.value.length;

    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedTable = await requestJson(`/events/${props.event.id}/tables`, 'POST', {
            capacity: 8,
            shape: 'round',
            width: 76,
            height: 76,
            position_x: 100 + (index % 6) * 135,
            position_y: 160 + Math.floor(index / 6) * 115,
        });

        tableNodes.value.push(normalizeTable(savedTable, index));
        selectedTableIds.value = [savedTable.id];
        selectedSpaceId.value = null;
        await nextTick();
        selectTable(savedTable);
        emitTables();
        notify.success('Mesa agregada', `Mesa ${savedTable.table_number}`);
    } catch (error) {
        saveError.value = error.message;
        notify.error('No fue posible agregar la mesa', error.message);
    } finally {
        pendingRequests.value--;
    }
}

async function deleteTable(table) {
    saveError.value = '';
    pendingRequests.value++;

    try {
        await requestJson(`/events/${props.event.id}/tables/${table.id}`, 'DELETE');
        tableNodes.value = tableNodes.value.filter((node) => node.id !== table.id);

        if (selectedTableIds.value.includes(table.id)) {
            selectedTableIds.value = selectedTableIds.value.filter((tableId) => tableId !== table.id);
            attachSelectedTables();
        }

        emitTables();
        emit('guests-refresh');
        notify.success('Mesa eliminada', `Mesa ${table.table_number}`);
    } catch (error) {
        saveError.value = error.message;
        notify.error('No fue posible eliminar la mesa', error.message);
    } finally {
        pendingRequests.value--;
    }
}

async function saveSpacePosition(space, event) {
    const position = event.target.position();
    const previousX = space.x;
    const previousY = space.y;
    const nextX = Math.max(Number(space.width) / 2, Math.min(canvasWidth - Number(space.width) / 2, position.x));
    const nextY = Math.max(Number(space.height) / 2, Math.min(canvasHeight.value - Number(space.height) / 2, position.y));

    space.x = nextX;
    space.y = nextY;
    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedSpace = await requestJson(`/events/${props.event.id}/spaces/${space.id}`, 'PATCH', {
            position_x: nextX,
            position_y: nextY,
        });
        const index = spaceNodes.value.findIndex((node) => node.id === savedSpace.id);

        if (index !== -1) {
            spaceNodes.value[index] = normalizeSpace({ ...spaceNodes.value[index], ...savedSpace }, index);
        }

        emitSpaces();
    } catch (error) {
        space.x = previousX;
        space.y = previousY;
        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
    }
}

async function saveSpaceTransform(space, event) {
    const node = event.target;
    const previous = {
        x: space.x,
        y: space.y,
        width: Number(space.width),
        height: Number(space.height),
    };
    const nextWidth = Math.max(60, Math.min(600, Math.round(node.width() * Math.abs(node.scaleX()))));
    const nextHeight = Math.max(60, Math.min(600, Math.round(node.height() * Math.abs(node.scaleY()))));
    const transformedBounds = node.getClientRect();
    const centerX = transformedBounds.x + transformedBounds.width / 2;
    const centerY = transformedBounds.y + transformedBounds.height / 2;
    const nextX = Math.max(nextWidth / 2, Math.min(canvasWidth - nextWidth / 2, centerX));
    const nextY = Math.max(nextHeight / 2, Math.min(canvasHeight.value - nextHeight / 2, centerY));

    node.scale({ x: 1, y: 1 });
    node.offset({ x: nextWidth / 2, y: nextHeight / 2 });
    node.position({ x: nextX, y: nextY });
    node.width(nextWidth);
    node.height(nextHeight);

    space.x = nextX;
    space.y = nextY;
    space.width = nextWidth;
    space.height = nextHeight;
    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedSpace = await requestJson('/events/' + props.event.id + '/spaces/' + space.id, 'PATCH', {
            position_x: nextX,
            position_y: nextY,
            width: nextWidth,
            height: nextHeight,
        });

        space.position_x = savedSpace.position_x;
        space.position_y = savedSpace.position_y;
        space.width = Number(savedSpace.width);
        space.height = Number(savedSpace.height);
        emitSpaces();
    } catch (error) {
        space.x = previous.x;
        space.y = previous.y;
        space.width = previous.width;
        space.height = previous.height;
        node.offset({ x: previous.width / 2, y: previous.height / 2 });
        node.position({ x: previous.x, y: previous.y });
        node.width(previous.width);
        node.height(previous.height);
        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
        tableTransformer.value?.getNode()?.forceUpdate();
        node.getLayer()?.batchDraw();
    }
}

async function patchSpace(space, changes) {
    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedSpace = await requestJson(`/events/${props.event.id}/spaces/${space.id}`, 'PATCH', changes);
        const index = spaceNodes.value.findIndex((node) => node.id === savedSpace.id);

        if (index !== -1) {
            spaceNodes.value[index] = normalizeSpace({ ...spaceNodes.value[index], ...savedSpace }, index);
        }

        emitSpaces();
    } catch (error) {
        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
    }
}

function changeSpaceType(space, event) {
    const preset = spaceType(event.target.value);

    patchSpace(space, { type: preset.value, width: preset.width, height: preset.height });
}

async function addSpace() {
    const preset = spaceType(newSpaceType.value);
    const index = spaceNodes.value.length;

    saveError.value = '';
    pendingRequests.value++;

    try {
        const savedSpace = await requestJson(`/events/${props.event.id}/spaces`, 'POST', {
            name: preset.label,
            type: preset.value,
            width: preset.width,
            height: preset.height,
            position_x: 60 + (index % 3) * 280,
            position_y: 170 + Math.floor(index / 3) * 170,
        });

        spaceNodes.value.push(normalizeSpace(savedSpace, index));
        selectedTableIds.value = [];
        await nextTick();
        selectSpace(spaceNodes.value[spaceNodes.value.length - 1]);
        emitSpaces();
        notify.success('Espacio agregado', savedSpace.name);
    } catch (error) {
        saveError.value = error.message;
        notify.error('No fue posible agregar el espacio', error.message);
    } finally {
        pendingRequests.value--;
    }
}

async function deleteSpace(space) {
<<<<<<< HEAD
    if (space.type === 'main_stage') {
        return;
    }

    if (!window.confirm(`¿Eliminar el espacio "${space.name}" del plano?`)) {
        return;
    }

=======
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e
    saveError.value = '';
    pendingRequests.value++;

    try {
        await requestJson(`/events/${props.event.id}/spaces/${space.id}`, 'DELETE');
        spaceNodes.value = spaceNodes.value.filter((node) => node.id !== space.id);

        if (selectedSpaceId.value === space.id) {
            selectedSpaceId.value = null;
            clearTableTransformer();
        }

        emitSpaces();
        notify.success('Espacio eliminado', space.name);
    } catch (error) {
        saveError.value = error.message;
        notify.error('No fue posible eliminar el espacio', error.message);
    } finally {
        pendingRequests.value--;
    }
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

    if (target.type === 'table') {
        await deleteTable(target.item);
    } else {
        await deleteSpace(target.item);
    }

    pendingDeletion.value = null;
}

async function assignSeat(table, seatNumber, event) {
    const targetGuestId = event.target.value ? Number(event.target.value) : null;
    const currentGuest = guestForSeat(table, seatNumber);
    const guestId = targetGuestId ?? currentGuest?.id;

    if (!guestId) {
        return;
    }

    saveError.value = '';
    pendingRequests.value++;

    try {
        const response = await requestJson(`/api/events/${props.event.id}/guests/${guestId}/seat`, 'PATCH', targetGuestId
            ? { table_id: table.id, seat_number: seatNumber }
            : { table_id: null, seat_number: null });

        emit('guest-seat-change', response.guest);
        emit('guests-refresh');
    } catch (error) {
        saveError.value = error.message;
    } finally {
        pendingRequests.value--;
    }
}

const deletionTitle = computed(() => (pendingDeletion.value?.type === 'space' ? 'Eliminar espacio' : 'Eliminar mesa'));
const deletionMessage = computed(() => {
    const target = pendingDeletion.value;

    if (!target) {
        return '';
    }

    return target.type === 'space'
        ? `Se eliminará «${target.item.name}» del plano. Esta acción no se puede deshacer.`
        : `Se eliminará la mesa ${target.item.table_number} del plano y se liberarán sus asientos. Esta acción no se puede deshacer.`;
});

const categoryFillColors = {
    '#3B82F6': '#dbeafe',
    '#8B5CF6': '#ede9fe',
    '#10B981': '#d1fae5',
    '#F59E0B': '#fef3c7',
    '#EC4899': '#fce7f3',
};

function tableConfig(table) {
    const width = Number(table.width) || 76;
    const height = Number(table.height) || 76;
<<<<<<< HEAD
    const isSelected = selectedTableIds.value.includes(table.id);
=======
    const isSelected = selectedTableId.value === table.id;
    const categoryColor = table.guest_category?.color;
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e
    const isPriority = Number(table.guest_category?.priority) === 1;
    const defaultStroke = isPriority ? '#2563eb' : '#7c3aed';
    const defaultFill = isPriority ? '#dbeafe' : '#ede9fe';
    const strokeColor = categoryColor || defaultStroke;
    const fillColor = categoryColor ? (categoryFillColors[categoryColor] ?? '#f1f5f9') : defaultFill;
    const selectedStroke = strokeColor === '#F59E0B' ? '#0f172a' : '#f59e0b';

    return {
        x: table.x,
        y: table.y,
        fill: fillColor,
        stroke: isSelected ? selectedStroke : strokeColor,
        strokeWidth: isSelected ? 5 : 3,
        draggable: true,
        dragBoundFunc: (position) => boundToStage(position, width, height),
    };
}

function boundToStage(position, width, height) {
    return {
        x: Math.max(width / 2, Math.min(canvasWidth - width / 2, position.x)),
        y: Math.max(height / 2, Math.min(canvasHeight.value - height / 2, position.y)),
    };
}

function labelConfig(table) {
    const width = Number(table.width) || 76;

    return {
        x: table.x - width / 2 + 6,
        y: table.y - 12,
        width: width - 12,
        text: `Mesa ${table.table_number}\n${table.capacity} personas`,
        align: 'center',
        fontSize: 11,
        lineHeight: 1.35,
        fill: '#0f172a',
        listening: false,
    };
}

function spaceConfig(space) {
    const preset = spaceType(space.type);
    const isSelected = selectedSpaceId.value === space.id;
    const width = Number(space.width) || preset.width;
    const height = Number(space.height) || preset.height;
    return {
        x: space.x,
        y: space.y,
        width,
        height,
        offsetX: width / 2,
        offsetY: height / 2,
        fill: preset.color,
        stroke: isSelected ? '#f59e0b' : preset.stroke,
        strokeWidth: isSelected ? 5 : 2,
        cornerRadius: 10,
        draggable: true,
        dragBoundFunc: (position) => boundToStage(position, width, height),
    };
}

function spaceLabelConfig(space) {
    const width = Number(space.width) || spaceType(space.type).width;

    return {
        x: space.x - width / 2 + 6,
        y: space.y - 8,
        width: width - 12,
        text: space.name,
        align: 'center',
        fontSize: 12,
        fontStyle: 'bold',
        fill: space.type === 'main_stage' ? '#ffffff' : '#0f172a',
        listening: false,
    };
}

function seatConfig(table, seatNumber, guest) {
    const capacity = Math.max(Number(table.capacity) || 8, 1);
    const isOccupied = guest !== null;
    let seatX;
    let seatY;

    if (table.shape === 'round') {
        const angle = ((seatNumber - 1) / capacity) * Math.PI * 2 - Math.PI / 2;
        const radius = Number(table.width) / 2 + 18;

        seatX = table.x + Math.cos(angle) * radius;
        seatY = table.y + Math.sin(angle) * radius;
    } else {
        const topSeats = Math.ceil(capacity / 2);
        const isTopSide = seatNumber <= topSeats;
        const sideSeatNumber = isTopSide ? seatNumber : seatNumber - topSeats;
        const sideCapacity = isTopSide ? topSeats : capacity - topSeats;
        const horizontalSpacing = Number(table.width) / (sideCapacity + 1);

        seatX = table.x - Number(table.width) / 2 + horizontalSpacing * sideSeatNumber;
        seatY = table.y + (isTopSide ? -1 : 1) * (Number(table.height) / 2 + 18);
    }

    return {
        x: seatX,
        y: seatY,
        radius: 9,
        fill: isOccupied ? '#10b981' : '#ffffff',
        stroke: isOccupied ? '#047857' : '#94a3b8',
        strokeWidth: 2,
    };
}

function seatLabelConfig(table, seatNumber, guest) {
    const config = seatConfig(table, seatNumber, guest);

    return {
        x: config.x - 5,
        y: config.y - 6,
        width: 10,
        text: String(seatNumber),
        align: 'center',
        fontSize: 9,
        fontStyle: 'bold',
        fill: guest !== null ? '#ffffff' : '#475569',
        listening: false,
    };
}
</script>

<template>
    <section class="space-y-5" aria-label="Lienzo del salón">
        <ConfirmDialog
            :open="Boolean(pendingDeletion)"
            :title="deletionTitle"
            :message="deletionMessage"
            :loading="isSaving"
            @confirm="confirmDelete"
            @cancel="cancelDelete"
        />
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-blue-600">Distribución del salón</p>
                <h2 class="mt-1 text-2xl font-bold text-slate-950">{{ event.name }}</h2>
                <p class="mt-1 text-sm text-slate-500">Edita mesas, espacios y sillas; los cambios se guardan al instante.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <select
                    v-model="newSpaceType"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-slate-700 outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                    aria-label="Tipo de espacio a agregar"
                >
                    <option v-for="option in spaceTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                </select>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm shadow-emerald-200 transition hover:bg-emerald-700 focus:outline-none focus:ring-4 focus:ring-emerald-100 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none"
                    :disabled="isSaving"
                    @click="addSpace"
                >
                    <AppIcon name="plus" :size="16" />
                    Agregar espacio
                </button>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm shadow-blue-200 transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none"
                    :disabled="isSaving"
                    @click="addTable"
                >
                    <AppIcon name="plus" :size="16" />
                    Agregar mesa
                </button>
                <div class="flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm" role="group" aria-label="Zoom del lienzo">
                    <button type="button" class="grid size-8 place-items-center rounded-lg text-lg font-bold text-slate-600 transition hover:bg-slate-100 disabled:opacity-40" :disabled="zoomLevel <= 0.6" aria-label="Alejar lienzo" @click="setZoom(-0.1)">−</button>
                    <span class="min-w-11 text-center text-xs font-bold tabular-nums text-slate-600">{{ Math.round(zoomLevel * 100) }}%</span>
                    <button type="button" class="grid size-8 place-items-center rounded-lg text-lg font-bold text-slate-600 transition hover:bg-slate-100 disabled:opacity-40" :disabled="zoomLevel >= 1.5" aria-label="Acercar lienzo" @click="setZoom(0.1)">+</button>
                    <button type="button" class="rounded-lg px-2 py-1.5 text-xs font-bold text-slate-500 transition hover:bg-slate-100 hover:text-slate-800" aria-label="Restablecer zoom" @click="zoomLevel = 1">Reset</button>
                </div>
                <p class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-500" aria-live="polite">
                    <LoadingSpinner v-if="isSaving" :size="13" label="Guardando cambios" />
                    <AppIcon v-else name="check" :size="13" class="text-emerald-500" />
                    {{ isSaving ? 'Guardando…' : 'Cambios guardados automáticamente' }}
                </p>
                <button type="button" class="grid size-10 place-items-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-slate-200 focus:outline-none focus:ring-4 focus:ring-slate-200" aria-label="Cerrar lienzo" @click="emit('close')">
                    <AppIcon name="x" :size="18" />
                </button>
            </div>
        </div>

        <p v-if="saveError" class="rounded-xl bg-red-50 px-4 py-3 text-sm font-medium text-red-700" role="alert">{{ saveError }}</p>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Mesas</p>
                <p class="mt-1 text-xl font-bold text-slate-950">{{ canvasStats.tables }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
                <p class="text-xs font-semibold text-slate-500">Capacidad</p>
                <p class="mt-1 text-xl font-bold text-slate-950">{{ canvasStats.capacity }}</p>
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

        <div class="overflow-auto rounded-2xl border border-slate-200 bg-slate-100 p-3">
<<<<<<< HEAD
            <v-stage :config="{ width: canvasWidth, height: canvasHeight }" aria-label="Plano interactivo del salón" @click="handleStageClick">
=======
            <v-stage :config="{ width: canvasWidth * zoomLevel, height: canvasHeight * zoomLevel, scaleX: zoomLevel, scaleY: zoomLevel }" aria-label="Plano interactivo del salón">
>>>>>>> 238c28fad65b898e29cabcef717df11e75acda3e
                <v-layer>
                    <template v-for="space in spaceNodes" :key="`space-${space.id}`">
                        <v-rect
                            :config="spaceConfig(space)"
                            :ref="(nodeRef) => setElementShapeNode('space', space.id, nodeRef)"
                            @click="selectSpace(space)"
                            @dragend="saveSpacePosition(space, $event)"
                            @transformend="saveSpaceTransform(space, $event)"
                        />
                        <v-text :config="spaceLabelConfig(space)" />
                    </template>

                    <template v-for="table in tableNodes" :key="`table-${table.id}`">
                        <v-circle
                            v-if="table.shape === 'round'"
                            :config="{ ...tableConfig(table), radius: Number(table.width) / 2 }"
                            :ref="(nodeRef) => setElementShapeNode('table', table.id, nodeRef)"
                            @click="selectTable(table, $event)"
                            @dragend="savePosition(table, $event)"
                            @transformend="handleTableTransform(table, $event)"
                        />
                        <v-rect
                            v-else
                            :config="{ ...tableConfig(table), width: Number(table.width), height: Number(table.height), offsetX: Number(table.width) / 2, offsetY: Number(table.height) / 2, cornerRadius: 8 }"
                            :ref="(nodeRef) => setElementShapeNode('table', table.id, nodeRef)"
                            @click="selectTable(table, $event)"
                            @dragend="savePosition(table, $event)"
                            @transformend="handleTableTransform(table, $event)"
                        />
                        <template v-for="seat in table.capacity" :key="`seat-${table.id}-${seat}`">
                            <v-circle :config="seatConfig(table, seat, guestForSeat(table, seat))" />
                            <v-text :config="seatLabelConfig(table, seat, guestForSeat(table, seat))" />
                        </template>
                        <v-text :config="labelConfig(table)" />
                    </template>
                    <v-transformer ref="tableTransformer" :config="tableTransformerConfig" />
                </v-layer>
            </v-stage>
        </div>

        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-xs font-semibold text-slate-500">
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-full border-2 border-blue-500 bg-blue-100"></span>Mesa disponible</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded-full border-2 border-emerald-500 bg-emerald-100"></span>Ocupada</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-3 rounded border-2 border-violet-500 bg-violet-100"></span>Espacio especial</span>
            <span class="ml-auto inline-flex items-center gap-1.5"><AppIcon name="arrow-right" :size="13" />Arrastra para mover</span>
        </div>

        <div v-if="selectedSpace" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-slate-900">Espacio: {{ selectedSpace.name }}</p>
                    <p class="text-xs text-slate-500">Los cambios se guardan al modificar cada campo.</p>
                </div>
                <button
                    v-if="selectedSpace.type !== 'main_stage'"
                    type="button"
                    class="rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                    :disabled="isSaving"
                    @click="requestDelete(selectedSpace, 'space')"
                >Eliminar espacio</button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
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
                        :disabled="isSaving || selectedSpace.type === 'main_stage'"
                        @change="changeSpaceType(selectedSpace, $event)"
                    >
                        <option v-if="selectedSpace.type === 'main_stage'" value="main_stage">Escenario principal</option>
                        <option v-for="option in spaceTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                    </select>
                </label>
            </div>
        </div>

        <div v-if="selectedTables.length" class="space-y-4 rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-bold text-slate-900">
                        {{ selectedTable ? `Mesa ${selectedTable.table_number}` : `${selectedTables.length} mesas seleccionadas` }}
                    </p>
                    <p class="text-xs text-slate-500">Mantén Shift y haz clic en otra mesa para agregarla a la selección.</p>
                </div>
                <button
                    v-if="selectedTable"
                    type="button"
                    class="rounded-lg border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 transition hover:bg-rose-50 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400"
                    :disabled="isSaving"
                    @click="requestDelete(selectedTable, 'table')"
                >Eliminar mesa</button>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label class="space-y-1.5 text-sm font-semibold text-slate-700">Tipo
                    <select
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedTableShape"
                        :disabled="isSaving"
                        @change="changeSelectedTablesShape($event.target.value)"
                    >
                        <option v-if="!selectedTableShape" value="" disabled>Varias formas</option>
                        <option value="round">Redonda</option>
                        <option value="rectangle">Rectangular</option>
                    </select>
                </label>
                <label v-if="selectedTable" class="space-y-1.5 text-sm font-semibold text-slate-700">Aforo
                    <select
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                        :value="selectedTable.capacity"
                        :disabled="isSaving"
                        @change="patchTable(selectedTable, { capacity: Number($event.target.value) })"
                    >
                        <option v-for="seat in 8" :key="seat" :value="seat">{{ seat }} personas</option>
                    </select>
                </label>
            </div>
            <div v-if="selectedTable" class="border-t border-slate-100 pt-4">
                <p class="text-sm font-semibold text-slate-700">Asientos reservados</p>
                <p class="mt-1 text-xs text-slate-500">Elige al invitado de cada silla; verde significa reservado.</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <label v-for="seat in selectedTable.capacity" :key="seat" class="space-y-1 text-xs font-semibold text-slate-600">
                        Silla {{ seat }}
                        <select
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-normal outline-none focus:border-blue-400 focus:ring-4 focus:ring-blue-50"
                            :value="guestForSeat(selectedTable, seat)?.id ?? ''"
                            :disabled="isSaving"
                            @change="assignSeat(selectedTable, seat, $event)"
                        >
                            <option value="">Libre</option>
                            <option v-for="guest in guests" :key="guest.id" :value="guest.id">{{ guest.name }}{{ guest.category?.name ? ` · ${guest.category.name}` : '' }}</option>
                        </select>
                    </label>
                </div>
            </div>
        </div>

        <div v-if="!tableNodes.length" class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-4 text-sm text-amber-900">
            <AppIcon name="table" :size="18" class="mt-0.5 shrink-0" />
            <div>
                <p class="font-semibold">Este evento todavía no tiene mesas distribuidas.</p>
                <p class="mt-0.5 text-xs text-amber-800">Usa «Agregar mesa» para comenzar a armar el croquis del salón.</p>
            </div>
        </div>
    </section>
</template>

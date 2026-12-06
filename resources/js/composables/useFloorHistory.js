/**
 * @empresa Bigbitbyte
 * @autor Carlos González Laines
 * @asistencia Claude (IA)
 * @creado 03/diciembre/2026
 * @modificado 05/diciembre/2026
 * @descripción Pilas de deshacer y rehacer del plano basadas en fotografías de su estado.
 */

import { computed, ref } from 'vue';

const LIMIT = 50;

export function useFloorHistory(capture, restore) {
    const past = ref([]);
    const future = ref([]);

    /** Guarda el estado previo a un cambio. Solo se restauran los invitados que el cambio afectó. */
    function record(state, guestIds = []) {
        past.value = [...past.value, { state, guestIds }].slice(-LIMIT);
        future.value = [];
    }

    async function travel(from, to) {
        const entry = from.value.at(-1);

        if (!entry) {
            return false;
        }

        const current = { state: capture(), guestIds: entry.guestIds };

        await restore({
            ...entry.state,
            guests: entry.state.guests.filter((guest) => entry.guestIds.includes(guest.id)),
        });

        from.value = from.value.slice(0, -1);
        to.value = [...to.value, current];

        return true;
    }

    return {
        canUndo: computed(() => past.value.length > 0),
        canRedo: computed(() => future.value.length > 0),
        record,
        undo: () => travel(past, future),
        redo: () => travel(future, past),
    };
}

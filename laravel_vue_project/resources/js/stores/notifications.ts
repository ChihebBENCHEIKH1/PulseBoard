import { defineStore } from 'pinia';
import { ref } from 'vue';

export interface Notification {
    id: number;
    type: 'success' | 'error' | 'info';
    message: string;
    timeout: number;
}

const DEFAULT_TIMEOUT = 5000;

export const useNotificationStore = defineStore('notifications', () => {
    const notifications = ref<Notification[]>([]);

    let nextId = 0;

    function add(type: Notification['type'], message: string, timeout = DEFAULT_TIMEOUT) {
        const id = nextId++;
        notifications.value.push({ id, type, message, timeout });

        if (timeout > 0) {
            setTimeout(() => remove(id), timeout);
        }

        return id;
    }

    function remove(id: number) {
        const index = notifications.value.findIndex((n) => n.id === id);
        if (index !== -1) {
            notifications.value.splice(index, 1);
        }
    }

    function success(message: string, timeout?: number) {
        return add('success', message, timeout);
    }

    function error(message: string, timeout?: number) {
        return add('error', message, timeout);
    }

    function info(message: string, timeout?: number) {
        return add('info', message, timeout);
    }

    return { notifications, success, error, info, remove };
});

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import api from '@/api/client';
import router from '@/router';

interface User {
    id: number;
    name: string;
    email: string;
}

export const useAuthStore = defineStore('auth', () => {
    const user = ref<User | null>(null);
    const token = ref<string | null>(localStorage.getItem('token'));
    const loading = ref(false);

    const isAuthenticated = computed(() => !!token.value);

    async function register(data: { name: string; email: string; password: string; password_confirmation: string }) {
        loading.value = true;
        try {
            const response = await api.post('/auth/register', data);
            token.value = response.data.token;
            user.value = response.data.user;
            localStorage.setItem('token', response.data.token);
            await router.push({ name: 'dashboard' });
        } finally {
            loading.value = false;
        }
    }

    async function login(data: { email: string; password: string }) {
        loading.value = true;
        try {
            const response = await api.post('/auth/login', data);
            token.value = response.data.token;
            user.value = response.data.user;
            localStorage.setItem('token', response.data.token);
            await router.push({ name: 'dashboard' });
        } finally {
            loading.value = false;
        }
    }

    async function fetchUser() {
        if (!token.value) return;
        try {
            const response = await api.get('/auth/me');
            user.value = response.data;
        } catch {
            token.value = null;
            localStorage.removeItem('token');
        }
    }

    async function logout() {
        try {
            await api.post('/auth/logout');
        } finally {
            token.value = null;
            user.value = null;
            localStorage.removeItem('token');
            await router.push({ name: 'login' });
        }
    }

    return { user, token, loading, isAuthenticated, register, login, fetchUser, logout };
});

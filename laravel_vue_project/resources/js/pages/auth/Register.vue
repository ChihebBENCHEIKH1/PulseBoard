<script setup lang="ts">
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const form = ref({ name: '', email: '', password: '', password_confirmation: '' });
const errors = ref<Record<string, string[]>>({});

async function submit() {
    errors.value = {};
    try {
        await auth.register(form.value);
    } catch (e: any) {
        if (e.response?.status === 422) {
            errors.value = e.response.data.errors;
        }
    }
}
</script>

<template>
    <form class="rounded-xl border border-gray-800 bg-gray-900 p-8" @submit.prevent="submit">
        <h2 class="mb-6 text-xl font-semibold text-white">Create your account</h2>

        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-sm font-medium text-gray-300">Name</label>
                <input
                    v-model="form.name"
                    type="text"
                    required
                    class="w-full rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-white placeholder-gray-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    placeholder="John Doe"
                />
                <p v-if="errors.name" class="mt-1 text-sm text-red-400">{{ errors.name[0] }}</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-300">Email</label>
                <input
                    v-model="form.email"
                    type="email"
                    required
                    class="w-full rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-white placeholder-gray-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    placeholder="you@example.com"
                />
                <p v-if="errors.email" class="mt-1 text-sm text-red-400">{{ errors.email[0] }}</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-300">Password</label>
                <input
                    v-model="form.password"
                    type="password"
                    required
                    class="w-full rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-white placeholder-gray-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    placeholder="••••••••"
                />
                <p v-if="errors.password" class="mt-1 text-sm text-red-400">{{ errors.password[0] }}</p>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-gray-300">Confirm Password</label>
                <input
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    class="w-full rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-white placeholder-gray-500 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    placeholder="••••••••"
                />
            </div>
        </div>

        <button
            type="submit"
            :disabled="auth.loading"
            class="mt-6 w-full rounded-lg bg-indigo-600 px-4 py-2.5 font-medium text-white transition-colors hover:bg-indigo-500 disabled:opacity-50"
        >
            {{ auth.loading ? 'Creating account...' : 'Create account' }}
        </button>

        <p class="mt-4 text-center text-sm text-gray-400">
            Already have an account?
            <RouterLink :to="{ name: 'login' }" class="text-indigo-400 hover:text-indigo-300">Sign in</RouterLink>
        </p>
    </form>
</template>

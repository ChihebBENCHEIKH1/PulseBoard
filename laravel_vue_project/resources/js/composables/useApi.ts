import { ref, type Ref } from 'vue';
import type { AxiosResponse, AxiosError } from 'axios';

interface UseApiReturn<T> {
    data: Ref<T | null>;
    loading: Ref<boolean>;
    error: Ref<string | null>;
    execute: (...args: unknown[]) => Promise<T | null>;
}

export function useApi<T>(
    apiFn: (...args: unknown[]) => Promise<AxiosResponse<T>>,
): UseApiReturn<T> {
    const data = ref<T | null>(null) as Ref<T | null>;
    const loading = ref(false);
    const error = ref<string | null>(null);

    async function execute(...args: unknown[]): Promise<T | null> {
        loading.value = true;
        error.value = null;

        try {
            const response = await apiFn(...args);
            data.value = response.data;
            return response.data;
        } catch (err) {
            const axiosError = err as AxiosError<{ message?: string }>;
            error.value =
                axiosError.response?.data?.message ??
                axiosError.message ??
                'An unexpected error occurred';
            return null;
        } finally {
            loading.value = false;
        }
    }

    return { data, loading, error, execute };
}

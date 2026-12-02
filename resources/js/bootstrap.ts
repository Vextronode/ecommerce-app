import axios from "axios";
import toast from "react-hot-toast";
import "./echo";

window.axios = axios;
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";

axios.interceptors.request.use((config) => {
    if (typeof window !== "undefined" && window.Echo?.socketId()) {
        config.headers["X-Socket-ID"] = window.Echo.socketId();
    }
    return config;
});

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error?.response?.status === 429) {
            const msg =
                error.response.data?.message ||
                "Terlalu banyak permintaan dalam waktu singkat. Mohon tunggu beberapa detik.";
            toast.error(msg, { id: "rate-limit-toast" });
        }
        return Promise.reject(error);
    }
);

if (typeof window !== "undefined") {
    const inFlightAxios = new Map<string, Promise<unknown>>();
    (["post", "put", "patch", "delete"] as const).forEach((method) => {
        const original = axios[method].bind(axios) as (
            url: string,
            ...args: unknown[]
        ) => Promise<unknown>;
        (axios as any)[method] = (url: string, ...args: unknown[]) => {
            let pathname = url;
            try {
                pathname = new URL(url, window.location.origin).pathname;
            } catch {
                // Keep raw url fallback
            }
            const key = `${method}:${pathname}`;
            const existing = inFlightAxios.get(key);
            if (existing) {
                return existing;
            }
            const promise = original(url, ...args).finally(() => {
                inFlightAxios.delete(key);
            });
            inFlightAxios.set(key, promise);
            return promise;
        };
    });
}

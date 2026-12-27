import axios from "axios";

// Every request to Laravel goes through this client. Login uses the session
// cookie, and axios sends Laravel's XSRF cookie back by itself.
const api = axios.create({
    baseURL: "/",
    timeout: 60000,
});

// The portal was closed while this page was open: reloading shows why.
api.interceptors.response.use(undefined, (error) => {
    if (error.response?.status === 503 && error.response.data?.maintenance) {
        window.location.reload();
    }
    return Promise.reject(error);
});

export default api;

import { apiClient, invalidateCache, setAuthToken } from '../client';
import { disableFcmPush } from '../../utils/fcmPush';

export const authApi = {
    login: async (payload) => {
        const res = await apiClient.post('/auth/login', payload);
        if (res.data?.data?.token) {
            setAuthToken(res.data.data.token);
        }
        return res.data;
    },
    getGoogleAuthUrl: () => apiClient.get('/auth/google/url').then((r) => r.data),
    forgotPassword: (email) => apiClient.post('/auth/forgot-password', { email }).then((r) => r.data),
    resetPassword: (payload) => apiClient.post('/auth/reset-password', payload).then((r) => r.data),
    register: async (payload) => {
        const res = await apiClient.post('/auth/register', payload);
        if (res.data?.data?.token) {
            setAuthToken(res.data.data.token);
        }
        return res.data;
    },
    logout: async () => {
        try {
            await disableFcmPush(authApi.deleteDeviceToken);
        } catch {
            // Ensure logout always completes even if push token cleanup fails
        }
        try {
            await apiClient.post('/auth/logout');
        } finally {
            setAuthToken(null);
            invalidateCache();
        }
    },
    me: () => apiClient.get('/auth/me').then((r) => r.data),
    getProfile: () => apiClient.get('/user/profile').then((r) => r.data),
    updateProfile: (payload) => apiClient.put('/user/profile', payload).then((r) => r.data),
    updatePassword: (payload) => apiClient.put('/user/password', payload).then((r) => r.data),
    updateAvatar: (formData) =>
        apiClient.post('/user/avatar', formData, { headers: { 'Content-Type': 'multipart/form-data' } }).then((r) => r.data),
    deleteAccount: (password) => apiClient.delete('/user/account', { data: { password } }).then((r) => r.data),
    getNotifications: (params = {}) => apiClient.get('/notifications', { params }).then((r) => r.data),
    getUnreadCount: () => apiClient.get('/notifications/unread-count').then((r) => r.data),
    markRead: (id) => apiClient.post(`/notifications/${id}/read`).then((r) => r.data),
    markAllRead: () => apiClient.post('/notifications/read-all').then((r) => r.data),
    deleteNotification: (id) => apiClient.delete(`/notifications/${id}`).then((r) => r.data),
    saveDeviceToken: (payload) => apiClient.post('/notifications/device-token', payload).then((r) => r.data),
    deleteDeviceToken: (token) => apiClient.delete('/notifications/device-token', { data: { token } }).then((r) => r.data),
};

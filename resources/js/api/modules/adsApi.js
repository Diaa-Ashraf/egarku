import { apiClient, invalidateCache } from '../client';

export const adsApi = {
    show: (id) => apiClient.get(`/ads/${id}`).then((r) => r.data),
    store: async (formData) => {
        const res = await apiClient.post('/ads', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        invalidateCache('/home');
        return res.data;
    },
    update: async (id, payload) => {
        const res = await apiClient.put(`/ads/${id}`, payload);
        invalidateCache('/home');
        return res.data;
    },
    renew: async (id) => {
        const res = await apiClient.post(`/ads/${id}/renew`);
        invalidateCache('/home');
        return res.data;
    },
    destroy: async (id) => {
        const res = await apiClient.delete(`/ads/${id}`);
        invalidateCache('/home');
        return res.data;
    },
    toggleSave: (id) => apiClient.post(`/ads/${id}/save`).then((r) => r.data),
    savedIds: () => apiClient.get('/ads/saved-ids').then((r) => r.data),
    savedAds: (params = {}) => apiClient.get('/ads/saved-ads', { params }).then((r) => r.data),
    contact: (id, payload) => apiClient.post(`/ads/${id}/contact`, payload).then((r) => r.data),
    report: (id, payload) => apiClient.post(`/ads/${id}/report`, payload).then((r) => r.data),
};

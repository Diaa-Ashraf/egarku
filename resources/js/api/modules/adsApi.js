import { apiClient, invalidateCache } from '../client';

export const adsApi = {
    show: (id, params = {}) => apiClient.get(`/ads/${id}`, { params }).then((r) => r.data),
    generateAiDraft: (payload) => apiClient.post('/ads/ai-draft', payload).then((r) => r.data),
    downloadImportTemplate: () =>
        apiClient.get('/ads/import/template', { responseType: 'blob' }).then((r) => r.data),
    previewImport: (payload) => {
        if (payload instanceof FormData) {
            return apiClient
                .post('/ads/import/preview', payload, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((r) => r.data);
        }
        return apiClient.post('/ads/import/preview', payload).then((r) => r.data);
    },
    commitImport: (payload) => apiClient.post('/ads/import/commit', payload).then((r) => r.data),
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
    report: (id, payload) => {
        if (payload instanceof FormData) {
            return apiClient
                .post(`/ads/${id}/report`, payload, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((r) => r.data);
        }
        return apiClient.post(`/ads/${id}/report`, payload).then((r) => r.data);
    },
    myReports: (page = 1) => apiClient.get('/reports/my', { params: { page } }).then((r) => r.data),
};

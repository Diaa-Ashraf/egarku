import { apiClient } from '../client';

export const handoverApi = {
    list: (params = {}) => apiClient.get('/inspections', { params }).then((r) => r.data),
    create: (formData) =>
        apiClient
            .post('/inspections', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            })
            .then((r) => r.data),
    show: (id) => apiClient.get(`/inspections/${id}`).then((r) => r.data),
    getByToken: (token) => apiClient.get(`/inspections/share/${token}`).then((r) => r.data),
    confirmByToken: (token, payload) => apiClient.post(`/inspections/share/${token}/confirm`, payload).then((r) => r.data),
};

import { apiClient, invalidateCache } from '../client';

export const dashboardApi = {
    getStats: () => apiClient.get('/dashboard/stats').then((r) => r.data),
    getMyAds: (params = {}) => apiClient.get('/dashboard/ads', { params }).then((r) => r.data),
    updateAvailability: async (adId, availability_status) => {
        const res = await apiClient.patch(`/dashboard/ads/${adId}/availability`, { availability_status });
        invalidateCache('/home');
        return res.data;
    },
    confirmAdAvailability: async (adId) => {
        const res = await apiClient.post(`/dashboard/ads/${adId}/confirm-availability`);
        invalidateCache('/home');
        return res.data;
    },
    getWeeklyDigest: () => apiClient.get('/dashboard/weekly-digest').then((r) => r.data),
    getShareKit: (adId) => apiClient.get(`/dashboard/ads/${adId}/share-kit`).then((r) => r.data),
    getInteractions: (params = {}) => apiClient.get('/dashboard/interactions', { params }).then((r) => r.data),
    getCrmLeads: (params = {}) => apiClient.get('/dashboard/crm/leads', { params }).then((r) => r.data),
    updateCrmLead: (leadId, payload) => apiClient.patch(`/dashboard/crm/leads/${leadId}`, payload).then((r) => r.data),
    replyCrmLead: (leadId, reply) => apiClient.post(`/dashboard/crm/leads/${leadId}/reply`, { reply }).then((r) => r.data),
    getAnalytics: () => apiClient.get('/dashboard/analytics').then((r) => r.data),
    getSubscription: () => apiClient.get('/dashboard/subscription').then((r) => r.data),
    getTransactions: (params = {}) => apiClient.get('/dashboard/transactions', { params }).then((r) => r.data),
    getReviews: (params = {}) => apiClient.get('/dashboard/reviews', { params }).then((r) => r.data),
    updateVendorProfile: (payload) => apiClient.put('/vendor/profile', payload).then((r) => r.data),
    getVerifications: () => apiClient.get('/vendor/verification-requests').then((r) => r.data),
    submitVerification: (formData) =>
        apiClient
            .post('/vendor/verification-requests', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            })
            .then((r) => r.data),
    subscribe: (payload) =>
        apiClient
            .post(
                '/subscribe',
                payload,
                payload instanceof FormData ? { headers: { 'Content-Type': 'multipart/form-data' } } : undefined
            )
            .then((r) => r.data),
    purchaseService: (payload) =>
        apiClient
            .post(
                '/services/purchase',
                payload,
                payload instanceof FormData ? { headers: { 'Content-Type': 'multipart/form-data' } } : undefined
            )
            .then((r) => r.data),
    getMatchingTenants: (adId) => apiClient.get(`/dashboard/ads/${adId}/matching-tenants`).then((r) => r.data),
    inviteTenant: (adId, payload) => apiClient.post(`/dashboard/ads/${adId}/invite-tenant`, payload).then((r) => r.data),
    getMarketingCatalog: () => apiClient.get('/marketing-orders/catalog').then((r) => r.data),
    createMarketingOrder: (payload) =>
        apiClient
            .post(
                '/marketing-orders',
                payload,
                payload instanceof FormData ? { headers: { 'Content-Type': 'multipart/form-data' } } : undefined
            )
            .then((r) => r.data),
    getMarketingOrders: (params = {}) => apiClient.get('/dashboard/marketing-orders', { params }).then((r) => r.data),
    chatVendor: (message) => apiClient.post('/chat/vendor', { message }).then((r) => r.data),
};

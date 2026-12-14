import { apiClient, cachedGet } from '../client';

export const publicApi = {
    getFeaturesConfig: () => cachedGet('/config/features', {}, 120000),
    joinWaitlist: (payload) => apiClient.post('/waitlist', payload).then((r) => r.data),
    getHome: (cityId = null) => cachedGet('/home', cityId ? { city_id: cityId } : {}, 60000),
    getMarketplaces: () => cachedGet('/marketplaces', {}, 180000),
    getMarketplace: (slug) => cachedGet(`/marketplace/${slug}`, {}, 120000),
    getMarketplaceAds: (slug, params = {}) =>
        apiClient.get(`/marketplace/${slug}/ads`, { params }).then((r) => r.data),
    search: (params = {}) => apiClient.get('/search', { params }).then((r) => r.data),
    getFeaturedAds: (params = {}) => apiClient.get('/featured-ads', { params }).then((r) => r.data),
    getCities: () => cachedGet('/cities', {}, 300000),
    getAreas: (cityId) => cachedGet(`/cities/${cityId}/areas`, {}, 300000),
    getVendor: (id, params = {}) => apiClient.get(`/vendors/${id}`, { params }).then((r) => r.data),
    submitVendorReview: (vendorId, payload) => apiClient.post(`/vendors/${vendorId}/reviews`, payload).then((r) => r.data),
    getPlans: (params = {}) => cachedGet('/plans', params, 120000),
    getPricing: () => cachedGet('/services/pricing', {}, 120000),
    getPublicUnit: (shareSlug, params = {}) => apiClient.get(`/u/${shareSlug}`, { params }).then((r) => r.data),
    estimateOldRent: (params = {}) => apiClient.get('/old-rent/estimate', { params }).then((r) => r.data),
    chatSearch: (payload) => apiClient.post('/chat', payload).then((r) => r.data),
};

import { apiClient } from '../client';

export const featuresApi = {
    // Rooms
    getRooms: (params = {}) => apiClient.get('/rooms', { params }).then((r) => r.data),
    getRoom: (id) => apiClient.get(`/rooms/${id}`).then((r) => r.data),
    publishRoom: (payload) => apiClient.post('/rooms', payload).then((r) => r.data),
    applyToRoom: (id, payload) => apiClient.post(`/rooms/${id}/apply`, payload).then((r) => r.data),
    myRoomApplications: (params = {}) => apiClient.get('/rooms/applications/my', { params }).then((r) => r.data),
    hostRoomApplications: (params = {}) => apiClient.get('/dashboard/rooms/applications', { params }).then((r) => r.data),
    acceptRoomApplication: (id, host_notes = '') =>
        apiClient.post(`/dashboard/rooms/applications/${id}/accept`, { host_notes }).then((r) => r.data),
    rejectRoomApplication: (id, host_notes = '') =>
        apiClient.post(`/dashboard/rooms/applications/${id}/reject`, { host_notes }).then((r) => r.data),
    payRoomPayment: (paymentId, payload = 'instapay') => {
        if (typeof FormData !== 'undefined' && payload instanceof FormData) {
            return apiClient
                .post(`/rooms/payments/${paymentId}/pay`, payload, {
                    headers: { 'Content-Type': 'multipart/form-data' },
                })
                .then((r) => r.data);
        }
        const body = typeof payload === 'string' ? { method: payload } : payload;
        return apiClient.post(`/rooms/payments/${paymentId}/pay`, body).then((r) => r.data);
    },

    // Smart Matching
    getMatchProfiles: () => apiClient.get('/matching/profiles').then((r) => r.data),
    createMatchProfile: (payload) => apiClient.post('/matching/profiles', payload).then((r) => r.data),
    deleteMatchProfile: (id) => apiClient.delete(`/matching/profiles/${id}`).then((r) => r.data),
    getProfileMatches: (id) => apiClient.get(`/matching/profiles/${id}/matches`).then((r) => r.data),
    parsePrompt: (prompt) => apiClient.post('/matching/parse-prompt', { prompt }).then((r) => r.data),
    getInvitations: () => apiClient.get('/matching/invitations').then((r) => r.data),
    respondInvitation: (id, status) => apiClient.patch(`/matching/invitations/${id}/respond`, { status }).then((r) => r.data),

    // Contracts & Reviews
    getContracts: (params = {}) => apiClient.get('/contracts', { params }).then((r) => r.data),
    signContract: (id) => apiClient.post(`/contracts/${id}/sign`).then((r) => r.data),
    completeContract: (id) => apiClient.post(`/contracts/${id}/complete`).then((r) => r.data),
    markContractPaymentPaid: (paymentId) => apiClient.post(`/contract-payments/${paymentId}/mark-paid`).then((r) => r.data),
    submitContractReview: (contractId, payload) => apiClient.post(`/contracts/${contractId}/reviews`, payload).then((r) => r.data),

    // Credit Score
    getMyCreditScore: () => apiClient.get('/credit-score/me').then((r) => r.data),
    getTenantTrustProfile: (userId) => apiClient.get(`/tenants/${userId}/trust-profile`).then((r) => r.data),

    // B2B Corporate Housing
    getB2bAccounts: () => apiClient.get('/b2b/accounts').then((r) => r.data),
    registerB2bAccount: (payload) => apiClient.post('/b2b/accounts', payload).then((r) => r.data),
    createB2bRequest: (payload) => apiClient.post('/b2b/requests', payload).then((r) => r.data),
    getB2bRequests: (accountId) => apiClient.get(`/b2b/accounts/${accountId}/requests`).then((r) => r.data),
    getB2bInvoices: (accountId) => apiClient.get(`/b2b/accounts/${accountId}/invoices`).then((r) => r.data),
    getB2bInvoice: (invoiceId) => apiClient.get(`/b2b/invoices/${invoiceId}`).then((r) => r.data),
    payB2bInvoice: (invoiceId, method) => apiClient.post(`/b2b/invoices/${invoiceId}/pay`, { method }).then((r) => r.data),
};

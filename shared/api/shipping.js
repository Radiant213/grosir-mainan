import apiClient from './client';

export const shippingApi = {
  getRates: async (payload) => {
    const response = await apiClient.post('/shipping/rates', payload);
    return response.data;
  },

  searchAreas: async (q = '') => {
    const response = await apiClient.get('/shipping/areas', { params: { q } });
    return response.data;
  },
};

export default shippingApi;

import apiClient from './client';

export const ordersApi = {
  getOrders: async (page = 1) => {
    const response = await apiClient.get('/orders', { params: { page } });
    return response.data;
  },

  getOrderById: async (id) => {
    const response = await apiClient.get(`/orders/${id}`);
    return response.data.order;
  },

  createOrder: async (checkoutData) => {
    const response = await apiClient.post('/orders', checkoutData);
    return response.data;
  },

  cancelOrder: async (id) => {
    const response = await apiClient.put(`/orders/${id}/cancel`);
    return response.data;
  },

  confirmDelivery: async (id) => {
    const response = await apiClient.post(`/orders/${id}/confirm-delivery`);
    return response.data;
  },

  downloadInvoicePdf: async (id, filename = null) => {
    const response = await apiClient.get(`/orders/${id}/invoice-pdf`, {
      responseType: 'blob',
    });

    const blob = new Blob([response.data], { type: 'application/pdf' });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    const safeName = filename || `Invoice-Order-${id}.pdf`;
    link.href = url;
    link.setAttribute('download', safeName.endsWith('.pdf') ? safeName : `${safeName}.pdf`);
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);

    return blob;
  },
};

export default ordersApi;

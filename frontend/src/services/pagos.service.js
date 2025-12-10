import apiClient from '../apiClient.js';

export const pagosService = {
  async getAllPagos() {
    const response = await apiClient.get('/pagos');
    return response.data;
  },

  async getPago(id) {
    const response = await apiClient.get(`/pagos?id=${id}`);
    return response.data;
  },

  async createPago(pagoData) {
    const response = await apiClient.post('/pagos', pagoData);
    return response.data;
  },

  async updatePago(id, pagoData) {
    const response = await apiClient.put(`/pagos?id=${id}`, pagoData);
    return response.data;
  },

  async deletePago(id) {
    const response = await apiClient.delete(`/pagos?id=${id}`);
    return response.data;
  }
};

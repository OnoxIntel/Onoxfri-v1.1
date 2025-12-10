import apiClient from '../apiClient.js';

export const suscripcionesService = {
  async getAllSuscripciones() {
    const response = await apiClient.get('/suscripciones');
    return response.data;
  },

  async getSuscripcion(id) {
    const response = await apiClient.get(`/suscripciones?id=${id}`);
    return response.data;
  },

  async createSuscripcion(data) {
    const response = await apiClient.post('/suscripciones', data);
    return response.data;
  },

  async updateSuscripcion(id, data) {
    const response = await apiClient.put(`/suscripciones?id=${id}`, data);
    return response.data;
  },

  async deleteSuscripcion(id) {
    const response = await apiClient.delete(`/suscripciones?id=${id}`);
    return response.data;
  }
};

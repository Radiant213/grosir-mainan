import apiClient from './client';

export const catalogApi = {
  exportCatalog: async (format = 'pdf') => {
    const safeFormat = format === 'xlsx' ? 'xlsx' : 'pdf';
    const response = await apiClient.get('/catalog/export', {
      params: { format: safeFormat },
      responseType: 'blob',
    });

    const ext = safeFormat === 'xlsx' ? 'xlsx' : 'pdf';
    const mime = safeFormat === 'xlsx'
      ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      : 'application/pdf';
    const blob = new Blob([response.data], { type: mime });
    const url = window.URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.setAttribute('download', `Katalog_Grosir.${ext}`);
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.URL.revokeObjectURL(url);

    return blob;
  },
};

export default catalogApi;

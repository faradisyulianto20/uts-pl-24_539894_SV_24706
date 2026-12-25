import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE || '/api',
  headers: {
    Accept: 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('token')
      if (window.location.pathname !== '/login') {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  },
)

// Daftar Bacaan (bookmark). Kontrak lengkap ada di openapi.yaml.
export const listBookmarks = () => api.get('/bookmarks')
export const addBookmark = (postId) => api.post(`/posts/${postId}/bookmark`)
export const removeBookmark = (postId) => api.delete(`/posts/${postId}/bookmark`)

export default api

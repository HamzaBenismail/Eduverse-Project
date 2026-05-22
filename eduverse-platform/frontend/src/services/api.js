import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',
  headers: {
    Accept: 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('eduverse_token')

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

export function getErrorMessage(error) {
  const data = error.response?.data

  if (data?.message) {
    return data.message
  }

  if (data?.errors) {
    return Object.values(data.errors).flat().join(' ')
  }

  return 'Une erreur est survenue. Veuillez réessayer.'
}

export default api

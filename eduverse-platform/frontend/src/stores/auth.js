import { defineStore } from 'pinia'
import api from '../services/api'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    token: localStorage.getItem('eduverse_token'),
    user: JSON.parse(localStorage.getItem('eduverse_user') || 'null'),
    loading: false,
  }),

  getters: {
    isAuthenticated: (state) => Boolean(state.token),
    role: (state) => state.user?.role || null,
    isTeacher: (state) => state.user?.role === 'teacher',
    isStudent: (state) => state.user?.role === 'student',
    isAdmin: (state) => state.user?.role === 'admin',
  },

  actions: {
    setSession(payload) {
      this.token = payload.token
      this.user = payload.user
      localStorage.setItem('eduverse_token', payload.token)
      localStorage.setItem('eduverse_user', JSON.stringify(payload.user))
    },

    clearSession() {
      this.token = null
      this.user = null
      localStorage.removeItem('eduverse_token')
      localStorage.removeItem('eduverse_user')
    },

    async register(form) {
      const { data } = await api.post('/auth/register', form)
      this.setSession(data)
    },

    async login(form) {
      const { data } = await api.post('/auth/login', form)
      this.setSession(data)
    },

    async fetchMe() {
      if (!this.token) return

      const { data } = await api.get('/auth/me')
      this.user = data.user
      localStorage.setItem('eduverse_user', JSON.stringify(data.user))
    },

    async logout() {
      try {
        await api.post('/auth/logout')
      } finally {
        this.clearSession()
      }
    },
  },
})

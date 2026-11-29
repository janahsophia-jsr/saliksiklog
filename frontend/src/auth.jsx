import { createContext, useCallback, useContext, useEffect, useState } from 'react'
import { api } from './api.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(true)

  // On every page load/refresh, ask the server if the PHP session is still valid.
  useEffect(() => {
    let cancelled = false
    api.get('me.php')
      .then((d) => { if (!cancelled) setUser(d.user) })
      .catch(() => { if (!cancelled) setUser(null) })
      .finally(() => { if (!cancelled) setLoading(false) })
    return () => { cancelled = true }
  }, [])

  const login = useCallback(async (email, password) => {
    const d = await api.post('login.php', { email, password })
    setUser(d.user)
    return d.user
  }, [])

  const logout = useCallback(async () => {
    try { await api.post('logout.php', {}) } catch { /* ignore */ }
    setUser(null)
  }, [])

  // Don't render routes until we know whether the user is logged in,
  // otherwise RequireRole would bounce to /login before the check finishes.
  if (loading) return null

  return <AuthContext.Provider value={{ user, loading, login, logout }}>{children}</AuthContext.Provider>
}

export const useAuth = () => useContext(AuthContext)

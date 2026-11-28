import { createContext, useCallback, useContext, useState } from 'react'
import { api } from './api.js'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null)

  const login = useCallback(async (email, password) => {
    const d = await api.post('login.php', { email, password })
    setUser(d.user)
    return d.user
  }, [])

  const logout = useCallback(async () => {
    setUser(null)
  }, [])

  return <AuthContext.Provider value={{ user, loading: false, login, logout }}>{children}</AuthContext.Provider>
}

export const useAuth = () => useContext(AuthContext)
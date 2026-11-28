import { Navigate, Route, Routes } from 'react-router-dom'
import { useAuth } from './auth.jsx'
import Layout from './components/Layout.jsx'
import Login from './pages/Login.jsx'
import FacultyPublications from './pages/FacultyPublications.jsx'
import DirectorDashboard from './pages/DirectorDashboard.jsx'

function RequireRole({ role, children }) {
  const { user } = useAuth()
  
  if (!user) return <Navigate to="/login" replace />
  if (user.role !== role) return <Navigate to={user.role === 'research_director' ? '/admin' : '/'} replace />
  return children
}

export default function App() {
  const { user } = useAuth()

  return (
    <Routes>
      <Route path="/login" element={user ? <Navigate to={user.role === 'research_director' ? '/admin' : '/'} replace /> : <Login />} />
      
      <Route element={<Layout />}>
        <Route path="/" element={<RequireRole role="faculty"><FacultyPublications /></RequireRole>} />
        <Route path="/admin" element={<RequireRole role="research_director"><DirectorDashboard /></RequireRole>} />
      </Route>
      
      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
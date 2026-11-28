import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { showToast } from '../toast.js'

export default function FacultyPublications() {
    const [publications, setPublications] = useState([])
    const [loading, setLoading] = useState(true)

    const [title, setTitle] = useState('')
    const [authors, setAuthors] = useState('')
    const [venue, setVenue] = useState('')
    const [year, setYear] = useState('')
    const [type, setType] = useState('journal')
    const [editingId, setEditingId] = useState(null)
    const [deleteId, setDeleteId] = useState(null)

    const loadData = () => {
        setLoading(true)
        api.get('publications.php')
            .then(data => setPublications(data))
            .catch(err => showToast(err.message, 'error'))
            .finally(() => setLoading(false))
    }

    useEffect(() => { loadData() }, [])

    const handleSave = async (e) => {
        e.preventDefault()
        const payload = { title, author_list: authors, venue_or_journal: venue, publication_year: year, type }
        try {
            if (editingId) {
                await api.put(`publications.php?id=${editingId}`, payload)
                showToast('Publication updated!', 'success')
            } else {
                await api.post('publications.php', payload)
                showToast('Publication added!', 'success')
            }
            setTitle(''); setAuthors(''); setVenue(''); setYear(''); setType('journal'); setEditingId(null)
            loadData()
        } catch (err) {
            showToast(err.message, 'error')
        }
    }

    const handleEdit = (pub) => {
        setEditingId(pub.id)
        setTitle(pub.title); setAuthors(pub.author_list); setVenue(pub.venue_or_journal); setYear(pub.publication_year); setType(pub.type)
        window.scrollTo(0, 0)
    }

    const confirmDelete = async () => {
        try {
            await api.del(`publications.php?id=${deleteId}`)
            showToast('Publication deleted.', 'success')
            setDeleteId(null)
            loadData()
        } catch (err) {
            showToast(err.message, 'error')
            setDeleteId(null)
        }
    }

    return (
        <div>
            <div className="page-header">
                <h1>My Publications</h1>
                <p>Manage and track your research outputs</p>
            </div>

            <div className="card">
                <div className="card-header">{editingId ? 'Edit Publication' : 'Add New Publication'}</div>
                <form onSubmit={handleSave} style={{ padding: '20px', display: 'grid', gap: '15px' }}>
                    <div className="form-group">
                        <label>Title</label>
                        <input value={title} onChange={e => setTitle(e.target.value)} required placeholder="e.g. AI in Education" />
                    </div>
                    <div className="form-group">
                        <label>Authors</label>
                        <input value={authors} onChange={e => setAuthors(e.target.value)} required placeholder="e.g. Rosario, J." />
                    </div>
                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '15px' }}>
                        <div className="form-group">
                            <label>Journal/Venue</label>
                            <input value={venue} onChange={e => setVenue(e.target.value)} required />
                        </div>
                        <div className="form-group">
                            <label>Year</label>
                            <select value={year} onChange={e => setYear(e.target.value)} required>
                                <option value="" disabled>Select Year</option>
                                {Array.from({ length: 20 }, (_, i) => new Date().getFullYear() - i).map(y => (
                                    <option key={y} value={y}>{y}</option>
                                ))}
                            </select>
                        </div>
                        <div className="form-group">
                            <label>Type</label>
                            <select value={type} onChange={e => setType(e.target.value)}>
                                <option value="journal">Journal</option>
                                <option value="conference">Conference</option>
                                <option value="book_chapter">Book Chapter</option>
                            </select>
                        </div>
                    </div>
                    <div style={{ display: 'flex', gap: '10px', marginTop: '10px' }}>
                        <button type="submit" className="btn-pink" style={{ width: 'auto' }}>
                            {editingId ? 'Save Changes' : 'Add Publication'}
                        </button>
                        {editingId && (
                            <button type="button" onClick={() => { setEditingId(null); setTitle(''); setAuthors(''); setVenue(''); setYear(''); }} className="btn-logout">
                                Cancel
                            </button>
                        )}
                    </div>
                </form>
            </div>

            <div className="card">
                <div className="card-header">Research Outputs</div>
                {loading ? <p style={{ padding: '20px' }}>Loading...</p> : (
                    <ul className="data-list">
                        {publications.map(pub => (
                            <li key={pub.id} className="data-item">
                                <div>
                                    <div className="data-title">{pub.title}</div>
                                    <div className="data-sub">{pub.venue_or_journal} • {pub.publication_year} • {pub.type}</div>
                                </div>
                                <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                                    <span className={`badge ${pub.status === 'verified' ? 'badge-verified' : 'badge-pending'}`}>
                                        {pub.status}
                                    </span>
                                    {pub.status === 'pending' && (
                                        <>
                                            <button onClick={() => handleEdit(pub)} className="btn-logout" style={{ padding: '6px 12px', fontSize: '12px' }}>Edit</button>
                                            <button onClick={() => setDeleteId(pub.id)} className="btn-logout" style={{ padding: '6px 12px', fontSize: '12px', color: 'red', borderColor: 'red' }}>Delete</button>
                                        </>
                                    )}
                                </div>
                            </li>
                        ))}
                        {publications.length === 0 && <li className="data-item text-muted">No publications found.</li>}
                    </ul>
                )}
            </div>

            {deleteId && (
                <div className="modal-overlay">
                    <div className="modal-box">
                        <h3>Delete Publication</h3>
                        <p>Are you sure you want to delete this publication? This action cannot be undone.</p>
                        <div className="modal-actions">
                            <button onClick={() => setDeleteId(null)} className="btn-cancel">Cancel</button>
                            <button onClick={confirmDelete} className="btn-confirm">Delete</button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    )
}
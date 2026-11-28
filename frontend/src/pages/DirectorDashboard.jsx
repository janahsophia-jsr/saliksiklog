import { useEffect, useState } from 'react'
import { api } from '../api.js'
import { showToast } from '../toast.js'

export default function DirectorDashboard() {
    const [reports, setReports] = useState(null)
    const [publications, setPublications] = useState([])
    const [loading, setLoading] = useState(true)
    const [verifyId, setVerifyId] = useState(null)

    const loadData = () => {
        setLoading(true)
        Promise.all([api.get('reports.php'), api.get('publications.php')])
            .then(([reportData, pubsData]) => {
                setReports(reportData.report)
                setPublications(pubsData)
            })
            .catch(err => showToast(err.message, 'error'))
            .finally(() => setLoading(false))
    }

    useEffect(() => { loadData() }, [])

    const confirmVerify = async () => {
        try {
            await api.put(`publications.php?id=${verifyId}`, { status: 'verified' })
            showToast('Publication verified!', 'success')
            setVerifyId(null)
            loadData()
        } catch (err) {
            showToast(err.message, 'error')
            setVerifyId(null)
        }
    }

    if (loading) return <p>Loading analytics...</p>

    return (
        <div>
            <div className="page-header">
                <h1>Director Dashboard</h1>
                <p>Institution-wide research output analytics</p>
            </div>

            <div className="card">
                <div className="card-header">Key Feature: Output Count per Department</div>
                {!reports ? <p className="data-item">No data available.</p> : (
                    <table className="report-table">
                        <thead>
                            <tr>
                                <th>Department</th>
                                <th>Year</th>
                                <th>Type</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            {Object.entries(reports).map(([dept, years]) => (
                                Object.entries(years).map(([year, types]) => (
                                    Object.entries(types).map(([type, count]) => (
                                        <tr key={`${dept}-${year}-${type}`}>
                                            <td><strong>{dept}</strong></td>
                                            <td>{year}</td>
                                            <td style={{ textTransform: 'capitalize' }}>{type.replace('_', ' ')}</td>
                                            <td><span className="badge badge-verified">{count}</span></td>
                                        </tr>
                                    ))
                                ))
                            ))}
                        </tbody>
                    </table>
                )}
            </div>

            <div className="card">
                <div className="card-header">Manage All Publications</div>
                <ul className="data-list">
                    {publications.map(pub => (
                        <li key={pub.id} className="data-item">
                            <div>
                                <div className="data-title">{pub.title}</div>
                                <div className="data-sub">{pub.department} • {pub.venue_or_journal} • {pub.publication_year}</div>
                            </div>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                                <span className={`badge ${pub.status === 'verified' ? 'badge-verified' : 'badge-pending'}`}>
                                    {pub.status}
                                </span>
                                {pub.status === 'pending' && (
                                    <button onClick={() => setVerifyId(pub.id)} className="btn-pink" style={{ width: 'auto', padding: '6px 12px', fontSize: '12px' }}>
                                        Verify
                                    </button>
                                )}
                            </div>
                        </li>
                    ))}
                </ul>
            </div>

            {verifyId && (
                <div className="modal-overlay">
                    <div className="modal-box">
                        <h3>Verify Publication</h3>
                        <p>Are you sure you want to verify this? The faculty member will no longer be able to edit it.</p>
                        <div className="modal-actions">
                            <button onClick={() => setVerifyId(null)} className="btn-cancel">Cancel</button>
                            <button onClick={confirmVerify} className="btn-pink" style={{ width: 'auto' }}>Verify</button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    )
}
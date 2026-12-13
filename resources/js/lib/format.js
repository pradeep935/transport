export const money = (n) => (n === null || n === undefined || n === '' ? 'Negotiable' : `₹${Number(n).toLocaleString('en-IN')}`);
export const day = (iso) => (iso ? new Date(`${iso}T00:00:00`).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }) : '—');
export const km = (load) => (load.distance ? `${load.distance.toLocaleString('en-IN')} km` : 'Distance n/a');
export const payTone = { Paid: 'green', 'Partially Paid': 'yellow', Pending: 'yellow', Overdue: 'red' };

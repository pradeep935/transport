export const PERIODS = ['Today', 'Weekly', 'Monthly', 'Quarterly', 'Half Yearly', 'Yearly', 'Financial Year', 'Custom'];

export function inPeriod(iso, period, today) {
    if (!iso) return false;
    if (period.name === 'Custom') return (!period.from || iso >= period.from) && (!period.to || iso <= period.to);
    if (period.name === 'Financial Year') {
        // April to March.
        const start = Number(today.slice(0, 4)) - (Number(today.slice(5, 7)) < 4 ? 1 : 0);
        return iso >= `${start}-04-01` && iso <= `${start + 1}-03-31`;
    }
    const days = { Today: 0, Weekly: 7, Monthly: 30, Quarterly: 91, 'Half Yearly': 182, Yearly: 365 }[period.name];

    return (new Date(today) - new Date(iso)) / 86400000 <= days;
}

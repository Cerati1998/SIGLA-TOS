/**
 * `isoWeek(date)`: the week of the year of a date written AAAA-MM-DD, as ISO 8601 counts it, the same that PHP gives with
 * `isoWeek()`. An empty or wrong date gives an empty text. The vessel call windows show it next to the ETA (H58), and the
 * GWF report counts the same week (H59).
 */
window.isoWeek = (date) => {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(date ?? '');

    if (! match) {
        return '';
    }

    const day = new Date(Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])));

    if (Number.isNaN(day.getTime())) {
        return '';
    }

    const weekday = day.getUTCDay() || 7;
    day.setUTCDate(day.getUTCDate() + 4 - weekday);
    const firstDay = new Date(Date.UTC(day.getUTCFullYear(), 0, 1));

    return String(Math.ceil(((day - firstDay) / 86400000 + 1) / 7));
};

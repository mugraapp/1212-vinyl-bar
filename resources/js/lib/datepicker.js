// Shared helpers for the Air Datepicker fields in the admin.

export const mk = {
    days: ['Недела', 'Понеделник', 'Вторник', 'Среда', 'Четврток', 'Петок', 'Сабота'],
    daysShort: ['Нед', 'Пон', 'Вто', 'Сре', 'Чет', 'Пет', 'Саб'],
    daysMin: ['Не', 'По', 'Вт', 'Ср', 'Че', 'Пе', 'Са'],
    months: ['Јануари', 'Февруари', 'Март', 'Април', 'Мај', 'Јуни', 'Јули', 'Август', 'Септември', 'Октомври', 'Ноември', 'Декември'],
    monthsShort: ['Јан', 'Фев', 'Мар', 'Апр', 'Мај', 'Јун', 'Јул', 'Авг', 'Сеп', 'Окт', 'Ное', 'Дек'],
    today: 'Денес',
    clear: 'Избриши',
    dateFormat: 'dd.MM.yyyy',
    timeFormat: 'HH:mm',
    firstDay: 1,
};

const pad = (n) => String(n).padStart(2, '0');

/** "2027-02-15" (or "2027-02-15T20:00") -> local Date at midnight, or null. */
export function parseYmd(value) {
    const m = String(value ?? '').match(/^(\d{4})-(\d{2})-(\d{2})/);
    return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : null;
}

/** Local Date -> "YYYY-MM-DD" (no UTC shift). */
export function toYmd(d) {
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

/** Split "YYYY-MM-DDTHH:mm" (or with a space) into date and time parts. */
export function splitDateTime(value) {
    const m = String(value ?? '').match(/^(\d{4}-\d{2}-\d{2})(?:[T ](\d{2}:\d{2}))?/);
    return m ? { date: m[1], time: m[2] ?? '' } : { date: '', time: '' };
}

/** Join date + time into the "YYYY-MM-DDTHH:mm" shape datetime-local used. */
export function joinDateTime(date, time, fallbackTime = '00:00') {
    return date ? `${date}T${time || fallbackTime}` : '';
}

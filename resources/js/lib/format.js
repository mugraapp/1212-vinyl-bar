// Macedonian names are hardcoded because not every browser ships mk-MK locale data.
const tz = 'Europe/Skopje';
const MONTHS = ['јануари', 'февруари', 'март', 'април', 'мај', 'јуни', 'јули', 'август', 'септември', 'октомври', 'ноември', 'декември'];
const MONTHS_SHORT = ['јан', 'фев', 'мар', 'апр', 'мај', 'јун', 'јул', 'авг', 'сеп', 'окт', 'ное', 'дек'];
const WEEKDAYS = ['недела', 'понеделник', 'вторник', 'среда', 'четврток', 'петок', 'сабота'];

/** Date parts in Skopje time, independent of the visitor's time zone. */
function parts(iso) {
    const d = new Date(iso);
    const p = Object.fromEntries(
        new Intl.DateTimeFormat('en-US', {
            year: 'numeric', month: 'numeric', day: 'numeric', hour: '2-digit', minute: '2-digit', weekday: 'short', hour12: false, timeZone: tz,
        }).formatToParts(d).map((x) => [x.type, x.value]),
    );
    const wd = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].indexOf(p.weekday);
    return {
        year: +p.year, month: +p.month - 1, day: +p.day, weekday: wd,
        hour: p.hour === '24' ? '00' : p.hour, minute: p.minute,
    };
}

export const day = (iso) => parts(iso).day;
export const monthShort = (iso) => MONTHS_SHORT[parts(iso).month];
export const dayMonth = (iso) => `${day(iso)} ${monthShort(iso)}`;
export const weekday = (iso) => WEEKDAYS[parts(iso).weekday];
export const time = (iso) => { const p = parts(iso); return `${p.hour}:${p.minute}`; };

export function fullDate(iso) {
    const p = parts(iso);
    return `${WEEKDAYS[p.weekday]}, ${p.day} ${MONTHS[p.month]} ${p.year}`;
}

export function timeRange(start, end) {
    return end ? `${time(start)} – ${time(end)}` : time(start);
}

/** Value for <input type="datetime-local"> in Skopje time. */
export function toLocalInput(iso) {
    if (!iso) return '';
    const p = parts(iso);
    const pad = (n) => String(n).padStart(2, '0');
    return `${p.year}-${pad(p.month + 1)}-${pad(p.day)}T${p.hour}:${p.minute}`;
}

export function price(course) {
    if (course.price_eur == null || course.price_eur === '') return 'Цена наскоро';
    return `€${course.price_eur}${course.price_unit ? ' / ' + course.price_unit : ''}`;
}

/** Amount in Macedonian denars, e.g. "12 345 ден." (decimals only when present). */
export function mkd(value) {
    const n = Number(value ?? 0);
    const [int, dec] = Math.abs(n).toFixed(2).split('.');
    const grouped = int.replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    return `${n < 0 ? '−' : ''}${grouped}${dec !== '00' ? ',' + dec : ''} ден.`;
}

/** YYYY-MM-DD → "15.02.2027" */
export const dmy = (ymd) => (ymd ? ymd.slice(0, 10).split('-').reverse().join('.') : '');

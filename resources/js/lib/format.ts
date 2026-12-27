const LOCALE = 'es-ES';

const money = new Intl.NumberFormat(LOCALE, {
    style: 'currency',
    currency: 'EUR',
});
const weight = new Intl.NumberFormat(LOCALE, {
    style: 'unit',
    unit: 'kilogram',
    maximumFractionDigits: 3,
});
const dateTime = new Intl.DateTimeFormat(LOCALE, {
    dateStyle: 'medium',
    timeStyle: 'short',
});
// A calendar day has no time zone: without this it could show the day before.
const day = new Intl.DateTimeFormat(LOCALE, {
    dateStyle: 'full',
    timeZone: 'UTC',
});

export const formatMoney = (cents: number): string => money.format(cents / 100);

export const formatWeight = (grams: number): string =>
    weight.format(grams / 1000);

/** The server sends UTC and each browser shows it in its own time zone. */
export const formatDateTime = (iso: string): string =>
    dateTime.format(new Date(iso));

/** For dates like 2027-01-05. */
export const formatDay = (date: string): string => day.format(new Date(date));

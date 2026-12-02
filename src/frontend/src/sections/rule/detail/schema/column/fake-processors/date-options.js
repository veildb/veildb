const pad = (number) => String(number).padStart(2, '0');

// The picker works with local-midnight dates; going through toISOString()/new Date('YYYY-MM-DD')
// shifts them through UTC and moves the stored day by one outside UTC.
// Returns null for a half-typed (invalid) date so callers can skip the update.
export const toDateOption = (date) => {
  if (!date) return '';
  if (Number.isNaN(date.getTime())) return null;

  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
};

export const fromDateOption = (value) => {
  if (!value) return null;

  const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
  if (!match) return new Date(value);

  const [, year, month, day] = match.map(Number);
  return new Date(year, month - 1, day);
};

import { getCronStringFromValues, setValuesFromCronString } from './converter';
import { DEFAULT_LOCALE_EN } from './locale';

const SHORTCUTS = ['@yearly', '@annually', '@monthly', '@weekly', '@daily', '@midnight', '@hourly'];

function parse(cronString, allowEmpty = 'never') {
  const parsed = { onError: jest.fn() };
  const set = (field) => (value) => { parsed[field] = value; };

  setValuesFromCronString(
    cronString,
    set('internalError'),
    parsed.onError,
    allowEmpty,
    { current: '' },
    false,
    DEFAULT_LOCALE_EN,
    SHORTCUTS,
    set('minutes'),
    set('hours'),
    set('monthDays'),
    set('months'),
    set('weekDays'),
    set('period'),
  );

  return parsed;
}

const serialise = ({
  period, months, monthDays, weekDays, hours, minutes,
}) => getCronStringFromValues(period, months, monthDays, weekDays, hours, minutes, false, undefined);

describe('cron parsing', () => {
  test('a step expression expands to the matching values', () => {
    expect(parse('*/15 2 * * *')).toMatchObject({ period: 'day', minutes: [0, 15, 30, 45], hours: [2] });
  });

  test('the most specific field set decides the period', () => {
    expect(parse('0 3 * * 1').period).toBe('week');
    expect(parse('0 3 1 * *').period).toBe('month');
    expect(parse('0 3 1 6 *').period).toBe('year');
    expect(parse('5 * * * *').period).toBe('hour');
  });

  test('day and month names are understood and Sunday as 7 becomes 0', () => {
    expect(parse('0 0 * JAN,MAR MON-FRI')).toMatchObject({ months: [1, 3], weekDays: [1, 2, 3, 4, 5] });
    expect(parse('0 0 * * 7').weekDays).toEqual([0]);
  });

  test('shortcuts are expanded', () => {
    expect(parse('@weekly')).toMatchObject({
      period: 'week', minutes: [0], hours: [0], weekDays: [0],
    });
  });

  test.each([
    ['an out of range value', '60 * * * *'],
    ['a reversed range', '0 5-2 * * *'],
    ['a wrong number of fields', '* * * *'],
    ['garbage', 'every day'],
    ['an empty value when empty is not allowed', ''],
  ])('reports an error for %s', (_, cronString) => {
    const result = parse(cronString);

    expect(result.internalError).toBe(true);
    expect(result.onError).toHaveBeenLastCalledWith(expect.objectContaining({ type: 'invalid_cron' }));
  });

  test('an empty value is accepted when empty is allowed', () => {
    const result = parse('', 'always');

    expect(result.internalError).toBe(false);
    expect(result.onError).not.toHaveBeenCalledWith(expect.objectContaining({ type: 'invalid_cron' }));
  });
});

describe('cron serialising', () => {
  test('consecutive values collapse into ranges and regular ones into steps', () => {
    expect(serialise({
      period: 'week', weekDays: [1, 2, 3, 5], hours: [9], minutes: [0, 20, 40],
    })).toBe('*/20 9 * * 1-3,5');
  });

  test('fields that do not belong to the selected period are dropped', () => {
    const values = {
      months: [6], monthDays: [15], weekDays: [1], hours: [3], minutes: [30],
    };

    expect(serialise({ ...values, period: 'day' })).toBe('30 3 * * *');
    expect(serialise({ ...values, period: 'hour' })).toBe('30 * * * *');
    expect(serialise({ ...values, period: 'minute' })).toBe('* * * * *');
  });

  test('selecting every value of a field serialises to a wildcard', () => {
    const allHours = Array.from({ length: 24 }, (_, hour) => hour);

    expect(serialise({ period: 'day', hours: allHours, minutes: [0] })).toBe('0 * * * *');
  });

  test('a parsed expression serialises back to the same expression', () => {
    expect(serialise(parse('0,30 8-17 * * 1-5'))).toBe('0,30 8-17 * * 1-5');
    expect(serialise(parse('15 4 1,15 * *'))).toBe('15 4 1,15 * *');
  });
});

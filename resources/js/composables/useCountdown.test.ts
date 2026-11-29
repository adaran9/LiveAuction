import { describe, expect, it } from 'vitest';
import { formatRemaining } from './useCountdown';

describe('formatRemaining', () => {
    it.each([
        [0, '0m 00s'],
        [59_999, '0m 59s'],
        [60_000, '1m 00s'],
        [3_600_000 + 5 * 60_000 + 9_000, '1h 05m 09s'],
        [2 * 86_400_000 + 3 * 3_600_000 + 14 * 60_000, '2d 03h 14m'],
    ])('%i ms -> %s', (ms, expected) => {
        expect(formatRemaining(ms)).toBe(expected);
    });
});

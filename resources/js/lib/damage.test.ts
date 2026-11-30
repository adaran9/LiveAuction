import { describe, expect, it } from 'vitest';
import { numbered, worstByZone } from './damage';

describe('damage numbering', () => {
    const list = numbered([
        { zone: 'hood', type: 'dent', severity: 'major', note: null },
        {
            zone: 'front_right_door',
            type: 'scratch',
            severity: 'minor',
            note: null,
        },
        { zone: '', type: 'scratch', severity: 'minor', note: null },
        { zone: 'hood', type: 'scratch', severity: 'minor', note: null },
    ]);

    it('numbers normal damage first, then severe, skipping empty rows', () => {
        expect(list.map((d) => [d.n, d.zone, d.kind])).toEqual([
            [1, 'front_right_door', 'scratch'],
            [2, 'hood', 'scratch'],
            [3, 'hood', 'severe'],
        ]);
    });

    it('colours each zone by its worst damage', () => {
        expect(worstByZone(list)).toEqual({
            front_right_door: 'scratch',
            hood: 'severe',
        });
    });
});

import type { Damage } from '@/types';

export type DamageKind = 'scratch' | 'other' | 'severe';

export type NumberedDamage = Damage & { n: number; kind: DamageKind };

export const kindOf = (d: Pick<Damage, 'type' | 'severity'>): DamageKind =>
    d.severity === 'major'
        ? 'severe'
        : d.type === 'scratch'
          ? 'scratch'
          : 'other';

/**
 * Normal damage first, then severe, numbered 1..n in that order: the map markers and the
 * list use the same numbers. Rows without a zone (still being filled in) are skipped.
 */
export function numbered(damages: Damage[]): NumberedDamage[] {
    const valid = damages.filter((d) => d.zone);
    const normal = valid.filter((d) => d.severity !== 'major');
    const severe = valid.filter((d) => d.severity === 'major');

    return [...normal, ...severe].map((d, i) => ({
        ...d,
        n: i + 1,
        kind: kindOf(d),
    }));
}

/** The worst kind per zone decides its colour: severe > other > scratch. */
export function worstByZone(
    list: NumberedDamage[],
): Record<string, DamageKind> {
    const rank: Record<DamageKind, number> = {
        scratch: 1,
        other: 2,
        severe: 3,
    };
    const out: Record<string, DamageKind> = {};

    for (const d of list) {
        if (!out[d.zone] || rank[d.kind] > rank[out[d.zone]]) {
            out[d.zone] = d.kind;
        }
    }

    return out;
}

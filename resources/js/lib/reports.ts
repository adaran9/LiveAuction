// Report reasons (App\Models\Report::REASONS) with their English labels (translated in templates).
export const reportReasons = [
    { value: 'fraud', label: 'Looks like a scam' },
    { value: 'wrong_info', label: 'Wrong or misleading details' },
    { value: 'offensive', label: 'Offensive content' },
    { value: 'duplicate', label: 'Duplicate listing' },
    { value: 'other', label: 'Something else' },
];

export const reasonLabel = (value: string) =>
    reportReasons.find((r) => r.value === value)?.label ?? value;

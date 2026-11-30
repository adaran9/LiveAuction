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

// Dispute reasons (App\Models\Dispute::REASONS).
export const disputeReasons = [
    { value: 'not_as_described', label: 'Not as described' },
    { value: 'not_delivered', label: 'Not handed over' },
    { value: 'damaged', label: 'Damage not in the report' },
    { value: 'other', label: 'Something else' },
];

export const disputeReasonLabel = (value: string) =>
    disputeReasons.find((r) => r.value === value)?.label ?? value;
